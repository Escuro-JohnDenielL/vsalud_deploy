<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Payment Settings became its own page slug. Administrators who could already
 * reach the Payment Logs page are the ones who were editing QR codes before,
 * so they inherit the new slug. Presets are only applied on demand, so this
 * backfill is what keeps existing accounts working after the deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $adminIds = DB::table('admin_page_permissions')
            ->where('page_slug', 'payment-logs')
            ->pluck('admin_id')
            ->unique();

        foreach ($adminIds as $adminId) {
            $exists = DB::table('admin_page_permissions')
                ->where('admin_id', $adminId)
                ->where('page_slug', 'payment-settings')
                ->exists();

            if (! $exists) {
                DB::table('admin_page_permissions')->insert([
                    'admin_id' => $adminId,
                    'page_slug' => 'payment-settings',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('admin_page_permissions')
            ->where('page_slug', 'payment-settings')
            ->delete();
    }
};
