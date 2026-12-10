<?php

namespace Modules\Restaurant\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/**
 * The staff mobile app's Android build, served straight from the public folder by the web server.
 * The app project copies each release build here (android/app/build.gradle, task publishApkToLaravel):
 * public/mobile-app/sajilo-staff.apk + app.json (version, build time).
 */
class MobileAppBuild
{
    public const DIR  = 'mobile-app';
    public const APK  = 'mobile-app/sajilo-staff.apk';
    public const META = 'mobile-app/app.json';

    public static function exists(): bool
    {
        return File::exists(public_path(self::APK));
    }

    /** Public download URL; the version in the query string makes phones fetch a new build, not a cached one. */
    public static function url(): ?string
    {
        if (! self::exists()) {
            return null;
        }

        $info = self::info();

        return asset(self::APK) . '?v=' . ($info['version_code'] ?? $info['built_at']->timestamp);
    }

    /** Version, size and build time, or null when no APK has been copied yet. */
    public static function info(): ?array
    {
        if (! self::exists()) {
            return null;
        }

        $apk  = public_path(self::APK);
        $meta = File::exists(public_path(self::META)) ? (json_decode(File::get(public_path(self::META)), true) ?: []) : [];
        $size = File::size($apk);

        return [
            'version_name' => $meta['version_name'] ?? null,
            'version_code' => $meta['version_code'] ?? null,
            'size'         => $size,
            'size_label'   => number_format($size / 1048576, 1) . ' MB',
            'built_at'     => isset($meta['built_at']) ? Carbon::parse($meta['built_at']) : Carbon::createFromTimestamp(File::lastModified($apk)),
        ];
    }
}
