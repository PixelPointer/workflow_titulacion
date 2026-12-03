<?php
// P3 - CUMPLE REQUISITOS (rol: kardex, proceso condicional)
// Decisión: SI cumple -> continúa el flujo / NO cumple -> vuelve al postulante (subsanación).
require_once __DIR__ . '/_comun.php';

$ctx        = pantalla_contexto($conexion, 'cumple_requisitos');
$guardado   = datos_pantalla($conexion, $ctx);
$nro        = (int) $ctx['nro_tramite'];
$postulante = datos_postulante($conexion, $ctx['id_postulante']);
$docs       = documentos_proyecto($conexion, (int) $ctx['id_proyecto']);
$hist       = historial_tramite($conexion, $nro);
$previa     = ultima_observacion($conexion, $nro, $ctx['proceso']);

// Destinos configurados en la tabla condicional (si / no)
$destinos = destinos_condicional($conexion, $ctx['flujo'], $ctx['proceso']);
$destSi   = info_proceso($conexion, $ctx['flujo'], $destinos['si']);
$destNo   = info_proceso($conexion, $ctx['flujo'], $destinos['no']);

$observacion = isset($guardado['observacion']) ? (string) $guardado['observacion'] : '';
$errores     = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $decision    = strtolower(trim((string) (isset($_POST['decision']) ? $_POST['decision'] : '')));
    $observacion = limpiar_texto(isset($_POST['observacion']) ? $_POST['observacion'] : '', 1500);

    if ($decision !== 'si' && $decision !== 'no') {
        $errores[] = 'Elige una decisión: cumple o no cumple los requisitos.';
    } elseif ($decision === 'no' && mb_strlen($observacion, 'UTF-8') < 10) {
        $errores[] = 'Si no cumple, explica al postulante qué debe corregir (mínimo 10 caracteres).';
    }

    if (!$errores) {
        if ($decision === 'si') {
            $texto = 'Cumple los requisitos.';
            if ($observacion !== '') {
                $texto .= "\nObservaciones: " . $observacion;
            }
        } else {
            $texto = "No cumple los requisitos.\nDebe corregir: " . $observacion;
        }
        enviar_a_motor(array(
            'flujo'       => $ctx['flujo'],
            'proceso'     => $ctx['proceso'],
            'nro_tramite' => $nro,
            'id_proyecto' => (int) $ctx['id_proyecto'],
            'accion'      => $decision,
            'observacion' => $texto,
        ));
    }
}

pantalla_inicio(
    $ctx, 'cumple_requisitos', 'Cumple requisitos',
    'Con el resultado de la verificación, decide si el postulante cumple los requisitos para continuar.',
    'bi-patch-check'
);
render_errores($errores);
?>
<div class="row g-4">
  <div class="col-lg-7">

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-clipboard-data"></i> Resultado de la verificación</div>
      <div class="card-pad">
        <?php if ($previa) { ?>
          <div class="note-box note-info">
            <div class="note-meta"><?= esc(nombre_pantalla($previa['pantalla'])) ?> · <?= esc(nombre_rol($previa['rol_id'])) ?> · <?= esc(fecha_corta($previa['fecha_fin'])) ?></div>
            <?= esc($previa['observacion']) ?>
          </div>
        <?php } else { ?>
          <p class="text-muted mb-0">No hay un resultado de verificación registrado para este trámite.</p>
        <?php } ?>
      </div>
    </div>

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-person-badge"></i> Postulante y proyecto</div>
      <div class="card-pad">
        <?php render_postulante($postulante); ?>
        <hr>
        <?php render_proyecto($ctx); ?>
      </div>
    </div>

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-files"></i> Documentos presentados</div>
      <div class="card-pad"><?php render_documentos($docs); ?></div>
    </div>

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-clock-history"></i> Historial del trámite</div>
      <div class="card-pad"><?php render_timeline($hist); ?></div>
    </div>
  </div>

  <div class="col-lg-5">
    <form method="POST" data-once action="<?= esc(url_pantalla($ctx, 'cumple_requisitos.php')) ?>">
      <input type="hidden" name="flujo" value="<?= esc($ctx['flujo']) ?>">
      <input type="hidden" name="proceso" value="<?= esc($ctx['proceso']) ?>">
      <input type="hidden" name="nro_tramite" value="<?= $nro ?>">

      <div class="card-soft">
        <div class="card-head"><i class="bi bi-signpost-2"></i> Tu decisión</div>
        <div class="card-pad">
          <label class="form-label" for="observacion">Observaciones</label>
          <textarea class="form-control" id="observacion" name="observacion" rows="5" maxlength="1500"
                    placeholder="Si no cumple, indica con claridad qué debe corregir el postulante. Él verá este texto en Subsanación."><?= esc($observacion) ?></textarea>
          <div class="invalid-feedback">Si no cumple, explica qué debe corregir (mínimo 10 caracteres).</div>
          <div class="form-text mb-4">Obligatoria si el postulante no cumple.</div>

          <div class="d-grid gap-3">
            <button type="submit" name="decision" value="si" class="btn btn-success btn-lg">
              <i class="bi bi-check-circle"></i> Sí cumple los requisitos
            </button>
            <?php if ($destSi) { ?>
              <div class="small text-muted text-center">Continúa en <strong><?= esc(nombre_pantalla($destSi['pantalla'])) ?></strong> (<?= esc(nombre_rol($destSi['rol_id'])) ?>)</div>
            <?php } ?>

            <button type="submit" name="decision" value="no" class="btn btn-danger btn-lg" data-require="observacion">
              <i class="bi bi-x-circle"></i> No cumple, devolver al postulante
            </button>
            <?php if ($destNo) { ?>
              <div class="small text-muted text-center">Pasa a <strong><?= esc(nombre_pantalla($destNo['pantalla'])) ?></strong> (<?= esc(nombre_rol($destNo['rol_id'])) ?>)</div>
            <?php } ?>
          </div>
        </div>
      </div>
      <a href="../bandeja.php" class="btn btn-outline-secondary w-100">Volver a la bandeja</a>
    </form>
    <?php render_boton_anterior($conexion, $ctx, 'w-100'); ?>
  </div>
</div>
<?php pantalla_fin(); ?>
