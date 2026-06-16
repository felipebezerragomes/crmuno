<?php

declare(strict_types=1);

namespace App\Core;

class Scope
{
    public static function isAdmin(): bool
    {
        return Auth::hasRole('admin');
    }

    public static function isVendedor(): bool
    {
        return Auth::hasRole('vendedor');
    }

    public static function isEspecificador(): bool
    {
        return Auth::hasRole('especificador');
    }

    public static function vendedorId(): ?int
    {
        $user = Auth::user();

        return $user && $user['vendedor_id'] !== null ? (int) $user['vendedor_id'] : null;
    }

    public static function arquitetoId(): ?int
    {
        $user = Auth::user();

        return $user && $user['arquiteto_id'] !== null ? (int) $user['arquiteto_id'] : null;
    }

    public static function canAccessVendedorResource(?int $vendedorId): bool
    {
        if (self::isAdmin()) {
            return true;
        }

        if (!self::isVendedor() || $vendedorId === null) {
            return false;
        }

        return self::vendedorId() === (int) $vendedorId;
    }

    public static function currentVendedorIdOrFail(): int
    {
        $vendedorId = self::vendedorId();

        if ($vendedorId === null) {
            Flash::error('Seu usuario nao esta vinculado a um vendedor.');
            Response::redirect('/dashboard');
        }

        return $vendedorId;
    }
}
