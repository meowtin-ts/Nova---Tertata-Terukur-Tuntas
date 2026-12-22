<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Authorization rules for User Management actions (driven by RBAC permissions).
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('view_users');
    }

    public function create(User $actor): Response
    {
        return $actor->hasPermission('manage_users')
            ? Response::allow()
            : Response::deny('Role Anda hanya memiliki akses baca pada User Management.');
    }

    public function update(User $actor, User $target): Response
    {
        if (! $actor->hasPermission('manage_users')) {
            return Response::deny('Role Anda hanya memiliki akses baca pada User Management.');
        }

        return Response::allow();
    }

    public function delete(User $actor, User $target): Response
    {
        if (! $actor->hasPermission('manage_users')) {
            return Response::deny('Role Anda hanya memiliki akses baca pada User Management.');
        }

        if ((int) $actor->id === (int) $target->id) {
            return Response::deny('Anda tidak bisa menghapus akun Anda sendiri.');
        }

        return Response::allow();
    }

    public function releaseStaff(User $actor): bool
    {
        return $actor->hasPermission('manage_users');
    }

    public function viewProfile(User $viewer, User $target): bool
    {
        return (int) $viewer->id === (int) $target->id
            || $viewer->hasPermission('view_users');
    }
}
