<?php

namespace App\Support;

class RolePermissions
{
    public const ROLES = ['principal', 'admin', 'teacher', 'staff', 'parent', 'student'];

    private const PERMISSIONS = [
        'principal' => ['users.manage', 'users.invite', 'tickets.view_all', 'tickets.assign', 'tickets.transition', 'reports.view', 'settings.manage', 'audit.view'],
        'admin' => ['users.manage', 'users.invite', 'tickets.view_all', 'tickets.assign', 'tickets.transition', 'reports.view', 'audit.view'],
        'teacher' => ['tickets.view_assigned', 'tickets.create', 'tickets.comment', 'tickets.transition_assigned'],
        'staff' => ['tickets.view_assigned', 'tickets.create', 'tickets.comment', 'tickets.transition_assigned'],
        'parent' => ['tickets.create', 'tickets.view_own', 'tickets.comment_own'],
        'student' => ['tickets.create', 'tickets.view_own', 'tickets.comment_own'],
    ];

    public static function allows(string $role, string $permission): bool
    {
        return in_array($permission, self::PERMISSIONS[$role] ?? [], true);
    }

    public static function for(string $role): array
    {
        return self::PERMISSIONS[$role] ?? [];
    }
}
