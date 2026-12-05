<?php

namespace Modules\Shop\Support;

use App\Models\Domain;
use App\Support\Databases;
use Illuminate\Support\Str;
use Modules\Shop\Models\Company;
use Modules\Shop\Models\ShopSetting;
use Modules\Shop\Models\User;

/**
 * Creates a complete new shop workspace: Company + Domain (common database), then the owner,
 * a starter catalog and the brand colour (shop database).
 *
 * Used by the public sign-up (email verified with a code first) and by Refer & Earn
 * ("Add client shop": the referrer vouches for the owner, who can sign in right away).
 */
class ShopSignup
{
    /**
     * @param  array{shop_name: string, owner_name: string, email: string, phone_number: string, password: string, address?: ?string, theme_color?: ?string}  $data
     * @param  Company|null  $referrer  set for a client added through Refer & Earn
     * @return User the owner
     */
    public static function create(array $data, string $domain, ?Company $referrer = null): User
    {
        return Databases::createCompany(Databases::SHOP, function () use ($data, $domain, $referrer) {
            $company = Company::create([
                'name'                   => $data['shop_name'],
                'slug'                   => Str::slug($data['shop_name']).'-'.Str::lower(Str::random(5)),
                'email'                  => $data['email'],
                'phone'                  => $data['phone_number'],
                'address'                => $data['address'] ?? null,
                'status'                 => true,
                'referred_by_company_id' => $referrer?->id,
            ]);

            Domain::create(['company_id' => $company->id, 'domain' => $domain, 'is_primary' => true]);

            return $company;
        }, function ($company) use ($data) {
            $owner = User::create([
                'company_id'        => $company->id,
                'name'              => $data['owner_name'],
                'email'             => $data['email'],
                'phone_number'      => $data['phone_number'],
                'address'           => $data['address'] ?? null,
                'password'          => $data['password'],
                'role'              => User::ROLE_OWNER,
                'status'            => true,
                'email_verified_at' => now(), // sign-up: verified by the emailed code; referral: vouched for
            ]);

            DefaultCatalog::seed($company->id);

            // Theme colour (storefront + back office). Stored without "#".
            ShopSetting::create([
                'company_id' => $company->id,
                'logo_color' => strtolower(ltrim($data['theme_color'] ?? '#f97316', '#')),
            ]);

            return $owner;
        });
    }
}
