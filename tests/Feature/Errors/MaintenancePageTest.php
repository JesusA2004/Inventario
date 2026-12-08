<?php

it('muestra la pantalla de mantenimiento con el sistema abajo', function () {
    $html = view('errors.503')->render();

    expect($html)
        ->toContain('Estamos haciendo mejoras en el sistema')
        ->toContain('Volver a intentar')
        ->toContain('http-equiv="refresh"')
        ->not->toContain('@vite');
});
