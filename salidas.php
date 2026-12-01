<?php
// SALIDAS / MIS TRAMITES: estado de cada trámite, historial y documentos.
// Postulante: ve sus trámites. Otros roles: ven los trámites por los que ya pasaron.
require_once __DIR__ . '/procesos/_comun.php';

if (empty($_SESSION['id'])) {
    header('Location: index.php');
    exit;
}
$usuarioId = (int) $_SESSION['id'];
$rol       = (int) (isset($_SESSION['rol']) ? $_SESSION['rol'] : 0);

if ($rol === 1) {
    $sql = 'SELECT p.id_proyecto, p.nro_tramite, p.titulo, p.modalidad, p.tutor, p.estado_academico
            FROM proyecto p
            WHERE p.id_postulante IN (SELECT matricula FROM postulante WHERE usuario_id = ?)
            ORDER BY p.nro_tramite DESC';
} else {
    $sql = 'SELECT p.id_proyecto, p.nro_tramite, p.titulo, p.modalidad, p.tutor, p.estado_academico
            FROM proyecto p
            WHERE p.nro_tramite IN (
                SELECT h.nro_tramite FROM historial h
                INNER JOIN flujo_proceso fp ON fp.flujo = h.flujo AND fp.proceso = h.proceso
                WHERE fp.rol_id = ?)
            ORDER BY p.nro_tramite DESC';
}
$stmt = $conexion->prepare($sql);
$param = ($rol === 1) ? $usuarioId : $rol;
$stmt->bind_param('i', $param);
$stmt->execute();
$res = $stmt->get_result();
$tramites = array();
while ($f = $res->fetch_assoc()) {
    $tramites[] = $f;
}
$stmt->close();

/** Estado legible según el proceso activo del trámite. */
function estado_tramite(array $hist, string $estadoAcademico): array
{
    $activo = null;
    foreach ($hist as $h) {
        if (empty($h['fecha_fin'])) {
            $activo = $h;
        }
    }
    if ($activo === null) {
        $txt = 'Trámite finalizado';
        if ($estadoAcademico !== '') {
            $txt .= ' (' . ucfirst(strtolower(str_replace('_', ' ', $estadoAcademico))) . ')';
        }
        return array($txt, 'badge-soft-ok', 'bi-check-circle-fill', $activo);
    }
    $pantalla = (string) $activo['pantalla'];
    $mapa = array(
        'registro'          => array('Falta enviar el registro', 'badge-soft-warn', 'bi-pencil-square'),
        'verificacion'      => array('En verificación de Kardex', 'badge-soft', 'bi-search'),
        'cumple_requisitos' => array('Kardex está decidiendo si cumple requisitos', 'badge-soft', 'bi-patch-question'),
        'subsanacion'       => array('Observado: debes subsanar y reenviar', 'badge-soft-bad', 'bi-exclamation-triangle-fill'),
        'revision'          => array('En revisión del tutor', 'badge-soft-ok', 'bi-person-check'),
    );
    if (isset($mapa[$pantalla])) {
        $m = $mapa[$pantalla];
        return array($m[0], $m[1], $m[2], $activo);
    }
    return array('En ' . nombre_pantalla($pantalla) . ' (' . nombre_rol($activo['rol_id']) . ')', 'badge-soft', 'bi-hourglass-split', $activo);
}

/** Última decisión de P3: 'si', 'no' o ''. */
function decision_requisitos(array $hist): string
{
    $decision = '';
    foreach ($hist as $h) {
        if ($h['pantalla'] === 'cumple_requisitos' && !empty($h['fecha_fin']) && !empty($h['observacion'])) {
            $decision = (strpos($h['observacion'], 'No cumple') === 0) ? 'no' : 'si';
        }
    }
    return $decision;
}

$tituloPagina = 'Salidas';
include 'header.php';
include 'navbar.php';
?>
<main class="container page-body">
  <div class="mb-4">
    <div class="text-muted small text-uppercase fw-semibold">Salidas</div>
    <h2 class="fw-bold mb-0"><?= $rol === 1 ? 'Mis trámites' : 'Trámites en los que participaste' ?></h2>
    <p class="text-muted mb-0">Consulta el estado de cada trámite, sus observaciones y los documentos presentados.</p>
  </div>

  <?php if (!$tramites) { ?>
    <div class="card-soft"><div class="empty-state">
      <i class="bi bi-send"></i>
      <strong>Aún no hay trámites</strong>
      <div><?= $rol === 1 ? 'Inicia uno desde "Nuevo Proceso".' : 'Aquí aparecerán los trámites que atiendas.' ?></div>
    </div></div>
  <?php } ?>

  <?php foreach ($tramites as $t) {
      $nro   = (int) $t['nro_tramite'];
      $hist  = historial_tramite($conexion, $nro);
      $docs  = documentos_proyecto($conexion, (int) $t['id_proyecto']);
      list($estado, $claseEstado, $iconoEstado, $activo) = estado_tramite($hist, (string) $t['estado_academico']);
      $decision = decision_requisitos($hist);
      $idDet = 'detalle' . $nro;
      $puedeAtender = ($activo !== null && (int) $activo['rol_id'] === $rol);
  ?>
    <div class="card-soft">
      <div class="card-pad">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
          <div>
            <div class="text-muted small fw-semibold">Trámite N.º <?= $nro ?> · <?= esc(ucfirst(strtolower((string) $t['modalidad']))) ?></div>
            <h5 class="fw-bold mb-2"><?= $t['titulo'] ? esc($t['titulo']) : 'Sin título' ?></h5>
            <div class="d-flex flex-wrap gap-2">
              <span class="badge-soft <?= esc($claseEstado) ?>"><i class="bi <?= esc($iconoEstado) ?>"></i> <?= esc($estado) ?></span>
              <?php if ($decision === 'si') { ?>
                <span class="badge-soft badge-soft-ok"><i class="bi bi-patch-check-fill"></i> Requisitos aprobados por Kardex</span>
              <?php } elseif ($decision === 'no') { ?>
                <span class="badge-soft badge-soft-bad"><i class="bi bi-x-circle-fill"></i> Kardex observó los requisitos</span>
              <?php } ?>
            </div>
            <?php if ($t['tutor']) { ?>
              <div class="small text-muted mt-2"><i class="bi bi-person"></i> Tutor propuesto: <?= esc($t['tutor']) ?></div>
            <?php } ?>
          </div>
          <div class="d-flex gap-2">
            <?php if ($puedeAtender) { ?>
              <a class="btn btn-primary"
                 href="despachador.php?flujo=<?= urlencode($activo['flujo'] ?? 'f1') ?>&proceso=<?= urlencode($activo['proceso']) ?>&nro_tramite=<?= $nro ?>">
                 Atender <i class="bi bi-arrow-right"></i></a>
            <?php } ?>
            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $idDet ?>">
              <i class="bi bi-list-ul"></i> Ver detalle
            </button>
          </div>
        </div>
      </div>

      <div class="collapse" id="<?= $idDet ?>">
        <div class="card-pad border-top">
          <div class="row g-4">
            <div class="col-lg-7">
              <h6 class="fw-bold mb-3"><i class="bi bi-clock-history"></i> Historial y observaciones</h6>
              <?php render_timeline($hist); ?>
            </div>
            <div class="col-lg-5">
              <h6 class="fw-bold mb-3"><i class="bi bi-files"></i> Documentos</h6>
              <?php render_documentos($docs, ''); ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php } ?>
</main>
<?php include 'footer.php'; ?>
