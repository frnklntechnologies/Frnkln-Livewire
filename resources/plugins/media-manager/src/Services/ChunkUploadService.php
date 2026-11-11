<?php

namespace Plugins\MediaManager\Services;

use App\Models\Setting;
use Frnkln\Support\Paths;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class ChunkUploadService
{
    /**
     * Base directory for storing temporary upload chunks.
     */
    public function getBaseChunksDirectory(): string
    {
        $dir = storage_path('app/chunks');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * Directory for a specific upload session.
     */
    public function getChunkDirectory(string $uploadId): string
    {
        $safeId = preg_replace('/[^a-zA-Z0-9\-_]/', '', $uploadId);
        $dir = $this->getBaseChunksDirectory().'/'.$safeId;
        Paths::assertInsideDirectory($dir, $this->getBaseChunksDirectory());

        return $dir;
    }

    /**
     * Get configured retention hours.
     */
    public function getRetentionHours(): int
    {
        return (int) Setting::getValue('media.chunk_retention_hours', 24);
    }

    /**
     * Get configured maximum file size for chunk uploads (in megabytes).
     */
    public function getChunkMaxFileSizeMb(): int
    {
        return (int) Setting::getValue('media.chunk_max_file_size_mb', 500);
    }

    /**
     * Parse ini string like '2M', '128M', '1G' into bytes.
     */
    public static function parseIniBytes(string $val): int
    {
        $val = trim($val);
        if ($val === '') {
            return 0;
        }
        $last = strtolower($val[strlen($val) - 1]);
        if (! in_array($last, ['g', 'm', 'k'], true)) {
            return (int) $val;
        }

        $num = (int) substr($val, 0, -1);

        return match ($last) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => (int) $val,
        };
    }

    /**
     * Get the maximum receivable file size for PHP based on ini settings.
     */
    public function getServerMaxReceivableBytes(): int
    {
        $uploadMax = self::parseIniBytes((string) ini_get('upload_max_filesize'));
        $postMax = self::parseIniBytes((string) ini_get('post_max_size'));

        if ($uploadMax <= 0) {
            $uploadMax = 2 * 1024 * 1024;
        }
        if ($postMax <= 0) {
            $postMax = 8 * 1024 * 1024;
        }

        return min($uploadMax, $postMax);
    }

    /**
     * Get max chunk size allowed by server in megabytes.
     */
    public function getServerMaxChunkMb(): int
    {
        $bytes = $this->getServerMaxReceivableBytes();

        return max(1, (int) floor($bytes / (1024 * 1024)));
    }

    /**
     * Get safe chunk size in bytes to be used by frontend client.
     */
    public function getEffectiveChunkSizeBytes(): int
    {
        $configuredMb = (int) Setting::getValue('media.chunk_size_mb', 2);
        $serverMaxBytes = $this->getServerMaxReceivableBytes();

        // Safety margin of 128KB for multipart body overhead
        $serverMaxAllowedChunk = max(512 * 1024, $serverMaxBytes - 131072);

        $configuredBytes = $configuredMb * 1024 * 1024;

        // Never allow configured chunk size to exceed server upload_max_filesize limit
        return min($configuredBytes, $serverMaxAllowedChunk);
    }

    /**
     * Save a single chunk to the upload directory.
     *
     * @return array{status: string, chunk_index: int, uploaded_chunks?: int[], merged_path?: string, file_name?: string, folder_id?: mixed, size?: int, mime_type?: string}
     */
    public function saveChunk(
        UploadedFile $chunkFile,
        string $uploadId,
        int $chunkIndex,
        int $totalChunks,
        int $totalSize,
        string $fileName,
        mixed $folderId,
        int $userId
    ): array {
        // Prune expired chunks occasionally (1 in 20 requests)
        if (random_int(1, 20) === 1) {
            $this->pruneExpiredChunks();
        }

        $dir = $this->getChunkDirectory($uploadId);

        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $metaPath = $dir.'/meta.json';
        $now = time();

        // Check if session exists and is expired
        if (File::exists($metaPath)) {
            $meta = json_decode(File::get($metaPath), true) ?: [];
            $updatedAt = $meta['updated_at'] ?? $meta['created_at'] ?? $now;
            $retentionSeconds = $this->getRetentionHours() * 3600;

            if (($now - $updatedAt) > $retentionSeconds) {
                File::deleteDirectory($dir);
                File::makeDirectory($dir, 0755, true);
                $meta = [];
            }
        }

        // Save or update metadata
        $meta = [
            'upload_id' => $uploadId,
            'user_id' => $userId,
            'file_name' => $fileName,
            'total_chunks' => $totalChunks,
            'total_size' => $totalSize,
            'folder_id' => $folderId,
            'created_at' => $meta['created_at'] ?? $now,
            'updated_at' => $now,
        ];
        File::put($metaPath, json_encode($meta, JSON_PRETTY_PRINT));

        // Save the chunk file
        $chunkFile->move($dir, "chunk_{$chunkIndex}");

        $uploadedChunks = $this->getUploadedIndices($dir, $totalChunks);

        // If all chunks are present, merge them
        if (count($uploadedChunks) === $totalChunks) {
            $mergedPath = $this->mergeChunks($dir, $fileName, $totalChunks);

            return [
                'status' => 'completed',
                'chunk_index' => $chunkIndex,
                'uploaded_chunks' => $uploadedChunks,
                'merged_path' => $mergedPath,
                'file_name' => $fileName,
                'folder_id' => $folderId,
                'size' => File::size($mergedPath),
                'mime_type' => mime_content_type($mergedPath) ?: 'application/octet-stream',
            ];
        }

        return [
            'status' => 'chunk_saved',
            'chunk_index' => $chunkIndex,
            'uploaded_chunks' => $uploadedChunks,
        ];
    }

    /**
     * Merge all chunks into a single assembled file using PHP streams.
     */
    protected function mergeChunks(string $dir, string $fileName, int $totalChunks): string
    {
        $safeFileName = preg_replace('/[^a-zA-Z0-9\.\-_]/', '_', $fileName);
        $mergedPath = $dir.'/assembled_'.$safeFileName;

        $out = fopen($mergedPath, 'wb');
        if (! $out) {
            throw new \RuntimeException('Failed to create merged chunk file at '.$mergedPath);
        }

        for ($i = 0; $i < $totalChunks; $i++) {
            $chunkFile = $dir."/chunk_{$i}";
            if (! File::exists($chunkFile)) {
                fclose($out);
                throw new \RuntimeException("Missing chunk {$i} for merge in {$dir}");
            }

            $in = fopen($chunkFile, 'rb');
            if ($in) {
                stream_copy_to_stream($in, $out);
                fclose($in);
            }
        }

        fclose($out);

        return $mergedPath;
    }

    /**
     * Get the list of uploaded chunk indices for a directory.
     *
     * @return int[]
     */
    public function getUploadedIndices(string $dir, int $totalChunks): array
    {
        $uploaded = [];
        for ($i = 0; $i < $totalChunks; $i++) {
            if (File::exists($dir."/chunk_{$i}")) {
                $uploaded[] = $i;
            }
        }

        return $uploaded;
    }

    /**
     * Get the status of an ongoing upload session.
     */
    public function getStatus(string $uploadId, int $userId): ?array
    {
        $dir = $this->getChunkDirectory($uploadId);
        $metaPath = $dir.'/meta.json';

        if (! File::isDirectory($dir) || ! File::exists($metaPath)) {
            return null;
        }

        $meta = json_decode(File::get($metaPath), true) ?: [];
        $now = time();
        $updatedAt = $meta['updated_at'] ?? $meta['created_at'] ?? $now;
        $retentionSeconds = $this->getRetentionHours() * 3600;

        // Check if expired
        if (($now - $updatedAt) > $retentionSeconds) {
            File::deleteDirectory($dir);

            return null;
        }

        // Verify user authorization (only owner can inspect status)
        if (isset($meta['user_id']) && (int) $meta['user_id'] !== $userId) {
            return null;
        }

        $totalChunks = (int) ($meta['total_chunks'] ?? 0);
        $uploadedChunks = $totalChunks > 0 ? $this->getUploadedIndices($dir, $totalChunks) : [];

        return [
            'upload_id' => $uploadId,
            'file_name' => $meta['file_name'] ?? '',
            'total_chunks' => $totalChunks,
            'total_size' => (int) ($meta['total_size'] ?? 0),
            'uploaded_chunks' => $uploadedChunks,
            'updated_at' => $updatedAt,
            'expires_at' => $updatedAt + $retentionSeconds,
        ];
    }

    /**
     * Cancel an upload session and remove its temporary directory.
     */
    public function cancelUpload(string $uploadId, int $userId): bool
    {
        $dir = $this->getChunkDirectory($uploadId);
        $metaPath = $dir.'/meta.json';

        if (File::isDirectory($dir)) {
            if (File::exists($metaPath)) {
                $meta = json_decode(File::get($metaPath), true) ?: [];
                if (isset($meta['user_id']) && (int) $meta['user_id'] !== $userId) {
                    return false;
                }
            }

            return File::deleteDirectory($dir);
        }

        return false;
    }

    /**
     * Clean up an upload session directory after final processing.
     */
    public function cleanup(string $uploadId): void
    {
        $dir = $this->getChunkDirectory($uploadId);
        if (File::isDirectory($dir)) {
            File::deleteDirectory($dir);
        }
    }

    /**
     * Prune all upload directories that have not been updated within retention hours.
     */
    public function pruneExpiredChunks(?int $retentionHours = null): int
    {
        $hours = $retentionHours ?? $this->getRetentionHours();
        $retentionSeconds = $hours * 3600;
        $now = time();
        $baseDir = storage_path('app/chunks');

        if (! File::isDirectory($baseDir)) {
            return 0;
        }

        $directories = File::directories($baseDir);
        $prunedCount = 0;

        foreach ($directories as $dir) {
            $metaPath = $dir.'/meta.json';
            $isExpired = false;

            if (File::exists($metaPath)) {
                $meta = json_decode(File::get($metaPath), true) ?: [];
                $updatedAt = $meta['updated_at'] ?? $meta['created_at'] ?? File::lastModified($metaPath);
                if (($now - $updatedAt) > $retentionSeconds) {
                    $isExpired = true;
                }
            } else {
                // If no meta.json, fallback to directory modification time
                if (($now - File::lastModified($dir)) > $retentionSeconds) {
                    $isExpired = true;
                }
            }

            if ($isExpired) {
                File::deleteDirectory($dir);
                $prunedCount++;
            }
        }

        return $prunedCount;
    }
}
