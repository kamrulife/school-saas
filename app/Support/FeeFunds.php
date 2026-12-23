<?php

namespace App\Support;

use App\Models\InventoryFund;
use App\Services\SiteSettings;
use Illuminate\Validation\ValidationException;

class FeeFunds
{
    public const SETTING_KEY = 'fee_collection_fund_id';

    public static function defaultId(): ?int
    {
        $id = (int) app(SiteSettings::class)->get(self::SETTING_KEY, 0);

        return $id > 0 ? $id : null;
    }

    public static function setDefault(InventoryFund $fund): void
    {
        app(SiteSettings::class)->set([self::SETTING_KEY => (string) $fund->id]);
    }

    /** Active fund used when collecting student fees (creates one if missing). */
    public static function ensureDefault(): InventoryFund
    {
        $id = self::defaultId();
        if ($id) {
            $fund = InventoryFund::query()->whereKey($id)->where('is_active', true)->first();
            if ($fund) {
                return $fund;
            }
        }

        $fund = InventoryFund::query()->firstOrCreate(
            ['name' => 'Fee collection'],
            ['balance' => 0, 'note' => 'Student fee collections deposit here.', 'is_active' => true],
        );

        if (! $fund->is_active) {
            $fund->update(['is_active' => true]);
        }

        self::setDefault($fund);

        return $fund;
    }

    public static function resolve(int $fundId): InventoryFund
    {
        $fund = InventoryFund::query()->whereKey($fundId)->first();
        if (! $fund || ! $fund->is_active) {
            throw ValidationException::withMessages([
                'inventory_fund_id' => 'Select an active fund for this collection.',
            ]);
        }

        return $fund;
    }
}
