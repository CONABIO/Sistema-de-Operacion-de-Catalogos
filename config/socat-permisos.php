<?php

return [
    // Esta es la conexión declarada en User, Rol y ModuloSocat de SOCAT.
    'connection' => 'socat',

    // Catálogo definitivo de módulos confirmado para SOCAT.
    'tabla_modulos' => 'modulosocat',

    // Identificador del permiso que aparecerá en el menú.
    'modulo_administracion' => 'AdmPermisosPerfiles',

    // IdRol real del administrador principal. No se presupone que sea 1.
    // Sin configurar este valor nadie podrá delegar el acceso administrativo.
    'id_rol_administrador' => (int) env('SOCAT_ID_ROL_ADMINISTRADOR', 0),
];
