<?php

namespace App\Policies;

use App\Models\KoperasiProduct;
use App\Models\User;

class KoperasiProductPolicy
{
    public function viewAny(?User $user): bool
    {
        return ! $this->isRole($user, ['barista']);
    }

    public function view(?User $user, KoperasiProduct $product): bool
    {
        return ! $this->isRole($user, ['barista']);
    }

    public function create(?User $user): bool
    {
        return ! $this->isRole($user, ['director', 'barista']);
    }

    public function update(?User $user, KoperasiProduct $product): bool
    {
        return ! $this->isRole($user, ['director', 'barista']);
    }

    public function delete(?User $user, KoperasiProduct $product): bool
    {
        return ! $this->isRole($user, ['director', 'barista']);
    }

    /**
     * BR-10: Hanya Gudang dan Manager yang boleh mengubah batas minimum; role lain hanya melihat.
     */
    public function updateMinStock(?User $user, ?KoperasiProduct $product = null): bool
    {
        $role = $this->resolveRoleName($user);

        if ($role === null) {
            return true;
        }

        return in_array($role, ['gudang', 'manager'], true);
    }

    protected function isRole(?User $user, array $roles): bool
    {
        $role = $this->resolveRoleName($user);

        return $role !== null && in_array($role, $roles, true);
    }

    public function resolveRoleName(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        $roleAttr = $user->getAttribute('role');
        if (is_string($roleAttr) && trim($roleAttr) !== '') {
            return strtolower(trim($roleAttr));
        }

        if (is_object($roleAttr)) {
            $name = $roleAttr->slug ?? $roleAttr->name ?? null;
            if (is_string($name) && trim($name) !== '') {
                return strtolower(trim($name));
            }
        }

        if (method_exists($user, 'role') && $user->relationLoaded('role') && $user->role) {
            $name = $user->role->slug ?? $user->role->name ?? null;
            if (is_string($name) && trim($name) !== '') {
                return strtolower(trim($name));
            }
        }

        $roleName = $user->getAttribute('role_name');
        if (is_string($roleName) && trim($roleName) !== '') {
            return strtolower(trim($roleName));
        }

        return null;
    }
}
