<?php
// P2 - VERIFICACION (rol: kardex)
// Kardex revisa los datos y el perfil presentado con una lista de verificación.
require_once __DIR__ . '/_comun.php';

$ctx        = pantalla_contexto($conexion, 'verificacion');
$guardado   = datos_pantalla($conexion, $ctx);
$nro        = (int) $ctx['nro_tramite'];
$postulante = datos_postulante($conexion, $ctx['id_postulante']);
$docs       = documentos_proyecto($conexion, (int) $ctx['id_proyecto']);
$hist       = historial_tramite($conexion, $nro);
$previa     = ultima_observacion($conexion, $nro, $ctx['proceso']);
$siguiente  = info_proceso($conexion, $ctx['flujo'], $ctx['proceso_siguiente']);

// Edita esta lista según el reglamento de la institución.
$requisitos = array(
    'identidad' => 'Identidad y matrícula del postulante verificadas en el kardex',
    'materias'  => 'Plan de estudios concluido y materias aprobadas',
    'deudas'    => 'Sin deudas ni obligaciones pendientes con la institución',
    'perfil'    => 'Perfil del proyecto presentado en PDF y legible',
);

$respuestas    = isset($guardado['req']) && is_array($guardado['req']) ? $guardado['req'] : array();
$observaciones = isset($guardado['observaciones']) ? (string) $guardado['observaciones'] : '';
$errores       = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enviado = (isset($_POST['req']) && is_array($_POST['req'])) ? $_POST['req'] : array();
    $observaciones = limpiar_texto(isset($_POST['observaciones']) ? $_POST['observaciones'] : '', 1200);

    $conformes = array();
    $noConformes = array();
    foreach ($requisitos as $clave => $texto) {
        $valor = isset($enviado[$clave]) ? $enviado[$clave] : '';
        if ($valor === 'si') {
            $respuestas[$clave] = 'si';
            $conformes[] = $texto;
        } elseif ($valor === 'no') {
            $respuestas[$clave] = 'no';
            $noConformes[] = $texto;
        } else {
            $errores[] = 'Marca una opción en: ' . $texto . '.';
        }
    }

    if (!$errores) {
        $resumen = 'Verificación de Kardex: ' . count($conformes) . ' de ' . count($requisitos) . ' puntos conformes.';
        if ($conformes) {
            $resumen .= "\nConforme: " . implode('; ', $conformes) . '.';
        }
        if ($noConformes) {
            $resumen .= "\nNo conforme: " . implode('; ', $noConformes) . '.';
        }
        if ($observaciones !== '') {
            $resumen .= "\nObservaciones: " . $observaciones;
        }
        enviar_a_motor(array(
            'flujo'       => $ctx['flujo'],
            'proceso'     => $ctx['proceso'],
            'nro_tramite' => $nro,
            'id_proyecto' => (int) $ctx['id_proyecto'],
            'accion'      => 'siguiente',
            'observacion' => $resumen,
        ));
    }
}

pantalla_inicio(
    $ctx, 'verificacion', 'Verificación de requisitos',
    'Revisa los datos del postulante y el perfil presentado, y registra el resultado de cada punto.',
    'bi-search'
);
render_errores($errores);
?>
<div class="row g-4">
  <div class="col-lg-7">

    <?php if ($previa && $previa['pantalla'] === 'subsanacion') { ?>
      <div class="note-box note-info mb-4">
        <div class="note-title"><i class="bi bi-arrow-repeat"></i> Subsanación presentada por el postulante</div>
        <div class="note-meta"><?= esc(fecha_corta($previa['fecha_fin'])) ?></div>
        <?= esc($previa['observacion']) ?>
      </div>
    <?php } ?>

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-person-badge"></i> Postulante</div>
      <div class="card-pad"><?php render_postulante($postulante); ?></div>
    </div>

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-journal-text"></i> Proyecto</div>
      <div class="card-pad"><?php render_proyecto($ctx); ?></div>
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
    <form method="POST" data-once action="<?= esc(url_pantalla($ctx, 'verificacion.php')) ?>">
      <input type="hidden" name="flujo" value="<?= esc($ctx['flujo']) ?>">
      <input type="hidden" name="proceso" value="<?= esc($ctx['proceso']) ?>">
      <input type="hidden" name="nro_tramite" value="<?= $nro ?>">

      <div class="card-soft">
        <div class="card-head"><i class="bi bi-ui-checks"></i> Lista de verificación</div>
        <div class="card-pad">
          <?php foreach ($requisitos as $clave => $texto) {
              $valor = isset($respuestas[$clave]) ? $respuestas[$clave] : ''; ?>
            <div class="check-row">
              <div class="check-label"><?= esc($texto) ?></div>
              <div class="btn-group btn-group-sm" role="group">
                <input type="radio" class="btn-check" name="req[<?= esc($clave) ?>]" id="req_<?= esc($clave) ?>_si" value="si" required <?= $valor === 'si' ? 'checked' : '' ?>>
                <label class="btn btn-outline-success" for="req_<?= esc($clave) ?>_si"><i class="bi bi-check-lg"></i> Conforme</label>
                <input type="radio" class="btn-check" name="req[<?= esc($clave) ?>]" id="req_<?= esc($clave) ?>_no" value="no" <?= $valor === 'no' ? 'checked' : '' ?>>
                <label class="btn btn-outline-danger" for="req_<?= esc($clave) ?>_no"><i class="bi bi-x-lg"></i> No</label>
              </div>
            </div>
          <?php } ?>

          <div class="mt-3">
            <label class="form-label" for="observaciones">Observaciones (opcional)</label>
            <textarea class="form-control" id="observaciones" name="observaciones" rows="4" maxlength="1200"
                      placeholder="Detalles que ayuden a decidir en el siguiente paso"><?= esc($observaciones) ?></textarea>
          </div>
        </div>
      </div>

      <div class="card-soft">
        <div class="card-pad">
          <p class="small text-muted mb-3"><i class="bi bi-signpost-split"></i>
            Al registrar la verificación, el trámite pasa a
            <strong><?= $siguiente ? esc(nombre_pantalla($siguiente['pantalla'])) : 'el siguiente proceso' ?></strong>
            <?= $siguiente ? '(' . esc(nombre_rol($siguiente['rol_id'])) . ')' : '' ?>, donde se decide si cumple los requisitos.</p>
          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-clipboard-check"></i> Registrar verificación</button>
            <a href="../bandeja.php" class="btn btn-outline-secondary">Volver a la bandeja</a>
          </div>
        </div>
      </div>
    </form>
    <?php render_boton_anterior($conexion, $ctx, 'w-100'); ?>
  </div>
</div>
<?php pantalla_fin(); ?>
