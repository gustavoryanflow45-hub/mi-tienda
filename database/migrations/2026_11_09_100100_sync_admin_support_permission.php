<?php

use App\Support\AdminPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crea el permiso 'support.view' (ver las conversaciones del asistente
 * escaladas a una persona) y lo da a super-admin y soporte, con la misma
 * definición que `php artisan admin:roles-sync` (App\Support\AdminPermissions).
 *
 * down() quita solo ese permiso y sus asignaciones; los demás roles y
 * permisos quedan como estaban.
 */
return new class extends Migration
{
    private const PERMISSION = 'support.view';

    public function up(): void
    {
        AdminPermissions::sync();
    }

    public function down(): void
    {
        $tables = config('permission.table_names');

        $id = DB::table($tables['permissions'])
            ->where('name', self::PERMISSION)
            ->where('guard_name', AdminPermissions::GUARD)
            ->value('id');

        if ($id !== null) {
            DB::table($tables['role_has_permissions'])->where('permission_id', $id)->delete();
            DB::table($tables['model_has_permissions'])->where('permission_id', $id)->delete();
            DB::table($tables['permissions'])->where('id', $id)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
