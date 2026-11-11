<?php

namespace Frnkln\Support;

use InvalidArgumentException;

class Paths
{
    /**
     * Path constants and standard directory resolvers.
     */
    public static function plugins(?string $subpath = null): string
    {
        $base = config('frnkln.plugins.path', resource_path('plugins'));

        return $subpath ? self::normalize($base.'/'.ltrim($subpath, '/\\')) : $base;
    }

    public static function themes(?string $subpath = null): string
    {
        $base = config('frnkln.themes.path', resource_path('themes'));

        return $subpath ? self::normalize($base.'/'.ltrim($subpath, '/\\')) : $base;
    }

    public static function storage(?string $subpath = null): string
    {
        $base = storage_path('app');

        return $subpath ? self::normalize($base.'/'.ltrim($subpath, '/\\')) : $base;
    }

    /**
     * Normalize a path string across operating systems.
     */
    public static function normalize(string $path): string
    {
        $normalized = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);

        return rtrim($normalized, DIRECTORY_SEPARATOR);
    }

    /**
     * Security assertion: Confine a target path strictly within an allowed root directory.
     * Prevents directory traversal attacks (e.g. `../../../etc/passwd` or malicious symlinks).
     *
     * @throws InvalidArgumentException
     */
    public static function assertInsideDirectory(string $targetPath, string $allowedRoot): string
    {
        $realRoot = realpath($allowedRoot);
        if ($realRoot === false) {
            throw new InvalidArgumentException("Allowed root directory does not exist: [{$allowedRoot}]");
        }

        $realTarget = realpath($targetPath);

        // If target doesn't exist yet, inspect its parent directory
        if ($realTarget === false) {
            $parent = dirname($targetPath);
            $realParent = realpath($parent);

            if ($realParent === false) {
                throw new InvalidArgumentException("Target path location is invalid or inaccessible: [{$targetPath}]");
            }

            if (! str_starts_with($realParent, $realRoot)) {
                throw new InvalidArgumentException("Path traversal attempt detected. Path [{$targetPath}] escapes root [{$allowedRoot}].");
            }

            return self::normalize($targetPath);
        }

        if (! str_starts_with($realTarget, $realRoot)) {
            throw new InvalidArgumentException("Path traversal attempt detected. Path [{$targetPath}] escapes root [{$allowedRoot}].");
        }

        return $realTarget;
    }
}
