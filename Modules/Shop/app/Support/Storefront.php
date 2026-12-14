<?php

namespace Modules\Shop\Support;

use Illuminate\Support\Facades\Auth;
use Modules\Shop\Models\ShopSetting;

/**
 * The storefront theme of the current shop (Settings → Branding). Each theme is a folder in
 * resources/views/frontend (multiple_pasal's themes): "vegitable" (default), "simple_theme" or "theme_three".
 */
class Storefront
{
    public const THEMES = [
        'vegitable'    => 'Market (category sidebar, offers)',
        'simple_theme' => 'Simple (large banner, clean grid)',
        'theme_three'  => 'Theme Three (category tiles, best deals, sale banner)',
    ];

    public const DEFAULT = 'vegitable';

    /** Themes built on another one: pages they don't have themselves come from that theme. */
    private const BASE = ['theme_three' => 'vegitable'];

    public static function theme(): string
    {
        // Settings → Theme previews a design before it is saved; only for the shop's signed-in staff.
        $preview = request()->query('preview_theme');
        if (is_string($preview) && isset(self::THEMES[$preview]) && Auth::guard('shop')->check()) {
            return $preview;
        }

        $theme = ShopSetting::current()->theme;

        return isset(self::THEMES[$theme]) ? $theme : self::DEFAULT;
    }

    /** e.g. view('home.index') → "shop::frontend.vegitable.home.index". */
    public static function view(string $name): string
    {
        $theme = self::theme();
        $view  = 'shop::frontend.'.$theme.'.'.$name;

        return isset(self::BASE[$theme]) && ! view()->exists($view) ? 'shop::frontend.'.self::BASE[$theme].'.'.$name : $view;
    }
}
