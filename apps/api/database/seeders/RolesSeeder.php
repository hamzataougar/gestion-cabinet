<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions globales et rôles par défaut.
 * Matrice : docs/plan/roles.md. La secrétaire n'a aucun accès au contenu médical.
 */
class RolesSeeder extends Seeder
{
    public const PERMISSIONS = [
        'appointments.view', 'appointments.manage',
        'patients.view', 'patients.manage',
        'medical.view', 'medical.write', 'prescriptions.write',
        'billing.view', 'billing.manage',
        'messages.view',
        'site.manage',
        'stats.view',
        'settings.manage', 'team.manage',
    ];

    public const ROLES = [
        'owner' => '*',
        'practitioner' => ['appointments.view', 'appointments.manage', 'patients.view', 'patients.manage', 'medical.view',
            'medical.write', 'prescriptions.write', 'billing.view', 'messages.view', 'site.manage', 'stats.view'],
        'secretary' => ['appointments.view', 'appointments.manage', 'patients.view', 'patients.manage', 'billing.view',
            'billing.manage', 'messages.view'],
        'nurse' => ['appointments.view', 'patients.view', 'medical.view'],
        'accountant' => ['billing.view', 'billing.manage', 'stats.view'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISSIONS as $p) {
            Permission::findOrCreate($p, 'web');
        }
    }

    /** Crée les rôles par défaut pour un cabinet (rôles propres à chaque cabinet : mode équipes). */
    public static function createRolesFor(int $cabinetId): void
    {
        setPermissionsTeamId($cabinetId);
        foreach (self::ROLES as $name => $perms) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web', 'cabinet_id' => $cabinetId]);
            $role->syncPermissions($perms === '*' ? self::PERMISSIONS : $perms);
        }
    }
}
