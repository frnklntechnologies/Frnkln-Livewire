<?php

namespace App\Support;

class AgentParser
{
    /**
     * Parse a user agent string into structured platform, browser, and device info.
     *
     * @return array{platform: string, browser: string, device_type: string}
     */
    public static function parse(?string $userAgent): array
    {
        if (empty($userAgent)) {
            return [
                'platform' => 'Desconhecido',
                'browser' => 'Navegador',
                'device_type' => 'desktop',
            ];
        }

        return [
            'platform' => static::detectPlatform($userAgent),
            'browser' => static::detectBrowser($userAgent),
            'device_type' => static::detectDeviceType($userAgent),
        ];
    }

    protected static function detectPlatform(string $userAgent): string
    {
        if (preg_match('/windows nt 10/i', $userAgent)) {
            return 'Windows 10/11';
        }
        if (preg_match('/windows nt 6\.3/i', $userAgent)) {
            return 'Windows 8.1';
        }
        if (preg_match('/windows nt 6\.2/i', $userAgent)) {
            return 'Windows 8';
        }
        if (preg_match('/windows nt 6\.1/i', $userAgent)) {
            return 'Windows 7';
        }
        if (preg_match('/windows/i', $userAgent)) {
            return 'Windows';
        }
        if (preg_match('/iphone/i', $userAgent)) {
            return 'iPhone (iOS)';
        }
        if (preg_match('/ipad/i', $userAgent)) {
            return 'iPad (iPadOS)';
        }
        if (preg_match('/macintosh|mac os x/i', $userAgent)) {
            return 'macOS';
        }
        if (preg_match('/android/i', $userAgent)) {
            return 'Android';
        }
        if (preg_match('/ubuntu/i', $userAgent)) {
            return 'Ubuntu';
        }
        if (preg_match('/linux/i', $userAgent)) {
            return 'Linux';
        }
        if (preg_match('/cros/i', $userAgent)) {
            return 'ChromeOS';
        }

        return 'Desconhecido';
    }

    protected static function detectBrowser(string $userAgent): string
    {
        if (preg_match('/edg\//i', $userAgent)) {
            return 'Microsoft Edge';
        }
        if (preg_match('/opr\/|opera/i', $userAgent)) {
            return 'Opera';
        }
        if (preg_match('/vivaldi/i', $userAgent)) {
            return 'Vivaldi';
        }
        if (preg_match('/brave/i', $userAgent)) {
            return 'Brave';
        }
        if (preg_match('/chrome\//i', $userAgent)) {
            return 'Google Chrome';
        }
        if (preg_match('/firefox\//i', $userAgent)) {
            return 'Mozilla Firefox';
        }
        if (preg_match('/safari\//i', $userAgent)) {
            return 'Apple Safari';
        }
        if (preg_match('/msie|trident\//i', $userAgent)) {
            return 'Internet Explorer';
        }

        return 'Navegador';
    }

    protected static function detectDeviceType(string $userAgent): string
    {
        if (preg_match('/tablet|ipad|playbook|silk/i', $userAgent)) {
            return 'tablet';
        }
        if (preg_match('/mobile|iphone|ipod|android.*mobile|blackberry|phone/i', $userAgent)) {
            return 'mobile';
        }

        return 'desktop';
    }
}
