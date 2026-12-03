<?php
/**
 * Utilidades compartidas por las pantallas del flujo (carpeta procesos/).
 * Cada pantalla empieza con:  require_once __DIR__ . '/_comun.php';
 */
session_start();
require_once __DIR__ . '/../conexion.inc.php';
require_once __DIR__ . '/../ayudas.php';
require_once __DIR__ . '/../persistencia.inc.php';

const PDF_MAX_BYTES = 10485760; // 10 MB

/* ------------------------------------------------------------ contexto */

function param_pantalla($nombre)
{
    if (isset($_POST[$nombre])) {
        return $_POST[$nombre];
    }
    if (isset($_GET[$nombre])) {
        return $_GET[$nombre];
    }
    return '';
}

/**
 * Valida sesión, rol, pantalla y que el trámite esté activo en este proceso.
 * Si algo no cuadra, vuelve a la bandeja. Devuelve los datos del trámite.
 */
function pantalla_contexto(mysqli $db, string $pantalla): array
{
    if (empty($_SESSION['id'])) {
        header('Location: ../index.php');
        exit;
    }
    $usuarioId = (int) $_SESSION['id'];
    $rol = (int) (isset($_SESSION['rol']) ? $_SESSION['rol'] : 0);

    $flujo   = strtolower(trim((string) param_pantalla('flujo')));
    $proceso = strtolower(trim((string) param_pantalla('proceso')));
    $nro     = (int) param_pantalla('nro_tramite');

    $sql = "SELECT p.id_proyecto, p.nro_tramite, p.id_postulante, p.tutor_id, p.tutor, p.titulo,
                   p.modalidad, p.estado_academico,
                   h.id AS historial_id, h.fecha_ini, h.flujo, h.proceso,
                   fp.pantalla, fp.rol_id, fp.proceso_siguiente, fp.tipo
            FROM historial h
            INNER JOIN proyecto p ON p.nro_tramite = h.nro_tramite
            INNER JOIN flujo_proceso fp ON fp.flujo = h.flujo AND fp.proceso = h.proceso
            WHERE h.fecha_fin IS NULL
              AND h.nro_tramite = ? AND h.flujo = ? AND h.proceso = ?
              AND fp.pantalla = ? AND fp.rol_id = ?
            ORDER BY h.id DESC LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('isssi', $nro, $flujo, $proceso, $pantalla, $rol);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$fila) {
        header('Location: ../bandeja.php');
        exit;
    }

    // El postulante solo puede atender sus propios trámites
    if ($rol === 1) {
        $matricula = (string) $fila['id_postulante'];
        $stmt = $db->prepare('SELECT 1 FROM postulante WHERE matricula = ? AND usuario_id = ? LIMIT 1');
        $stmt->bind_param('si', $matricula, $usuarioId);
        $stmt->execute();
        $propio = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$propio) {
            header('Location: ../bandeja.php');
            exit;
        }
    }

    $fila['usuario_id'] = $usuarioId;
    $fila['rol'] = $rol;
    return $fila;
}

/* ------------------------------------------------------------ consultas */

function datos_postulante(mysqli $db, $matricula): ?array
{
    $matricula = (string) $matricula;
    if ($matricula === '') {
        return null;
    }
    $sql = 'SELECT po.matricula, po.carrera, u.nombre, u.apellido, u.correo
            FROM postulante po
            INNER JOIN usuario u ON u.id = po.usuario_id
            WHERE po.matricula = ? LIMIT 1';
    $stmt = $db->prepare($sql);
    $stmt->bind_param('s', $matricula);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $fila ? $fila : null;
}

function lista_tutores(mysqli $db): array
{
    $lista = array();
    $res = $db->query('SELECT id, nombre, apellido FROM usuario WHERE rol_id = 3 ORDER BY apellido, nombre');
    if ($res) {
        while ($f = $res->fetch_assoc()) {
            $lista[] = $f;
        }
    }
    return $lista;
}

function documentos_proyecto(mysqli $db, int $idProyecto): array
{
    $lista = array();
    $stmt = $db->prepare('SELECT id_documento, etapa, version, ruta_pdf, fecha_subida
                          FROM documento WHERE id_proyecto = ?
                          ORDER BY fecha_subida DESC, id_documento DESC');
    $stmt->bind_param('i', $idProyecto);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($f = $res->fetch_assoc()) {
        $lista[] = $f;
    }
    $stmt->close();
    return $lista;
}

function historial_tramite(mysqli $db, int $nro): array
{
    $lista = array();
    $sql = 'SELECT h.id, h.flujo, h.proceso, h.fecha_ini, h.fecha_fin, h.observacion, fp.pantalla, fp.rol_id
            FROM historial h
            LEFT JOIN flujo_proceso fp ON fp.flujo = h.flujo AND fp.proceso = h.proceso
            WHERE h.nro_tramite = ?
            ORDER BY h.id ASC';
    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $nro);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($f = $res->fetch_assoc()) {
        $lista[] = $f;
    }
    $stmt->close();
    return $lista;
}

/** Última observación cerrada de otro proceso (la que dejó quien atendió antes). */
function ultima_observacion(mysqli $db, int $nro, string $procesoActual): ?array
{
    $sql = "SELECT h.proceso, h.fecha_fin, h.observacion, fp.pantalla, fp.rol_id
            FROM historial h
            LEFT JOIN flujo_proceso fp ON fp.flujo = h.flujo AND fp.proceso = h.proceso
            WHERE h.nro_tramite = ? AND h.proceso <> ? AND h.fecha_fin IS NOT NULL
              AND h.observacion IS NOT NULL AND h.observacion <> ''
            ORDER BY h.id DESC LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('is', $nro, $procesoActual);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $fila ? $fila : null;
}

/** Pantalla y rol de un proceso del flujo (para mostrar "qué sigue"). */
function info_proceso(mysqli $db, string $flujo, $proceso): ?array
{
    $proceso = strtolower(trim((string) $proceso));
    if ($proceso === '') {
        return null;
    }
    $stmt = $db->prepare('SELECT proceso, pantalla, rol_id FROM flujo_proceso WHERE flujo = ? AND proceso = ? LIMIT 1');
    $stmt->bind_param('ss', $flujo, $proceso);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $fila ? $fila : null;
}

/**
 * Predecesores declarados en la BD para un proceso dentro de un MISMO flujo.
 * Se consideran las transiciones normales (flujo_proceso.proceso_siguiente)
 * y las decisiones condicionales (condicional.si / condicional.no).
 *
 * El JOIN con flujo_proceso en el caso condicional evita que un proceso que
 * solo existe en otro flujo sea tratado como predecesor de este.
 */
function predecesores_flujo(mysqli $db, string $flujo, string $proceso): array
{
    $lista = array();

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
 * Proceso anterior que puede ofrecerse en la pantalla.
 *
 * Reglas (todas leídas de la BD):
 *  1) debe existir un predecesor definido en el MISMO flujo;
 *  2) se toma el que realmente se ejecutó en el historial de este trámite
 *     (mismo criterio que motor.php), o el primero ordenado si no hay historial;
 *  3) el predecesor debe pertenecer al MISMO ROL que la pantalla actual.
 *
 * Devuelve array(proceso, pantalla, rol_id) o null cuando no hay botón.
 */
function proceso_anterior(mysqli $db, array $ctx): ?array
{
    $flujo     = strtolower(trim((string) $ctx['flujo']));
    $actual    = strtolower(trim((string) $ctx['proceso']));
    $rolActual = (int) (isset($ctx['rol_id']) ? $ctx['rol_id'] : (isset($ctx['rol']) ? $ctx['rol'] : 0));
    $nro       = (int) $ctx['nro_tramite'];

    if ($flujo === '' || $actual === '' || $rolActual <= 0 || $nro <= 0) {
        return null;
    }

    $candidatos = predecesores_flujo($db, $flujo, $actual);
    if (!$candidatos) {
        return null;
    }

    $elegido = null;
    $stmt = $db->prepare("SELECT LOWER(proceso) AS proceso FROM historial
                          WHERE nro_tramite = ? AND flujo = ? AND LOWER(proceso) <> ?
                          ORDER BY fecha_ini DESC, id DESC");
    $stmt->bind_param('iss', $nro, $flujo, $actual);
    $stmt->execute();
    foreach ($stmt->get_result() as $fila) {
        $candidato = strtolower((string) $fila['proceso']);
        if (in_array($candidato, $candidatos, true)) {
            $elegido = $candidato;
            break;
        }
    }
    $stmt->close();

    if ($elegido === null) {
        sort($candidatos, SORT_NATURAL);
        $elegido = $candidatos[0];
    }

    // Clave: el anterior debe estar definido en este flujo y ser del mismo rol.
    $info = info_proceso($db, $flujo, $elegido);
    if ($info === null || (int) $info['rol_id'] !== $rolActual) {
        return null;
    }
    return $info;
}

/**
 * Botón "Anterior". Solo se dibuja si proceso_anterior() encontró un predecesor
 * válido (mismo flujo y mismo rol). Envía accion=anterior al motor del workflow.
 */
function render_boton_anterior(mysqli $db, array $ctx, string $clase = ''): void
{
    $anterior = proceso_anterior($db, $ctx);
    if ($anterior === null) {
        return;
    }

    $etiqueta = 'Anterior: ' . nombre_pantalla($anterior['pantalla']);
    $clase = trim($clase);

    echo '<form method="POST" action="../motor.php" class="mt-2" data-form-anterior>';
    echo '<input type="hidden" name="flujo" value="' . esc($ctx['flujo']) . '">';
    echo '<input type="hidden" name="proceso" value="' . esc($ctx['proceso']) . '">';
    echo '<input type="hidden" name="nro_tramite" value="' . (int) $ctx['nro_tramite'] . '">';
    echo '<input type="hidden" name="id_proyecto" value="' . (int) $ctx['id_proyecto'] . '">';
    echo '<input type="hidden" name="accion" value="anterior">';
    echo '<button type="submit" class="btn btn-outline-primary' . ($clase !== '' ? ' ' . esc($clase) : '') . '">';
    echo '<i class="bi bi-arrow-left-circle"></i> ' . esc($etiqueta);
    echo '</button>';
    echo '</form>';
}

/** Destinos si/no de un proceso condicional. */
function destinos_condicional(mysqli $db, string $flujo, string $proceso): array
{
    $stmt = $db->prepare('SELECT si, no FROM condicional WHERE flujo = ? AND proceso = ? LIMIT 1');
    $stmt->bind_param('ss', $flujo, $proceso);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$fila) {
        return array('si' => '', 'no' => '');
    }
    return array('si' => (string) $fila['si'], 'no' => (string) $fila['no']);
}

/* ------------------------------------------------------------ utilidades */

/** Quita etiquetas y caracteres fuera de Latin-1 (las tablas son latin1). */
function limpiar_texto($texto, int $max): string
{
    $t = trim(strip_tags((string) $texto));
    $t = str_replace("\r\n", "\n", $t);
    $limpio = preg_replace('/[^\x{0009}\x{000A}\x{0020}-\x{007E}\x{00A0}-\x{00FF}]/u', '', $t);
    if ($limpio === null) {
        $limpio = '';
    }
    return mb_substr($limpio, 0, $max, 'UTF-8');
}

/**
 * Valida y guarda un PDF en uploads/ y lo registra en la tabla documento.
 * Devuelve array(true, '') o array(false, 'mensaje').
 */
function guardar_pdf(mysqli $db, int $idProyecto, string $etapa, array $archivo): array
{
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return array(false, 'Debes adjuntar un archivo PDF.');
    }
    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        return array(false, 'El PDF supera el tamaño máximo permitido (10 MB).');
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        return array(false, 'No se pudo subir el archivo (código ' . (int) $archivo['error'] . ').');
    }
    if ($archivo['size'] > PDF_MAX_BYTES) {
        return array(false, 'El PDF supera el tamaño máximo permitido (10 MB).');
    }
    if (!is_uploaded_file($archivo['tmp_name'])) {
        return array(false, 'El archivo recibido no es válido.');
    }
    $ext = strtolower(pathinfo((string) $archivo['name'], PATHINFO_EXTENSION));
    $fh = fopen($archivo['tmp_name'], 'rb');
    $cabecera = $fh ? fread($fh, 5) : '';
    if ($fh) {
        fclose($fh);
    }
    if ($ext !== 'pdf' || $cabecera !== '%PDF-') {
        return array(false, 'El archivo debe ser un PDF válido.');
    }

    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
            error_log('guardar_pdf: no se pudo crear el directorio ' . $dir);
            return array(false, 'No se pudo crear la carpeta de archivos (uploads).');
        }
    }
    // En XAMPP/LAMP el servidor web corre como "daemon" y la carpeta suele
    // pertenecer al usuario que desplegó el código: sin permiso de escritura
    // move_uploaded_file() falla con un mensaje genérico.
    if (!is_writable($dir)) {
        @chmod($dir, 0775);
    }
    if (!is_writable($dir)) {
        $uid = function_exists('posix_geteuid') ? posix_geteuid() : getmyuid();
        error_log('guardar_pdf: directorio sin escritura: ' . $dir . ' (uid=' . $uid . ')');
        return array(false, 'La carpeta uploads no tiene permisos de escritura para el servidor web.'
                            . ' Otorga escritura al usuario del servidor (p. ej.: chmod 775 uploads).');
    }

    $stmt = $db->prepare('SELECT COALESCE(MAX(version), 0) + 1 AS v FROM documento WHERE id_proyecto = ? AND etapa = ?');
    $stmt->bind_param('is', $idProyecto, $etapa);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $version = $fila ? (int) $fila['v'] : 1;

    $nombre = 'p' . $idProyecto . '_' . strtolower($etapa) . '_v' . $version . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $destino = $dir . '/' . $nombre;

    // move_uploaded_file() es la vía correcta; en algunos entornos (open_basedir,
    // montajes o ACLs) falla aunque el directorio sea escribible. Se intenta
    // copy() como respaldo sobre el archivo ya validado como subido.
    $guardado = @move_uploaded_file($archivo['tmp_name'], $destino);
    if (!$guardado) {
        $guardado = @copy($archivo['tmp_name'], $destino);
        if ($guardado) {
            @unlink($archivo['tmp_name']);
        }
    }
    if (!$guardado) {
        $ultimo = error_get_last();
        $detalle = is_array($ultimo) && isset($ultimo['message']) ? $ultimo['message'] : 'error desconocido';
        error_log('guardar_pdf: no se pudo guardar ' . $destino . ' :: ' . $detalle);
        return array(false, 'No se pudo guardar el archivo en el servidor.'
                            . ' Revisa los permisos de la carpeta uploads y el log de errores de PHP.');
    }

    $ruta = 'uploads/' . $nombre;
    $stmt = $db->prepare('INSERT INTO documento (id_proyecto, etapa, version, ruta_pdf) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isis', $idProyecto, $etapa, $version, $ruta);
    $ok = $stmt->execute();
    $stmt->close();
    if (!$ok) {
        @unlink($dir . '/' . $nombre);
        return array(false, 'No se pudo registrar el documento en la base de datos.');
    }
    return array(true, '');
}

/** Borrador guardado de esta pantalla (lo que el usuario llenó la última vez). */
function datos_pantalla(mysqli $db, array $ctx): array
{
    return proceso_datos_leer(
        $db,
        (int) $ctx['nro_tramite'],
        (string) $ctx['flujo'],
        (string) $ctx['proceso']
    );
}

/** Entrega los datos al motor del workflow por POST (auto-envío) y termina. */
function enviar_a_motor(array $campos): void
{
    // Se conserva el formulario completo como borrador del proceso para que,
    // si se retrocede con "Anterior", la pantalla vuelva a mostrar los datos.
    if (isset($GLOBALS['conexion']) && $GLOBALS['conexion'] instanceof mysqli) {
        proceso_datos_guardar(
            $GLOBALS['conexion'],
            (int) ($campos['nro_tramite'] ?? 0),
            (string) ($campos['flujo'] ?? ''),
            (string) ($campos['proceso'] ?? ''),
            proceso_datos_desde_post($_POST)
        );
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Procesando...</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="../styles.css" rel="stylesheet"></head><body>';
    echo '<div class="container py-5 text-center"><div class="spinner-border text-primary" role="status"></div>';
    echo '<p class="mt-3 mb-4 text-muted">Procesando el trámite...</p>';
    echo '<form id="f" method="POST" action="../motor.php">';
    foreach ($campos as $clave => $valor) {
        echo '<input type="hidden" name="' . esc($clave) . '" value="' . esc($valor) . '">';
    }
    echo '<noscript><button class="btn btn-primary" type="submit">Continuar</button></noscript></form>';
    echo '<script>document.getElementById("f").submit();</script></div></body></html>';
    exit;
}

function url_pantalla(array $ctx, string $archivo): string
{
    return $archivo . '?flujo=' . urlencode($ctx['flujo'])
         . '&proceso=' . urlencode($ctx['proceso'])
         . '&nro_tramite=' . (int) $ctx['nro_tramite'];
}

/* ------------------------------------------------------------ vistas */

function render_stepper(string $pantalla): void
{
    $pasos = array(
        'registro'          => array('Registro', 'bi-pencil-square'),
        'verificacion'      => array('Verificación', 'bi-search'),
        'cumple_requisitos' => array('Cumple requisitos', 'bi-patch-check'),
        'subsanacion'       => array('Subsanación', 'bi-arrow-repeat'),
    );
    $actual = array_search($pantalla, array_keys($pasos), true);
    if ($actual === false) {
        $actual = -1;
    }
    echo '<ol class="stepper">';
    $i = 0;
    foreach ($pasos as $datos) {
        $estado = '';
        if ($i < $actual) {
            $estado = 'is-done';
        } elseif ($i === $actual) {
            $estado = 'is-active';
        }
        $icono = ($i < $actual) ? 'bi-check-lg' : $datos[1];
        echo '<li class="step ' . $estado . '">';
        echo '<span class="step-icon"><i class="bi ' . $icono . '"></i></span>';
        echo '<span class="step-label"><small>P' . ($i + 1) . '</small>' . esc($datos[0]) . '</span>';
        echo '</li>';
        $i++;
    }
    echo '</ol>';
}

/** Cabecera común: header + navbar + hero con el stepper. Deja abierto <main>. */
function pantalla_inicio(array $ctx, string $pantalla, string $titulo, string $subtitulo, string $icono): void
{
    $base = '../';
    $tituloPagina = $titulo;
    include __DIR__ . '/../header.php';
    include __DIR__ . '/../navbar.php';
    ?>
<section class="page-hero">
  <div class="container">
    <div class="hero-top">
      <div class="hero-icon"><i class="bi <?= esc($icono) ?>"></i></div>
      <div class="hero-text">
        <div class="eyebrow">Flujo <?= esc(strtoupper($ctx['flujo'])) ?> · Proceso <?= esc(strtoupper($ctx['proceso'])) ?></div>
        <h1><?= esc($titulo) ?></h1>
        <p><?= esc($subtitulo) ?></p>
      </div>
      <div class="tramite-chip"><span>Trámite</span><strong>N.º <?= (int) $ctx['nro_tramite'] ?></strong></div>
    </div>
    <?php render_stepper($pantalla); ?>
  </div>
</section>
<main class="container page-body">
<?php
}

function pantalla_fin(): void
{
    $base = '../';
    echo '</main>';
    include __DIR__ . '/../footer.php';
}

function render_errores(array $errores): void
{
    if (!$errores) {
        return;
    }
    echo '<div class="alert alert-danger alert-soft d-flex gap-3" role="alert">';
    echo '<i class="bi bi-exclamation-octagon-fill fs-4"></i><div><strong>Revisa lo siguiente:</strong><ul class="mb-0 mt-1">';
    foreach ($errores as $e) {
        echo '<li>' . esc($e) . '</li>';
    }
    echo '</ul></div></div>';
}

function render_postulante(?array $post): void
{
    if (!$post) {
        echo '<p class="text-muted mb-0">No hay datos de postulante asociados a este trámite.</p>';
        return;
    }
    ?>
<dl class="info-list">
  <div><dt>Postulante</dt><dd><?= esc($post['nombre'] . ' ' . $post['apellido']) ?></dd></div>
  <div><dt>Matrícula</dt><dd><?= esc($post['matricula']) ?></dd></div>
  <div><dt>Carrera</dt><dd><?= esc(ucfirst((string) $post['carrera'])) ?></dd></div>
  <div><dt>Correo</dt><dd><?= esc($post['correo']) ?></dd></div>
</dl>
<?php
}

function render_proyecto(array $ctx): void
{
    ?>
<dl class="info-list">
  <div><dt>Título</dt><dd><?= $ctx['titulo'] !== null && $ctx['titulo'] !== '' ? esc($ctx['titulo']) : '<span class="text-muted">Sin título</span>' ?></dd></div>
  <div class="info-grid">
    <div><dt>Modalidad</dt><dd><?= esc(ucfirst(strtolower((string) $ctx['modalidad']))) ?></dd></div>
    <div><dt>Tutor propuesto</dt><dd><?= $ctx['tutor'] ? esc($ctx['tutor']) : '<span class="text-muted">Sin tutor</span>' ?></dd></div>
    <div><dt>Estado académico</dt><dd><span class="badge-soft badge-soft-warn"><?= esc(str_replace('_', ' ', (string) $ctx['estado_academico'])) ?></span></dd></div>
  </div>
</dl>
<?php
}

function render_documentos(array $docs, string $prefijo = '../'): void
{
    if (!$docs) {
        echo '<p class="text-muted mb-0"><i class="bi bi-file-earmark-x"></i> Aún no hay documentos cargados.</p>';
        return;
    }
    $etapas = array(
        'PERFIL'      => 'Perfil del proyecto',
        'SUBSANACION' => 'Subsanación',
        'BORRADOR'    => 'Borrador',
        'CORREGIDO'   => 'Versión corregida',
    );
    echo '<ul class="doc-list">';
    foreach ($docs as $d) {
        $nombre = isset($etapas[$d['etapa']]) ? $etapas[$d['etapa']] : $d['etapa'];
        echo '<li class="doc-item">';
        echo '<i class="bi bi-file-earmark-pdf-fill doc-icon"></i>';
        echo '<div class="doc-meta"><strong>' . esc($nombre) . '</strong> <span class="badge-soft">v' . (int) $d['version'] . '</span><br>';
        echo '<small>' . esc(fecha_corta($d['fecha_subida'])) . '</small></div>';
        echo '<a class="btn btn-sm btn-outline-primary" href="' . esc($prefijo . $d['ruta_pdf']) . '" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Abrir</a>';
        echo '</li>';
    }
    echo '</ul>';
}

function render_timeline(array $hist): void
{
    if (!$hist) {
        echo '<p class="text-muted mb-0">Sin movimientos todavía.</p>';
        return;
    }
    echo '<ul class="timeline">';
    foreach ($hist as $h) {
        $enCurso = empty($h['fecha_fin']);
        echo '<li class="timeline-item' . ($enCurso ? ' is-current' : '') . '">';
        echo '<span class="timeline-dot"></span>';
        echo '<div class="timeline-head"><strong>' . esc(strtoupper((string) $h['proceso'])) . ' · ' . esc(nombre_pantalla($h['pantalla'])) . '</strong>';
        echo '<span class="badge-soft ' . ($enCurso ? 'badge-soft-warn' : 'badge-soft-ok') . '">' . ($enCurso ? 'En curso' : 'Completado') . '</span></div>';
        echo '<div class="timeline-meta">' . esc(nombre_rol($h['rol_id'])) . ' · ' . esc(fecha_corta($h['fecha_ini'])) . '</div>';
        if (!empty($h['observacion'])) {
            echo '<div class="timeline-note">' . nl2br(esc($h['observacion'])) . '</div>';
        }
        echo '</li>';
    }
    echo '</ul>';
}
