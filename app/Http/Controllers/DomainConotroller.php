<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Restaurant\Models\Setting;

/**
 * The website customer's account: overview, orders, table bookings, profile and password.
 * All pages share account/layout (profile header + sidebar).
 */
class DomainConotroller extends Controller
{
    public function companyType(Request $request): JsonResponse
    {
        $domain = $request->getHost();
        $domain = Domain::where('domain', $domain)->firstOrFail();
        $company = $domain->company;

        if(! $company){
            return response()->json([
                "message" => 'Data not found'
            ], 404);
        }

        $themeColor = Setting::where('company_id', $company->id)->where('key', 'theme_color')->pluck('value')->first();

        return response()->json([
            'data' => [
                "company" => [
                    "name" => $domain->company->name,
                    "logo" => $domain->company->logo,
                    "company_type" => $domain->company->company_type,
                    "theme_color" => $themeColor
                ]
            ]
        ]);
    }
}
