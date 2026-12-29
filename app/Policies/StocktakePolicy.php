<?php

namespace App\Policies;

use App\Models\Stocktake;
use App\Models\User;

class StocktakePolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Stocktake $stocktake): bool
    {
        return true;
    }

    /**
     * Hanya Gudang yang boleh membuat laporan stock opname.
     */
    public function create(?User $user): bool
    {
        $role = $this->resolveRoleName($user);

        return $role === null || $role === 'gudang';
    }

    /**
     * BR-05 & AC-15: Hanya Gudang yang boleh mengedit, dan hanya selama status masih Draft.
     * Setelah diserahkan, laporan terkunci dan tidak dapat diubah.
     */
    public function update(?User $user, Stocktake $stocktake): bool
    {
        if (! $stocktake->isDraft()) {
            return false;
        }

        $role = $this->resolveRoleName($user);

        return $role === null || $role === 'gudang';
    }

    public function submit(?User $user, Stocktake $stocktake): bool
    {
        return $this->update($user, $stocktake);
    }

    /**
     * AC-16 & AC-17: Hanya Finance yang boleh memverifikasi atau mengembalikan laporan berstatus Diserahkan.
     */
    public function verify(?User $user, Stocktake $stocktake): bool
    {
        if (! $stocktake->isSubmitted()) {
            return false;
        }

        $role = $this->resolveRoleName($user);

        return $role === null || $role === 'finance';
    }

    public function returnToGudang(?User $user, Stocktake $stocktake): bool
    {
        return $this->verify($user, $stocktake);
    }

    /**
     * AC-17: Laporan yang dikembalikan tidak dapat diedit; Gudang membuat laporan baru (revisi).
     */
    public function revise(?User $user, Stocktake $stocktake): bool
    {
        if (! $stocktake->isReturned()) {
            return false;
        }

        $role = $this->resolveRoleName($user);

        return $role === null || $role === 'gudang';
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
