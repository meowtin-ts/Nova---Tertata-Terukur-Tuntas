<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Authorization rules for User Management actions.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, ['admin', 'manager'], true);
    }

    public function create(User $actor): Response
    {
        return $actor->role === 'admin'
            ? Response::allow()
            : Response::deny('Role Anda hanya memiliki akses baca pada User Management.');
    }

    public function update(User $actor, User $target): Response
    {
        if ($actor->role !== 'admin') {
            return Response::deny('Role Anda hanya memiliki akses baca pada User Management.');
        }

        if ($target->role === 'admin') {
            return Response::deny('Sesama akun Admin tidak dapat diedit.');
        }

        return Response::allow();
    }

    public function delete(User $actor, User $target): Response
    {
        if ($actor->role !== 'admin') {
            return Response::deny('Role Anda hanya memiliki akses baca pada User Management.');
        }

        if ($target->role === 'admin') {
            return Response::deny('Sesama akun Admin tidak dapat dihapus.');
        }

        if ($actor->id === $target->id) {
            return Response::deny('Anda tidak bisa menghapus akun Anda sendiri.');
        }

        return Response::allow();
    }

    public function releaseStaff(User $actor): bool
    {
        return $actor->role === 'admin';
    }

    public function viewProfile(User $viewer, User $target): bool
    {
        return (int) $viewer->id === (int) $target->id
            || in_array($viewer->role, ['admin', 'manager'], true);
    }
}
