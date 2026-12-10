<?php

namespace Modules\Restaurant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Restaurant\Support\MobileAppBuild;
use Modules\Restaurant\Support\Tenancy;

/** Settings → Mobile App: the QR code that connects the app to this restaurant, and the APK download link (public/mobile-app). */
class MobileAppController extends Controller
{
    public function index(Request $request)
    {
        $company = Tenancy::company();

        $domain = $company
            ? ($company->domains()->orderByDesc('is_primary')->orderBy('id')->value('domain') ?? $request->getHost())
            : $request->getHost();

        // Full URL, with the scheme this panel is served over (http locally, https in production).
        $domain = $request->getScheme() . '://' . $domain;

        return view('restaurant::admin.theme_one.setting.mobile_app', [
            'payload'     => json_encode(['domain' => $domain], JSON_UNESCAPED_SLASHES),
            'domain'      => $domain,
            'app'         => MobileAppBuild::info(),
            'downloadUrl' => MobileAppBuild::url(),
        ]);
    }
}
