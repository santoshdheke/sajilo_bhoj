<?php

namespace Modules\Restaurant\Support;

use Modules\Restaurant\Models\Setting;

/**
 * VAT on orders (Settings → General → VAT / Tax). Menu prices are without VAT; it is added to the bill.
 * The rate is copied onto each order when it is placed, so changing the setting never changes old bills.
 */
class Tax
{
    public const DEFAULT_PERCENT = 13.0;

    public static function percent(?int $companyId = null): float
    {
        $companyId ??= Tenancy::company()?->id;

        return (float) ($companyId ? Setting::getValue($companyId, 'tax_percent', self::DEFAULT_PERCENT) : self::DEFAULT_PERCENT);
    }

    public static function amount(float $taxable, float $percent): float
    {
        return round(max(0, $taxable) * $percent / 100, 2);
    }

    /** "VAT (13%)" */
    public static function label(float $percent): string
    {
        return 'VAT (' . rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.') . '%)';
    }
}
