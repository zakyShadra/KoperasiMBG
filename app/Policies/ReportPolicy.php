<?php

namespace App\Policies;

use App\Models\User;

class ReportPolicy
{
    public function viewAny(?User $user): bool
    {
        return $this->hasAnyRole($user, ['director', 'manager', 'finance', 'gudang']);
    }

    /**
     * RPT-01: Laporan Persediaan Barang — Director, Manager, Gudang.
     */
    public function viewInventory(?User $user): bool
    {
        return $this->hasAnyRole($user, ['director', 'manager', 'gudang']);
    }

    /**
     * RPT-02: Laporan Barang Masuk & Keluar / Penjualan — Director, Manager, Finance.
     */
    public function viewMovements(?User $user): bool
    {
        return $this->hasAnyRole($user, ['director', 'manager', 'finance']);
    }

    /**
     * RPT-03: Laporan Keuangan — Director, Manager, Finance.
     */
    public function viewFinancial(?User $user): bool
    {
        return $this->hasAnyRole($user, ['director', 'manager', 'finance']);
    }

    /**
     * RPT-04: Laporan Stock Opname — Director, Manager, Finance, Gudang.
     */
    public function viewStocktakes(?User $user): bool
    {
        return $this->hasAnyRole($user, ['director', 'manager', 'finance', 'gudang']);
    }

    protected function hasAnyRole(?User $user, array $allowedRoles): bool
    {
        $role = $this->resolveRoleName($user);

        if ($role === null) {
            return true;
        }

        return in_array($role, $allowedRoles, true);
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
