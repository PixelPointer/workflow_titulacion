<?php
// Funciones de ayuda compartidas por todo el sistema (formato y nombres legibles).

function esc($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function nombre_pantalla($pantalla): string
{
    $mapa = array(
        'registro'          => 'Registro',
        'verificacion'      => 'Verificación',
        'cumple_requisitos' => 'Cumple requisitos',
        'subsanacion'       => 'Subsanación',
        'revision'          => 'Revisión',
        'otorga_aval'       => 'Otorga aval',
        'designacion'       => 'Designación',
        'evaluacion'        => 'Evaluación',
        'aprobar_proyecto'  => 'Aprobar proyecto',
        'correccion'        => 'Corrección',
        'aprobacion_final'  => 'Aprobación final',
    );
    $clave = strtolower(trim((string) $pantalla));
    if (isset($mapa[$clave])) {
        return $mapa[$clave];
    }
    return ucfirst(str_replace('_', ' ', $clave));
}

function nombre_rol($id): string
{
    $roles = array(
        1 => 'Postulante',
        2 => 'Kardex',
        3 => 'Tutor',
        4 => 'Dirección',
        5 => 'Tribunal',
    );
    $id = (int) $id;
    return isset($roles[$id]) ? $roles[$id] : 'Usuario';
}

function fecha_corta($fecha): string
{
    if (empty($fecha)) {
        return '-';
    }
    $t = strtotime((string) $fecha);
    return $t ? date('d/m/Y H:i', $t) : (string) $fecha;
}
