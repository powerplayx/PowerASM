<?php

declare(strict_types=1);

namespace App;

/**
 * The permission catalogue. Permissions are grouped for the roles screen and
 * stored per role in the role_permissions table.
 */
final class Permissions
{
    /**
     * @var array<string, array<string, string>>
     */
    public const GROUPS = [
        'Overview' => [
            'dashboard.view' => 'View the dashboard',
        ],
        'Reservations' => [
            'reservations.view_all' => 'View all reservations',
            'reservations.create' => 'Create reservations',
            'reservations.edit_own' => 'Edit own reservations',
            'reservations.edit_any' => 'Edit any reservation',
            'reservations.approve' => 'Approve or reject requests',
            'reservations.checkin' => 'Check in and complete bookings',
            'reservations.cancel_own' => 'Cancel own reservations',
            'reservations.cancel_any' => 'Cancel any reservation',
            'reservations.delete' => 'Delete reservations',
            'reservations.export' => 'Export reservations to CSV',
        ],
        'Contracts' => [
            'contracts.cancel' => 'Cancel contracts',
        ],
        'Areas' => [
            'areas.view' => 'View areas',
            'areas.manage' => 'Create and manage areas',
        ],
        'Administration' => [
            'users.view' => 'View the user directory',
            'users.manage' => 'Create and manage users',
            'roles.view' => 'View roles and permissions',
            'roles.manage' => 'Change role permissions',
            'settings.manage' => 'Edit area type price formulas',
            'activity.view' => 'View the activity log',
        ],
    ];

    private function __construct()
    {
    }

    /**
     * Flat list of every known permission.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $all = [];
        foreach (self::GROUPS as $permissions) {
            foreach (array_keys($permissions) as $permission) {
                $all[] = $permission;
            }
        }

        return $all;
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::GROUPS as $permissions) {
            $labels += $permissions;
        }

        return $labels;
    }
}
