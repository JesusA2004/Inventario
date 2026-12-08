<?php

namespace App\Services\Rondas;

use App\Models\Ronda;
use App\Models\User;

/**
 * Reglas de acceso del módulo. Los permisos generales los aplica el
 * middleware de rutas; aquí se resuelve el acceso por ronda concreta.
 */
final class RondaAcceso
{
    public static function puedeGestionar(User $user): bool
    {
        return $user->can('gestionar-rondas');
    }

    public static function puedeVer(User $user, Ronda $ronda): bool
    {
        if ($user->can('gestionar-rondas') || ! $user->can('realizar-rondas')) {
            return $user->can('ver-rondas') || $user->can('gestionar-rondas');
        }

        return $ronda->responsable_id === $user->id;
    }

    /**
     * Solo el responsable asignado (con permiso de realizar rondas) o quien
     * gestiona rondas puede registrar lecturas en ella.
     */
    public static function puedeEjecutar(User $user, Ronda $ronda): bool
    {
        if ($user->can('gestionar-rondas')) {
            return true;
        }

        return $user->can('realizar-rondas') && $ronda->responsable_id === $user->id;
    }
}
