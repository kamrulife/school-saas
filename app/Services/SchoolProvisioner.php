<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\PackageOrder;
use App\Models\School;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SchoolProvisioner
{
    /**
     * Create school, default branch, owner admin, settings copy, and subscription.
     * Idempotent when order already has school_id.
     */
    public function provisionFromOrder(PackageOrder $order, ?string $plainPassword = null): School
    {
        if ($order->school_id) {
            return School::query()->findOrFail($order->school_id);
        }

        $plainPassword ??= Str::password(10);

        return DB::transaction(function () use ($order, $plainPassword) {
            $slug = $order->school_slug
                ?: School::uniqueSlug($order->school_name);

            $school = School::query()->create([
                'name' => $order->school_name,
                'slug' => $slug,
                'package_id' => $order->package_id,
                'status' => 'active',
                'domain_verify_token' => Str::lower(Str::random(40)),
            ]);

            $branch = Branch::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'name' => 'Main Campus',
                'code' => 'MAIN',
                'is_active' => true,
                'is_default' => true,
                'sort_order' => 0,
            ]);

            $owner = User::query()->create([
                'name' => $order->buyer_name,
                'email' => $order->buyer_email,
                'username' => $this->uniqueUsername($slug),
                'role' => User::ROLE_ADMIN,
                'school_id' => $school->id,
                'branch_id' => null,
                'password' => Hash::make($plainPassword),
                'portal_password' => $plainPassword,
            ]);

            $school->update(['owner_user_id' => $owner->id]);

            $this->seedSettings($school->id, $order->school_name);

            $period = $order->package?->billing_period ?? 'yearly';
            $ends = match ($period) {
                'monthly' => now()->addMonth(),
                'lifetime' => now()->addYears(50),
                default => now()->addYear(),
            };

            Subscription::query()->create([
                'school_id' => $school->id,
                'package_id' => $order->package_id,
                'starts_at' => now(),
                'ends_at' => $ends,
                'status' => 'active',
                'gateway' => $order->payment_method,
                'gateway_ref' => $order->gateway_ref ?: $order->order_number,
            ]);

            $order->update([
                'school_id' => $school->id,
                'school_slug' => $slug,
                'status' => $order->status === 'paid' ? 'paid' : 'approved',
                'meta' => array_merge($order->meta ?? [], [
                    'owner_username' => $owner->username,
                    'temp_password' => $plainPassword,
                    'branch_id' => $branch->id,
                ]),
            ]);

            return $school->fresh();
        });
    }

    private function uniqueUsername(string $slug): string
    {
        $base = Str::slug($slug, '_') ?: 'admin';
        $base = Str::limit($base, 20, '');
        $username = $base.'_admin';
        $i = 1;
        while (User::query()->where('username', $username)->exists()) {
            $username = $base.'_admin'.$i++;
        }

        return $username;
    }

    private function seedSettings(int $schoolId, string $schoolName): void
    {
        $defaults = [
            'site_name' => $schoolName,
            'frontend_theme' => '1',
            'language' => 'bn',
            'theme' => 'system',
            'web_school_name' => $schoolName,
        ];

        // Copy branding defaults from school 1 when available
        $template = Setting::query()->where('school_id', 1)->pluck('value', 'key');
        foreach (['currency', 'footer_credit_left'] as $key) {
            if ($template->has($key)) {
                $defaults[$key] = $template[$key];
            }
        }

        foreach ($defaults as $key => $value) {
            Setting::query()->updateOrCreate(
                ['school_id' => $schoolId, 'key' => $key],
                ['value' => $value]
            );
        }
    }
}
