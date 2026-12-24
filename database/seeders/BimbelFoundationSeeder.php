<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BimbelFoundationSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (['pemilik', 'staf_jaga', 'staf_konten', 'siswa', 'mentor', 'afiliator'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $now = now();
        $settings = [
            ['key' => 'distance_correction_factor', 'group' => 'distance', 'value' => '1.3', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'distance_rate_per_km', 'group' => 'distance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'distance_free_radius_km', 'group' => 'distance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'payment_deadline_hours', 'group' => 'payment', 'value' => '2', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'max_open_invoices_per_account', 'group' => 'payment', 'value' => '3', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'duration_warning_percent', 'group' => 'session', 'value' => '75', 'value_type' => 'int', 'is_required_before_launch' => true],
            ['key' => 'central_bank_account', 'group' => 'payment', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => true],
            ['key' => 'tax_percent', 'group' => 'finance', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'affiliate_commission_percent', 'group' => 'commission', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'branch_commission_percent', 'group' => 'commission', 'value' => '0', 'value_type' => 'float', 'is_required_before_launch' => true],
            ['key' => 'contact_whatsapp', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'contact_address', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'contact_hours', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
            ['key' => 'service_areas', 'group' => 'contact', 'value' => '', 'value_type' => 'string', 'is_required_before_launch' => false],
        ];

        // insertOrIgnore mencegah nilai yang sudah diubah Admin Pusat tertimpa saat seeder dijalankan ulang
        DB::table('settings')->insertOrIgnore(
            array_map(fn (array $row): array => [
                ...$row,
                'created_at' => $now,
                'updated_at' => $now,
            ], $settings)
        );
    }
}
