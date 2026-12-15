<?php

namespace App\Traits;

trait HasGenderScope
{
    /**
     * Returns the gender scope based on logged-in user's profile person gender.
     */
    protected function genderScope(): ?string
    {
        $user = auth()->user();
        if (!$user) return null;

        // Central roles bypass gender scoping (all access: Putra & Putri)
        if ($user->hasRole([
            'super-admin',
            'admin',
            'manajemen',
            'pengasuh',
            'bendahara',
            'bendahara-pondok',
            'bendahara-pusat',
            'bendahara-unit',
            'admin-data',
        ])) {
            return null;
        }

        // Gender-specific roles
        if ($user->hasRole(['bendahara-putra', 'lurah-putra', 'sekretaris-putra'])) {
            return 'L';
        }
        if ($user->hasRole(['bendahara-putri', 'lurah-putri', 'sekretaris-putri'])) {
            return 'P';
        }

        // Check associated person profile
        if ($user->person?->gender) {
            return $user->person->gender;
        }

        return null;
    }

    /**
     * Strict gender scope khusus fitur Syahriah & Event Pengurus.
     * Hanya super-admin yang mengembalikan null; selain itu wajib 'L' atau 'P', atau '__BLOCKED__'.
     */
    protected function pengurusGenderScope(): ?string
    {
        $user = auth()->user();
        if (!$user) {
            return '__BLOCKED__';
        }

        return $user->pengurusGenderScope();
    }

    protected function isPengurusGenderBlocked(): bool
    {
        return $this->pengurusGenderScope() === '__BLOCKED__';
    }
}
