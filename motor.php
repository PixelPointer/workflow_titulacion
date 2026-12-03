<?php
session_start();
require_once __DIR__ . '/conexion.inc.php';
require_once __DIR__ . '/persistencia.inc.php';

/* ------------------------------------------------------------------ config */

const DESTINO_LOGIN      = 'index.php';
const DESTINO_BANDEJA    = 'bandeja.php';
const DESTINO_DESPACHADOR = 'despachador.php';
const PREFIJO_PANTALLAS  = 'procesos/';
const USAR_DESPACHADOR   = true;   // false => redirige directo a procesos/<pantalla>.php
const MARCAR_APROBADO_AL_FINALIZAR = true; // p11 => proyecto.estado_academico='APROBADO'
const MAX_OBSERVACION    = 2000;

/* ---------------------------------------------------------------- helpers */

/** Errores de validación controlados: el código es el status HTTP a devolver. */
class MotorException extends RuntimeException {}

function motor_param(string $nombre, $defecto = '')
{
    if (isset($_POST[$nombre])) {
        return $_POST[$nombre];
    }
    if (isset($_GET[$nombre])) {
        return $_GET[$nombre];
    }
    return $defecto;
}

function motor_texto($valor): string
{
    return trim((string) $valor);
}

/** Códigos de flujo/proceso: solo caracteres seguros y longitud acotada. */
function motor_codigo($valor): string
{
    $valor = strtolower(motor_texto($valor));
    if ($valor === '' || !preg_match('/^[a-z0-9_-]{1,20}$/', $valor)) {
        throw new MotorException('Parámetro de flujo o proceso no válido.', 400);
    }
    return $valor;
}

function normalizar_accion($valor): string
{
    $v = strtolower(motor_texto($valor));
    $v = strtr($v, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    $mapa = [
        ''          => '',
        'iniciar'   => 'iniciar', 'start' => 'iniciar', 'nuevo' => 'iniciar',
        'crear'     => 'iniciar', 'comenzar' => 'iniciar',
        'siguiente' => 'siguiente', 'next' => 'siguiente', 'avanzar' => 'siguiente',
        'continuar' => 'siguiente', 'finalizar' => 'siguiente', 'finish' => 'siguiente',
        'aceptar'   => 'siguiente',
        'anterior'  => 'anterior', 'back' => 'anterior', 'retroceder' => 'anterior',
        'volver'    => 'anterior',
        'si'        => 'si', 's' => 'si', 'yes' => 'si', 'y' => 'si',
        '1'         => 'si', 'true' => 'si',
        'no'        => 'no', 'n' => 'no', '0' => 'no', 'false' => 'no',
    ];
    return $mapa[$v] ?? '';
}

/** Acepta `accion`, `decision` o el name del botón pulsado. */
function leer_accion(): string
{
    $origenes = [
        motor_param('accion', ''),
        motor_param('decision', ''),
        motor_param('Siguiente', ''), motor_param('siguiente', ''),
        motor_param('Anterior', ''),  motor_param('anterior', ''),
        motor_param('Si', ''),        motor_param('si', ''),
        motor_param('No', ''),        motor_param('no', ''),
    ];
    foreach ($origenes as $origen) {
        if (motor_texto($origen) === '') {
            continue;
        }
        $accion = normalizar_accion($origen);
        if ($accion !== '') {
            return $accion;
        }
    }
    return '';
}

function redirigir(string $url): void
{
    header('Location: ' . $url, true, 302);
    exit;
}

function motor_error(string $mensaje, int $codigo = 400): void
{
    http_response_code($codigo);
    $seguro = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
       . '<title>Error del flujo</title>'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">'
       . '</head><body><div class="container mt-5"><div class="alert alert-danger">'
       . '<h4>No se pudo procesar el trámite</h4><p>' . $seguro . '</p></div>'
       . '<a class="btn btn-primary" href="' . DESTINO_BANDEJA . '">Volver a la bandeja</a>'
       . '</div></body></html>';
    exit;
}

/** Construye la URL de la siguiente pantalla (contrato documentado arriba). */
function url_proceso(string $flujo, string $proceso, int $nro, ?int $idProyecto, string $pantalla): string
{
    $params = [
        'flujo'       => $flujo,
        'proceso'     => $proceso,
        'nro_tramite' => $nro,
    ];
    if ($idProyecto !== null && $idProyecto > 0) {
        $params['id_proyecto'] = $idProyecto;
    }
    if ($pantalla !== '') {
        $params['pantalla'] = $pantalla;
    }
    $query = http_build_query($params);

    if (USAR_DESPACHADOR || $pantalla === '') {
        return DESTINO_DESPACHADOR . '?' . $query;
    }
    return PREFIJO_PANTALLAS . rawurlencode($pantalla) . '.php?' . $query;
}

function url_bandeja(string $flujo, int $nro, ?int $idProyecto): string
{
    $params = ['flujo' => $flujo, 'nro_tramite' => $nro, 'estado' => 'finalizado'];
    if ($idProyecto !== null && $idProyecto > 0) {
        $params['id_proyecto'] = $idProyecto;
    }
    return DESTINO_BANDEJA . '?' . http_build_query($params);
}

/** Fila de definición del proceso (validada contra flujo_proceso). */
function obtener_proceso(mysqli $db, string $flujo, string $proceso): ?array
{
    $sql = "SELECT id, flujo, proceso, proceso_siguiente, tipo, rol_id, pantalla
            FROM flujo_proceso WHERE flujo = ? AND proceso = ? LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('ss', $flujo, $proceso);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $fila ?: null;
}

/** Fila activa (sin fecha_fin) del trámite; la más reciente si hubiera varias. */
function historial_activo(mysqli $db, int $nro): ?array
{
    $sql = "SELECT id, flujo, proceso, usuario_id FROM historial
            WHERE nro_tramite = ? AND fecha_fin IS NULL ORDER BY id DESC LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $nro);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $fila ?: null;
}

function abrir_historial(mysqli $db, int $nro, string $flujo, string $proceso, int $usuarioId): int
{
    $sql = "INSERT INTO historial
            (nro_tramite, flujo, proceso, usuario_id, fecha_ini, fecha_fin, observacion)
            VALUES (?, ?, ?, ?, NOW(), NULL, NULL)";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('issi', $nro, $flujo, $proceso, $usuarioId);
    $stmt->execute();
    $id = (int) $db->insert_id;
    $stmt->close();
    return $id;
}

function cerrar_historial(mysqli $db, int $idHistorial, string $observacion): void
{
    $obs = $observacion !== '' ? substr($observacion, 0, MAX_OBSERVACION) : null;
    if ($obs !== null) {
        $sql = "UPDATE historial SET fecha_fin = NOW(), observacion = ?
                WHERE id = ? AND fecha_fin IS NULL";
        $stmt = $db->prepare($sql);
        $stmt->bind_param('si', $obs, $idHistorial);
    } else {
        $sql = "UPDATE historial SET fecha_fin = NOW()
                WHERE id = ? AND fecha_fin IS NULL";
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $idHistorial);
    }
    $stmt->execute();
    $stmt->close();
}

/**
 * Procesos que pueden anteceder al actual según la BD (inverso de 'siguiente'
 * y de si/no). El JOIN con flujo_proceso garantiza que el predecesor esté
 * definido en el MISMO flujo, aunque la decisión venga de condicional.
 */
function predecesores(mysqli $db, string $flujo, string $proceso): array
{
    $lista = [];

    $sql = "SELECT DISTINCT fp.proceso
            FROM flujo_proceso fp
            WHERE fp.flujo = ? AND LOWER(fp.proceso_siguiente) = ?
              AND LOWER(fp.proceso) <> ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('sss', $flujo, $proceso, $proceso);
    $stmt->execute();
    foreach ($stmt->get_result() as $fila) {
        $lista[] = strtolower((string) $fila['proceso']);
    }
    $stmt->close();

    $sql = "SELECT DISTINCT c.proceso
            FROM condicional c
            INNER JOIN flujo_proceso fp
                    ON fp.flujo = c.flujo AND LOWER(fp.proceso) = LOWER(c.proceso)
            WHERE c.flujo = ? AND (LOWER(c.si) = ? OR LOWER(c.no) = ?)
              AND LOWER(c.proceso) <> ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('ssss', $flujo, $proceso, $proceso, $proceso);
    $stmt->execute();
    foreach ($stmt->get_result() as $fila) {
        $lista[] = strtolower((string) $fila['proceso']);
    }
    $stmt->close();

    return array_values(array_unique(array_filter($lista)));
}

/**
 * Elige el predecesor real del trámite dentro del flujo (el más reciente en el
 * historial); si no hay historial, el primero ordenado.
 * Solo lo acepta si existe en este flujo y es del MISMO ROL que el proceso
 * actual, igual que la validación que muestra el botón en la pantalla.
 */
function elegir_predecesor(
    mysqli $db,
    int $nro,
    string $flujo,
    string $procesoActual,
    array $predecesores,
    int $rol
): ?string {
    if (!$predecesores) {
        return null;
    }

    $elegido = null;
    $sql = "SELECT LOWER(proceso) AS proceso FROM historial
            WHERE nro_tramite = ? AND flujo = ? AND LOWER(proceso) <> ?
            ORDER BY fecha_ini DESC, id DESC";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('iss', $nro, $flujo, $procesoActual);
    $stmt->execute();
    foreach ($stmt->get_result() as $fila) {
        $candidato = strtolower((string) $fila['proceso']);
        if (in_array($candidato, $predecesores, true)) {
            $elegido = $candidato;
            break;
        }
    }
    $stmt->close();

    if ($elegido === null) {
        sort($predecesores, SORT_NATURAL);
        $elegido = $predecesores[0];
    }

    $info = obtener_proceso($db, $flujo, $elegido);
    if ($info === null || (int) $info['rol_id'] !== $rol) {
        return null;
    }
    return $elegido;
}

/** Resuelve si/no desde la tabla condicional. */
function destino_condicional(mysqli $db, string $flujo, string $proceso, string $decision): ?string
{
    $sql = "SELECT si, no FROM condicional WHERE flujo = ? AND proceso = ? LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('ss', $flujo, $proceso);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$fila) {
        throw new MotorException(
            "No hay configuración condicional para {$flujo}/{$proceso}.", 404
        );
    }
    $destino = strtolower(motor_texto($decision === 'si' ? $fila['si'] : $fila['no']));
    return $destino === '' ? null : $destino;
}

/** Crea el proyecto cuando el proceso inicial llega sin nro_tramite. */
function crear_proyecto(mysqli $db, int $usuarioId): array
{
    $modalidad = strtoupper(motor_texto(motor_param('modalidad', 'PROYECTO')));
    if (!in_array($modalidad, ['TESIS', 'PROYECTO', 'TRABAJO DIRIGIDO'], true)) {
        $modalidad = 'PROYECTO';
    }

    $idPostulante = motor_texto(motor_param('id_postulante', ''));
    if ($idPostulante === '') {
        $stmt = $db->prepare("SELECT matricula FROM postulante WHERE usuario_id = ? ORDER BY matricula LIMIT 1");
        $stmt->bind_param('i', $usuarioId);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $idPostulante = $fila ? (string) $fila['matricula'] : '';
    }
    $idPostulante = $idPostulante !== '' ? substr($idPostulante, 0, 10) : null;

    $tutorId = (int) motor_param('tutor_id', 0);
    if ($tutorId > 0) {
        $stmt = $db->prepare("SELECT id FROM usuario WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $tutorId);
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $tutorId = $existe ? (int) $tutorId : 0;
    }
    $tutorIdParam = $tutorId > 0 ? $tutorId : null;

    $tutor  = motor_texto(motor_param('tutor', ''));
    $titulo = motor_texto(motor_param('titulo', ''));
    $tutorParam  = $tutor !== '' ? substr($tutor, 0, 100) : null;
    $tituloParam = $titulo !== '' ? substr($titulo, 0, 200) : null;

    $sql = "INSERT INTO proyecto
            (nro_tramite, id_postulante, tutor_id, tutor, titulo, modalidad, estado_academico)
            VALUES (?, ?, ?, ?, ?, ?, 'EN_PROCESO')";

    // Reintenta si otro proceso concurrentemente tomó el mismo nro_tramite.
    // Tipos: i(nro), s(id_postulante), i(tutor_id), s(tutor), s(titulo), s(modalidad).
    for ($intento = 0; $intento < 4; $intento++) {
        $stmtMax = $db->prepare("SELECT COALESCE(MAX(nro_tramite), 0) + 1 AS n FROM proyecto FOR UPDATE");
        $stmtMax->execute();
        $nro = (int) $stmtMax->get_result()->fetch_assoc()['n'];
        $stmtMax->close();

        $stmt = $db->prepare($sql);
        $stmt->bind_param('isisss', $nro, $idPostulante, $tutorIdParam, $tutorParam, $tituloParam, $modalidad);
        if ($stmt->execute()) {
            $idProyecto = (int) $db->insert_id;
            $stmt->close();
            return [$nro, $idProyecto];
        }
        $stmt->close();
        if ((int) $db->errno !== 1062) { // 1062 = entrada duplicada
            throw new RuntimeException('No se pudo crear el proyecto: ' . $db->error);
        }
    }
    throw new RuntimeException('No se pudo generar un nro_tramite único.');
}

/** Actualiza datos de proyecto enviados por la pantalla p1 antes de avanzar. */
function actualizar_proyecto_p1(mysqli $db, int $nro): void
{
    $idPostulante = motor_texto(motor_param('id_postulante', ''));
    $tutor        = motor_texto(motor_param('tutor', ''));
    $titulo       = motor_texto(motor_param('titulo', ''));
    $modalidad    = strtoupper(motor_texto(motor_param('modalidad', '')));
    $tutorId      = (int) motor_param('tutor_id', 0);

    $pIdPost = $idPostulante !== '' ? substr($idPostulante, 0, 10) : null;
    $pTutor  = $tutor !== '' ? substr($tutor, 0, 100) : null;
    $pTitulo = $titulo !== '' ? substr($titulo, 0, 200) : null;
    $pMod    = in_array($modalidad, ['TESIS', 'PROYECTO', 'TRABAJO DIRIGIDO'], true) ? $modalidad : null;
    $pTutorId = $tutorId > 0 ? $tutorId : null;

    $sql = "UPDATE proyecto SET
                id_postulante = COALESCE(?, id_postulante),
                tutor_id      = COALESCE(?, tutor_id),
                tutor         = COALESCE(?, tutor),
                titulo        = COALESCE(?, titulo),
                modalidad     = COALESCE(?, modalidad)
            WHERE nro_tramite = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('sisssi', $pIdPost, $pTutorId, $pTutor, $pTitulo, $pMod, $nro);
    $stmt->execute();
    $stmt->close();
}

function marcar_proyecto_finalizado(mysqli $db, int $nro): void
{
    if (!MARCAR_APROBADO_AL_FINALIZAR) {
        return;
    }
    $stmt = $db->prepare("UPDATE proyecto SET estado_academico = 'APROBADO' WHERE nro_tramite = ?");
    $stmt->bind_param('i', $nro);
    $stmt->execute();
    $stmt->close();
}

/* --------------------------------------------------- 1) sesión y parámetros */

if (empty($_SESSION['id'])) {
    redirigir(DESTINO_LOGIN);
}
$usuarioId = (int) $_SESSION['id'];
$rolSesion = isset($_SESSION['rol'])
    ? (int) $_SESSION['rol']
    : (int) ($_SESSION['rol_id'] ?? 0);

if ($usuarioId <= 0 || $rolSesion <= 0) {
    motor_error('La sesión no es válida. Inicie sesión nuevamente.', 401);
}

$flujo      = motor_codigo(motor_param('flujo', ''));
$proceso    = motor_codigo(motor_param('proceso', ''));
$nroParam   = (int) motor_param('nro_tramite', 0);
$idProyParam = (int) motor_param('id_proyecto', 0);
$accion     = leer_accion();
$observacion = strip_tags(motor_texto(motor_param('observacion', '')));

/* -------------------------------------- 2) definición del proceso y su rol */

try {
    $proc = obtener_proceso($conexion, $flujo, $proceso);
} catch (Throwable $e) {
    motor_error('No se pudo consultar la definición del flujo.', 500);
}
if (!$proc) {
    motor_error("El proceso '{$proceso}' no existe en el flujo '{$flujo}'.", 404);
}

$tipoProc = strtolower((string) $proc['tipo']); // 'i' | 'p' | 'c' | 'f'
$rolProc  = $proc['rol_id'] !== null ? (int) $proc['rol_id'] : 0;
if ($rolProc > 0 && $rolSesion !== $rolProc) {
    motor_error('Su rol no tiene permiso para ejecutar este proceso.', 403);
}

/* ---------------------------- 3) transacción: trámite, historial y proyecto */

$conexion->autocommit(false);
$conexion->begin_transaction();

$payload = [
    'ok'              => true,
    'flujo'           => $flujo,
    'proceso_actual'  => $proceso,
    'tipo'            => $tipoProc,
    'accion'          => $accion,
    'nro_tramite'     => null,
    'id_proyecto'     => null,
    'proceso_destino' => null,
    'pantalla'        => null,
    'finalizado'      => false,
    'historial_cerrado' => null,
    'historial_abierto' => null,
    'url'             => null,
];

try {
    /* --- resolver el identificador del trámite ------------------------- */
    $nroTramite = $nroParam;
    $idProyecto = $idProyParam;

    if ($nroTramite <= 0 && $idProyecto > 0) {
        $stmt = $conexion->prepare("SELECT id_proyecto, nro_tramite FROM proyecto WHERE id_proyecto = ? LIMIT 1");
        $stmt->bind_param('i', $idProyecto);
        $stmt->execute();
        $filaProy = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$filaProy) {
            throw new MotorException('No existe el proyecto indicado.', 404);
        }
        $nroTramite = (int) $filaProy['nro_tramite'];
    } elseif ($nroTramite > 0 && $idProyecto <= 0) {
        $stmt = $conexion->prepare("SELECT id_proyecto FROM proyecto WHERE nro_tramite = ? LIMIT 1");
        $stmt->bind_param('i', $nroTramite);
        $stmt->execute();
        $filaProy = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $idProyecto = $filaProy ? (int) $filaProy['id_proyecto'] : 0;
    }

    if ($nroTramite <= 0) {
        if ($tipoProc !== 'i') {
            throw new MotorException(
                'Falta nro_tramite (o id_proyecto). Para iniciar un trámite use el proceso inicial p1.', 400
            );
        }
        [$nroTramite, $idProyecto] = crear_proyecto($conexion, $usuarioId);
    }

    $payload['nro_tramite'] = $nroTramite;
    $payload['id_proyecto'] = $idProyecto > 0 ? $idProyecto : null;

    /* --- fila activa: coincide con el proceso solicitado ---------------- */
    $activo = historial_activo($conexion, $nroTramite);

    if ($accion === '' || $accion === 'iniciar') {
        // Modo entrada: no se transiciona, solo se garantiza el registro abierto.
        if ($activo === null) {
            $idNuevo = abrir_historial($conexion, $nroTramite, $flujo, $proceso, $usuarioId);
            $payload['historial_abierto'] = $idNuevo;
        } elseif (strtolower((string) $activo['proceso']) !== $proceso) {
            throw new MotorException(
                'El trámite está activo en ' . strtoupper((string) $activo['proceso'])
                . ', no en ' . strtoupper($proceso) . '.', 409
            );
        }
        $destino  = $proceso;
        $datosProc = $proc;
    } else {
        // Modo transición: se cierra la fila activa y se abre la del destino.
        if ($activo === null) {
            // Auto-recuperación: no había fila abierta; se documenta con una apertura y cierre.
            $idRec = abrir_historial($conexion, $nroTramite, $flujo, $proceso, $usuarioId);
            cerrar_historial($conexion, $idRec, $observacion);
            $activo = ['id' => $idRec, 'proceso' => $proceso];
        }
        if (strtolower((string) $activo['proceso']) !== $proceso) {
            throw new MotorException(
                'El trámite está activo en ' . strtoupper((string) $activo['proceso'])
                . ', no en ' . strtoupper($proceso) . '.', 409
            );
        }

        cerrar_historial($conexion, (int) $activo['id'], $observacion);
        $payload['historial_cerrado'] = (int) $activo['id'];

        // Al retroceder, el botón "Anterior" envía también los campos que el
        // usuario tenía escritos: se guardan como borrador de este proceso.
        if ($accion === 'anterior') {
            $datosPantalla = proceso_datos_desde_post($_POST);
            if ($datosPantalla !== array()) {
                proceso_datos_guardar($conexion, $nroTramite, $flujo, $proceso, $datosPantalla);
            }
        }

        if ($tipoProc === 'i') {
            actualizar_proyecto_p1($conexion, $nroTramite);
        }

        /* --- Calcular destino ------------------------------------------ */
        if ($accion === 'anterior') {
            $pred = predecesores($conexion, $flujo, $proceso);
            $destino = elegir_predecesor($conexion, $nroTramite, $flujo, $proceso, $pred, $rolProc);
            if ($destino === null) {
                throw new MotorException(
                    'El proceso ' . strtoupper($proceso) . ' no tiene un proceso anterior del mismo rol en este flujo.',
                    400
                );
            }
        } elseif ($tipoProc === 'c') {
            if ($accion !== 'si' && $accion !== 'no') {
                throw new MotorException(
                    'El proceso ' . strtoupper($proceso) . ' es condicional: envíe accion=Si o accion=No.', 400
                );
            }
            $destino = destino_condicional($conexion, $flujo, $proceso, $accion);
        } elseif ($tipoProc === 'f') {
            $destino = null; // cierre del trámite
        } else {
            $destino = strtolower(motor_texto($proc['proceso_siguiente']));
            $destino = $destino === '' ? null : $destino;
        }

        if ($destino === null) {
            proceso_datos_borrar($conexion, $nroTramite);
            marcar_proyecto_finalizado($conexion, $nroTramite);
            $payload['finalizado'] = true;
            $payload['url'] = url_bandeja($flujo, $nroTramite, $idProyecto > 0 ? $idProyecto : null);
        } else {
            $datosProc = obtener_proceso($conexion, $flujo, $destino);
            if (!$datosProc) {
                throw new MotorException(
                    "El proceso destino '{$destino}' no existe en el flujo '{$flujo}'.", 404
                );
            }
            $payload['historial_abierto'] = abrir_historial(
                $conexion, $nroTramite, $flujo, $destino, $usuarioId
            );
            $payload['proceso_destino'] = $destino;
            $payload['pantalla'] = (string) $datosProc['pantalla'];
            $payload['url'] = url_proceso(
                $flujo, $destino, $nroTramite,
                $idProyecto > 0 ? $idProyecto : null,
                (string) $datosProc['pantalla']
            );
        }
    }

    // Modo entrada: la URL apunta a la pantalla del proceso actual.
    if ($payload['url'] === null) {
        $payload['proceso_destino'] = $proceso;
        $payload['pantalla'] = (string) $proc['pantalla'];
        $payload['url'] = url_proceso(
            $flujo, $proceso, $nroTramite,
            $idProyecto > 0 ? $idProyecto : null,
            (string) $proc['pantalla']
        );
    }

    $conexion->commit();
} catch (Throwable $e) {
    $conexion->rollback();
    if ($e instanceof MotorException) {
        $mensaje = $e->getMessage();
        $codigo  = (int) $e->getCode() ?: 400;
    } else {
        error_log('motor.php: ' . $e->getMessage());
        $mensaje = 'Error interno al procesar el trámite. Intente nuevamente.';
        $codigo  = 500;
    }

    motor_error($mensaje, $codigo);
}

redirigir((string) $payload['url']);
