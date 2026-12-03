<?php
// P6 - OTORGA AVAL (rol: tutor)
require_once __DIR__ . '/_comun.php';

$ctx = pantalla_contexto($conexion, 'otorga_aval');
$guardado = datos_pantalla($conexion, $ctx);
$nro = (int) $ctx['nro_tramite'];
$idProyecto = (int) $ctx['id_proyecto'];
$postulante = datos_postulante($conexion, $ctx['id_postulante']);
$docs = documentos_proyecto($conexion, $idProyecto);
$hist = historial_tramite($conexion, $nro);
$previa = ultima_observacion($conexion, $nro, $ctx['proceso']);
$destSi = info_proceso($conexion, $ctx['flujo'], 'p7');
$destNo = info_proceso($conexion, $ctx['flujo'], 'p4');
$observacion = isset($guardado['observacion']) ? (string) $guardado['observacion'] : '';
$errores = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $decision = strtolower(trim($_POST['decision'] ?? ''));
    $observacion = limpiar_texto($_POST['observacion'] ?? '', 1500);
    if (!in_array($decision, array('si', 'no'), true)) $errores[] = 'Selecciona una decisión.';
    if (mb_strlen($observacion, 'UTF-8') < 10) $errores[] = 'La observación debe tener al menos 10 caracteres.';
    if (!$errores) {
        enviar_a_motor(array(
            'flujo' => $ctx['flujo'], 'proceso' => $ctx['proceso'], 'nro_tramite' => $nro,
            'id_proyecto' => $idProyecto, 'accion' => $decision,
            'observacion' => ($decision === 'si' ? 'Aval otorgado. ' : 'Aval no otorgado. Se requiere ajuste. ') . $observacion,
        ));
    }
}

pantalla_inicio($ctx, 'otorga_aval', 'Otorga carta aval',
    'El tutor decide si el borrador cuenta con el aval necesario para pasar a la designación del tribunal.',
    'bi-patch-check');
render_errores($errores);
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-soft"><div class="card-head"><i class="bi bi-journal-text"></i> Proyecto</div><div class="card-pad"><?php render_postulante($postulante); ?><hr><?php render_proyecto($ctx); ?></div></div>
    <div class="card-soft"><div class="card-head"><i class="bi bi-files"></i> Borrador y documentos</div><div class="card-pad"><?php render_documentos($docs); ?></div></div>
    <div class="card-soft"><div class="card-head"><i class="bi bi-clock-history"></i> Historial</div><div class="card-pad"><?php render_timeline($hist); ?></div></div>
  </div>
  <div class="col-lg-5">
    <?php if ($previa) { ?><div class="note-box note-info mb-4"><div class="note-title"><i class="bi bi-info-circle"></i> Revisión del tutor</div><?= nl2br(esc($previa['observacion'])) ?></div><?php } ?>
    <form method="POST" action="<?= esc(url_pantalla($ctx, 'otorga_aval.php')) ?>">
      <input type="hidden" name="flujo" value="<?= esc($ctx['flujo']) ?>"><input type="hidden" name="proceso" value="<?= esc($ctx['proceso']) ?>"><input type="hidden" name="nro_tramite" value="<?= $nro ?>">
      <div class="card-soft"><div class="card-head"><i class="bi bi-chat-left-text"></i> Decisión</div><div class="card-pad">
        <label class="form-label" for="observacion">Observación</label><textarea class="form-control" id="observacion" name="observacion" rows="5" required minlength="10" maxlength="1500" placeholder="Justifica el aval o los ajustes solicitados."><?= esc($observacion) ?></textarea>
        <div class="d-grid gap-2 mt-4"><button name="decision" value="si" class="btn btn-success btn-lg"><i class="bi bi-check-circle"></i> Sí, otorgar aval</button><button name="decision" value="no" class="btn btn-danger btn-lg"><i class="bi bi-arrow-repeat"></i> No, requiere ajuste</button></div>
        <?php if ($destSi) { ?><div class="small text-muted mt-3">Con aval: <?= esc(nombre_pantalla($destSi['pantalla'])) ?>.</div><?php } ?>
        <?php if ($destNo) { ?><div class="small text-muted">Sin aval: vuelve a <?= esc(nombre_pantalla($destNo['pantalla'])) ?>.</div><?php } ?>
      </div></div>
    </form>
    <?php render_boton_anterior($conexion, $ctx, 'w-100'); ?>
    <a href="../bandeja.php" class="btn btn-outline-secondary w-100">Volver a la bandeja</a>
  </div>
</div>
<?php pantalla_fin(); ?>
