<?php
// P4 - SUBSANACION (rol: postulante)
// El postulante ve las observaciones, corrige y sube una nueva versión del documento.
require_once __DIR__ . '/_comun.php';

$ctx        = pantalla_contexto($conexion, 'subsanacion');
$guardado   = datos_pantalla($conexion, $ctx);
$nro        = (int) $ctx['nro_tramite'];
$idProyecto = (int) $ctx['id_proyecto'];
$postulante = datos_postulante($conexion, $ctx['id_postulante']);
$docs       = documentos_proyecto($conexion, $idProyecto);
$hist       = historial_tramite($conexion, $nro);
$previa     = ultima_observacion($conexion, $nro, $ctx['proceso']);
$siguiente  = info_proceso($conexion, $ctx['flujo'], $ctx['proceso_siguiente']);

$respuesta = isset($guardado['respuesta']) ? (string) $guardado['respuesta'] : '';
$errores   = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $errores[] = 'El archivo es demasiado grande para el servidor. Sube un PDF de hasta 10 MB.';
    } else {
        $respuesta = limpiar_texto(isset($_POST['respuesta']) ? $_POST['respuesta'] : '', 1500);

        if (mb_strlen($respuesta, 'UTF-8') < 10) {
            $errores[] = 'Describe las correcciones realizadas (mínimo 10 caracteres).';
        }
        $hayArchivo = isset($_FILES['pdf']) && $_FILES['pdf']['error'] !== UPLOAD_ERR_NO_FILE;
        if (!$hayArchivo) {
            $errores[] = 'Adjunta el documento corregido en formato PDF.';
        }

        if (!$errores) {
            list($ok, $mensaje) = guardar_pdf($conexion, $idProyecto, 'SUBSANACION', $_FILES['pdf']);
            if (!$ok) {
                $errores[] = $mensaje;
            }
        }

        if (!$errores) {
            enviar_a_motor(array(
                'flujo'       => $ctx['flujo'],
                'proceso'     => $ctx['proceso'],
                'nro_tramite' => $nro,
                'id_proyecto' => $idProyecto,
                'accion'      => 'siguiente',
                'observacion' => "Subsanación presentada. Correcciones realizadas: " . $respuesta,
            ));
        }
    }
}

pantalla_inicio(
    $ctx, 'subsanacion', 'Subsanación de observaciones',
    'Kardex encontró puntos por corregir. Revisa las observaciones, sube el documento corregido y reenvía.',
    'bi-arrow-repeat'
);
render_errores($errores);
?>
<div class="row g-4">
  <div class="col-lg-7">

    <div class="note-box note-bad mb-4">
      <div class="note-title"><i class="bi bi-exclamation-triangle-fill"></i> Observaciones a subsanar</div>
      <?php if ($previa) { ?>
        <div class="note-meta"><?= esc(nombre_pantalla($previa['pantalla'])) ?> · <?= esc(nombre_rol($previa['rol_id'])) ?> · <?= esc(fecha_corta($previa['fecha_fin'])) ?></div>
        <?= esc($previa['observacion']) ?>
      <?php } else { ?>
        No se registró una observación escrita. Consulta con Kardex si tienes dudas.
      <?php } ?>
    </div>

    <form method="POST" enctype="multipart/form-data" data-once action="<?= esc(url_pantalla($ctx, 'subsanacion.php')) ?>">
      <input type="hidden" name="flujo" value="<?= esc($ctx['flujo']) ?>">
      <input type="hidden" name="proceso" value="<?= esc($ctx['proceso']) ?>">
      <input type="hidden" name="nro_tramite" value="<?= $nro ?>">

      <div class="card-soft">
        <div class="card-head"><span class="num">1</span> Correcciones realizadas</div>
        <div class="card-pad">
          <label class="form-label" for="respuesta">Describe qué corregiste</label>
          <textarea class="form-control" id="respuesta" name="respuesta" rows="5" maxlength="1500" required minlength="10"
                    placeholder="Ej.: Actualicé el marco teórico y corregí el título según lo indicado."><?= esc($respuesta) ?></textarea>
        </div>
      </div>

      <div class="card-soft">
        <div class="card-head"><span class="num">2</span> Documento corregido (PDF)</div>
        <div class="card-pad">
          <label class="dropzone" data-dropzone>
            <span class="dz-icon"><i class="bi bi-file-earmark-arrow-up"></i></span>
            <span>
              <strong data-file-name>Haz clic o arrastra tu PDF corregido aquí</strong>
              <small>Solo archivos PDF · máximo 10 MB · se guarda como nueva versión</small>
            </span>
            <input type="file" name="pdf" accept="application/pdf,.pdf" required>
          </label>
        </div>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="../bandeja.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver a la bandeja</a>
        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-send-check"></i> Enviar subsanación</button>
      </div>
    </form>
  </div>

  <div class="col-lg-5">
    <div class="card-soft">
      <div class="card-head"><i class="bi bi-journal-text"></i> Tu proyecto</div>
      <div class="card-pad">
        <?php render_postulante($postulante); ?>
        <hr>
        <?php render_proyecto($ctx); ?>
      </div>
    </div>

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-files"></i> Documentos enviados</div>
      <div class="card-pad"><?php render_documentos($docs); ?></div>
    </div>

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-signpost-split"></i> ¿Qué sigue?</div>
      <div class="card-pad">
        <p class="mb-0">Al enviar, tu trámite vuelve a
          <strong><?= $siguiente ? esc(nombre_pantalla($siguiente['pantalla'])) : 'el siguiente proceso' ?></strong>
          <?= $siguiente ? '(' . esc(nombre_rol($siguiente['rol_id'])) . ')' : '' ?> para una nueva revisión.</p>
      </div>
    </div>

    <div class="card-soft">
      <div class="card-head"><i class="bi bi-clock-history"></i> Historial del trámite</div>
      <div class="card-pad"><?php render_timeline($hist); ?></div>
    </div>
    <?php render_boton_anterior($conexion, $ctx, 'w-100'); ?>
  </div>
</div>
<?php pantalla_fin(); ?>
