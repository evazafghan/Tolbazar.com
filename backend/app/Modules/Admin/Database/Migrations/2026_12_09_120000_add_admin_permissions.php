<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/** Admin dashboard permissions (ADMIN_DASHBOARD.md §1). */
return new class extends Migration
{
    private const PERMISSIONS = [
        'dashboard.view' => ['admin_super', 'admin_ops', 'admin_finance', 'admin_support', 'admin_moderator'],
        'reports.view' => ['admin_super', 'admin_ops', 'admin_finance'],
        'users.manage' => ['admin_super', 'admin_ops', 'admin_support'],
        'roles.manage' => ['admin_super'],
        'orders.view' => ['admin_super', 'admin_ops', 'admin_finance', 'admin_support'],
        'audit.view' => ['admin_super'],
    ];

    public function up(): void
    {
        $now = now();
        foreach (self::PERMISSIONS as $name => $roles) {
            DB::table('permissions')->insert(['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
            $permId = DB::table('permissions')->where('name', $name)->value('id');
            foreach (DB::table('roles')->whereIn('name', $roles)->pluck('id') as $roleId) {
                DB::table('role_has_permissions')->insert(['permission_id' => $permId, 'role_id' => $roleId]);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
