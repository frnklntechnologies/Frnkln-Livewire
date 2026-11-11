<?php

namespace Frnkln\Support;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class UploadSecurityGuard
{
    /**
     * Dangerous file extensions that are never permitted to be uploaded.
     */
    protected static array $blockedExtensions = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        'exe', 'bat', 'cmd', 'sh', 'bash', 'bin', 'dll', 'so',
        'cgi', 'pl', 'py', 'jsp', 'asp', 'aspx', 'cer', 'csr',
        'htaccess', 'htpasswd', 'env',
    ];

    /**
     * Binary magic byte signatures for common media formats.
     */
    protected static array $magicSignatures = [
        'image/jpeg' => ["\xFF\xD8\xFF"],
        'image/png' => ["\x89PNG\r\n\x1a\n"],
        'image/gif' => ['GIF87a', 'GIF89a'],
        'image/webp' => ['RIFF'],
        'application/pdf' => ['%PDF-'],
        'image/svg+xml' => ['<?xml', '<svg'],
    ];

    /**
     * Validate an uploaded file against extension, real MIME, binary magic bytes,
     * and polyglot embedded executable payloads.
     *
     * @throws InvalidArgumentException
     */
    public static function validate(UploadedFile|string $file, array $allowedMimes = [], ?string $originalFilename = null): bool
    {
        if ($file instanceof UploadedFile) {
            $extension = strtolower($file->getClientOriginalExtension());
            $realPath = $file->getRealPath();
        } else {
            $realPath = $file;
            $extension = strtolower(pathinfo($originalFilename ?? $file, PATHINFO_EXTENSION));
        }

        if (in_array($extension, self::$blockedExtensions, true)) {
            throw new InvalidArgumentException("File extension [{$extension}] is forbidden for security reasons.");
        }

        if (! $realPath || ! file_exists($realPath)) {
            throw new InvalidArgumentException('Uploaded file temporary location is invalid.');
        }

        // 1. Detect real MIME type via PHP fileinfo (server-side inspection)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = finfo_file($finfo, $realPath);
        finfo_close($finfo);

        if (! empty($allowedMimes) && ! in_array($detectedMime, $allowedMimes, true)) {
            throw new InvalidArgumentException("MIME type [{$detectedMime}] is not allowed for this upload.");
        }

        // 2. Binary magic byte inspection if signature exists
        if (isset(self::$magicSignatures[$detectedMime])) {
            $handle = fopen($realPath, 'rb');
            $header = fread($handle, 32);
            fclose($handle);

            $matched = false;
            foreach (self::$magicSignatures[$detectedMime] as $signature) {
                if (str_starts_with($header, $signature)) {
                    $matched = true;
                    break;
                }
            }

            if (! $matched) {
                throw new InvalidArgumentException("Binary header does not match expected format for [{$detectedMime}].");
            }
        }

        // 3. Scan for executable PHP code embedded inside non-PHP files (polyglot detection)
        $sample = file_get_contents($realPath, false, null, 0, min(8192, filesize($realPath)));
        if (is_string($sample)) {
            $lowerSample = strtolower($sample);
            if (str_contains($lowerSample, '<?php') || str_contains($lowerSample, '<?=') || str_contains($lowerSample, '<script language="php"')) {
                throw new InvalidArgumentException('File contains potentially dangerous embedded executable script content.');
            }
        }

        return true;
    }

    /**
     * Clean and sanitize a filename for safe storage.
     */
    public static function sanitizeFilename(string $filename): string
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);

        $cleanName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '-', $name);
        $cleanName = preg_replace('/-+/', '-', $cleanName);
        $cleanName = trim($cleanName, '-._');

        $cleanExtension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension));

        return $cleanName.($cleanExtension ? ".{$cleanExtension}" : '');
    }
}
