<?php

namespace Modules\Restaurant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Restaurant\Support\MobileAppBuild;
use Modules\Restaurant\Support\Tenancy;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Settings → Mobile App: the QR code that connects the app to this restaurant, and the APK download. */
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
            'downloadUrl' => route('mobile_app.download'),
        ]);
    }

    /** Public, so staff can open the link (or scan its QR) on their phone without logging in. */
    public function download(): BinaryFileResponse
    {
        abort_unless(MobileAppBuild::exists(), 404, 'The mobile app is not available yet.');

        return response()->download(MobileAppBuild::path(), MobileAppBuild::fileName(), [
            'Content-Type'  => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
