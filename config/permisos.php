<?php
return [
    'catalogo' => [
        'reservas.ver' => 'Consultar reservas',
        'reservas.checkin' => 'Registrar entradas',
        'reservas.checkout' => 'Registrar salidas y cobrar saldo',
        'disponibilidad.ver' => 'Consultar disponibilidad',
        'habitaciones.gestionar' => 'Gestionar habitaciones',
        'mensajes.gestionar' => 'Consultar y marcar mensajes',
        'usuarios.gestionar' => 'Administrar usuarios',
        'permisos.gestionar' => 'Administrar permisos',
    ],
    'recepcionista' => [
        'reservas.ver', 'reservas.checkin', 'reservas.checkout',
        'disponibilidad.ver', 'mensajes.gestionar',
    ],
    'solo_administrador' => ['usuarios.gestionar', 'permisos.gestionar'],
];
