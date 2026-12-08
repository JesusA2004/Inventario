<?php

namespace App\Services\People;

use RuntimeException;

class PeopleException extends RuntimeException
{
    /** Errores de autenticación/permiso: reintentar no sirve. */
    public function esDefinitivo(): bool
    {
        return in_array($this->getCode(), [401, 403, 404, 422], true);
    }
}
