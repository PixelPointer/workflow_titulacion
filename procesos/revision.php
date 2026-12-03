<?php
// P5 - REVISION Y AVAL DEL BORRADOR (rol: tutor)
require_once __DIR__ . '/_comun.php';

$ctx = pantalla_contexto($conexion, 'revision');
$guardado = datos_pantalla($conexion, $ctx);
$nro = (int) $ctx['nro_tramite'];
$idProyecto = (int) $ctx['id_proyecto'];
$postulante = datos_postulante($conexion, $ctx['id_postulante']);
$docs = documentos_proyecto($conexion, $idProyecto);
$hist = historial_tramite($conexion, $nro);
$previa = ultima_observacion($conexion, $nro, $ctx['proceso']);
$siguiente = info_proceso($conexion, $ctx['flujo'], $ctx['proceso_siguiente']);

$observacion = isset($guardado['observacion']) ? (string) $guardado['observacion'] : '';
$errores = array();
$tieneBorrador = false;
foreach ($docs as $d) {
    if ($d['etapa'] === 'BORRADOR') $tieneBorrador = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $observacion = limpiar_texto($_POST['observacion'] ?? '', 1500);
    $hayArchivo = isset($_FILES['pdf']) && $_FILES['pdf']['error'] !== UPLOAD_ERR_NO_FILE;

    if (mb_strlen($observacion, 'UTF-8') < 10) {
        $errores[] = 'Registra una revisión de al menos 10 caracteres.';
    }
    if (!$hayArchivo && !$tieneBorrador) {
        $errores[] = 'Adjunta el borrador en PDF.';
    }
    if (!$errores && $hayArchivo) {
        [$ok, $mensaje] = guardar_pdf($conexion, $idProyecto, 'BORRADOR', $_FILES['pdf']);
        if (!$ok) $errores[] = $mensaje;
    }
    if (!$errores) {
        enviar_a_motor(array(
            'flujo' => $ctx['flujo'], 'proceso' => $ctx['proceso'],
            'nro_tramite' => $nro, 'id_proyecto' => $idProyecto,
            'accion' => 'siguiente',
            'observacion' => 'Revisión del tutor: ' . $observacion,
        ));
    }
}

pantalla_inicio($ctx, 'revision', 'Revisión y aval del borrador',
    'El tutor revisa el borrador presentado y registra las observaciones antes de decidir si otorga el aval.',
    'bi-file-earmark-check');
render_errores($errores);
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-soft"><div class="card-head"><i class="bi bi-person-badge"></i> Postulante y proyecto</div><div class="card-pad"><?php render_postulante($postulante); ?><hr><?php render_proyecto($ctx); ?></div></div>
    <div class="card-soft"><div class="card-head"><i class="bi bi-files"></i> Documentos</div><div class="card-pad"><?php render_documentos($docs); ?></div></div>
    <div class="card-soft"><div class="card-head"><i class="bi bi-clock-history"></i> Historial</div><div class="card-pad"><?php render_timeline($hist); ?></div></div>
  </div>
  <div class="col-lg-5">
    <?php if ($previa) { ?><div class="note-box note-info mb-4"><div class="note-title"><i class="bi bi-info-circle"></i> Observación anterior</div><?= nl2br(esc($previa['observacion'])) ?></div><?php } ?>
    <form method="POST" enctype="multipart/form-data" data-once action="<?= esc(url_pantalla($ctx, 'revision.php')) ?>">
      <input type="hidden" name="flujo" value="<?= esc($ctx['flujo']) ?>"><input type="hidden" name="proceso" value="<?= esc($ctx['proceso']) ?>"><input type="hidden" name="nro_tramite" value="<?= $nro ?>">
      <div class="card-soft"><div class="card-head"><i class="bi bi-clipboard2-check"></i> Revisión</div><div class="card-pad">
        <label class="form-label" for="observacion">Observaciones del tutor</label>
        <textarea class="form-control" id="observacion" name="observacion" rows="6" required minlength="10" maxlength="1500" placeholder="Indica si el borrador está listo para aval o qué aspectos deben considerarse."><?= esc($observacion) ?></textarea>
      </div></div>
      <div class="card-soft"><div class="card-head"><i class="bi bi-file-earmark-arrow-up"></i> Borrador</div><div class="card-pad">
        <label class="dropzone" data-dropzone><span class="dz-icon"><i class="bi bi-file-earmark-pdf"></i></span><span><strong data-file-name><?= $tieneBorrador ? 'Puedes subir una nueva versión del borrador' : 'Haz clic o arrastra el borrador aquí' ?></strong><small>PDF · máximo 10 MB · se guarda como nueva versión</small></span><input type="file" name="pdf" accept="application/pdf,.pdf"></label>
      </div></div>
      <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-send-check"></i> Registrar revisión</button>
      <a href="../bandeja.php" class="btn btn-outline-secondary w-100 mt-2">Volver a la bandeja</a>
    </form>
    <?php render_boton_anterior($conexion, $ctx, 'w-100'); ?>
  </div>
</div>
<?php pantalla_fin(); ?>
