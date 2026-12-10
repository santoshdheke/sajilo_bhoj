<?php

namespace Modules\Restaurant\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * The staff mobile app's Android build. The app project copies each release build here
 * (android/app/build.gradle, task publishApkToLaravel): storage/app/private/mobile-app/app.apk + app.json.
 */
class MobileAppBuild
{
    public const APK  = 'mobile-app/app.apk';
    public const META = 'mobile-app/app.json';

    public static function exists(): bool
    {
        return Storage::disk('local')->exists(self::APK);
    }

    public static function path(): string
    {
        return Storage::disk('local')->path(self::APK);
    }

    /** Version, size and build time, or null when no APK has been copied yet. */
    public static function info(): ?array
    {
        if (! self::exists()) {
            return null;
        }

        $disk = Storage::disk('local');
        $meta = json_decode((string) $disk->get(self::META), true) ?: [];
        $size = $disk->size(self::APK);

        return [
            'version_name' => $meta['version_name'] ?? null,
            'version_code' => $meta['version_code'] ?? null,
            'size'         => $size,
            'size_label'   => number_format($size / 1048576, 1) . ' MB',
            'built_at'     => isset($meta['built_at']) ? Carbon::parse($meta['built_at']) : Carbon::createFromTimestamp($disk->lastModified(self::APK)),
        ];
    }

    public static function fileName(): string
    {
        $version = self::info()['version_name'] ?? null;

        return 'sajilo-staff' . ($version ? "-v{$version}" : '') . '.apk';
    }
}
