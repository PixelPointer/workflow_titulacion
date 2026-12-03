<?php
// P1 - REGISTRO (rol: postulante)
// El postulante completa los datos del proyecto y sube el perfil en PDF.
require_once __DIR__ . '/_comun.php';

$ctx        = pantalla_contexto($conexion, 'registro');
$guardado   = datos_pantalla($conexion, $ctx);
$idProyecto = (int) $ctx['id_proyecto'];
$postulante = datos_postulante($conexion, $ctx['id_postulante']);
$tutores    = lista_tutores($conexion);
$siguiente  = info_proceso($conexion, $ctx['flujo'], $ctx['proceso_siguiente']);
$docs       = documentos_proyecto($conexion, $idProyecto);

$modalidades = array(
    'TESIS'            => array('Tesis', 'bi-journal-richtext'),
    'PROYECTO'         => array('Proyecto', 'bi-diagram-3'),
    'TRABAJO DIRIGIDO' => array('Trabajo dirigido', 'bi-people'),
);

$titulo    = isset($guardado['titulo']) ? (string) $guardado['titulo'] : (string) $ctx['titulo'];
$modalidad = isset($guardado['modalidad']) ? (string) $guardado['modalidad'] : (string) $ctx['modalidad'];
$tutorId   = isset($guardado['tutor_id']) ? (int) $guardado['tutor_id'] : (int) $ctx['tutor_id'];
$errores   = array();

$tienePerfil = false;
foreach ($docs as $d) {
    if ($d['etapa'] === 'PERFIL') {
        $tienePerfil = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $errores[] = 'El archivo es demasiado grande para el servidor. Sube un PDF de hasta 10 MB.';
    } else {
        $titulo    = limpiar_texto(isset($_POST['titulo']) ? $_POST['titulo'] : '', 200);
        $modalidad = strtoupper(trim((string) (isset($_POST['modalidad']) ? $_POST['modalidad'] : '')));
        $tutorId   = (int) (isset($_POST['tutor_id']) ? $_POST['tutor_id'] : 0);

        if (!$postulante) {
            $errores[] = 'Tu usuario no tiene una matrícula de postulante registrada.';
        }
        if (mb_strlen($titulo, 'UTF-8') < 10) {
            $errores[] = 'El título del proyecto debe tener al menos 10 caracteres.';
        }
        if (!isset($modalidades[$modalidad])) {
            $errores[] = 'Selecciona la modalidad de titulación.';
        }
        $tutorNombre = '';
        foreach ($tutores as $t) {
            if ((int) $t['id'] === $tutorId) {
                $tutorNombre = $t['nombre'] . ' ' . $t['apellido'];
            }
        }
        if ($tutorNombre === '') {
            $errores[] = 'Selecciona un tutor de la lista.';
        }

        $hayArchivo = isset($_FILES['pdf']) && $_FILES['pdf']['error'] !== UPLOAD_ERR_NO_FILE;
        if (!$hayArchivo && !$tienePerfil) {
            $errores[] = 'Adjunta el perfil del proyecto en formato PDF.';
        }

        if (!$errores && $hayArchivo) {
            list($ok, $mensaje) = guardar_pdf($conexion, $idProyecto, 'PERFIL', $_FILES['pdf']);
            if (!$ok) {
                $errores[] = $mensaje;
            }
        }

        if (!$errores) {
            enviar_a_motor(array(
                'flujo'         => $ctx['flujo'],
                'proceso'       => $ctx['proceso'],
                'nro_tramite'   => $ctx['nro_tramite'],
                'id_proyecto'   => $idProyecto,
                'accion'        => 'siguiente',
                'id_postulante' => $postulante['matricula'],
                'titulo'        => $titulo,
                'modalidad'     => $modalidad,
                'tutor_id'      => $tutorId,
                'tutor'         => $tutorNombre,
                'observacion'   => 'Registro del proyecto enviado. Modalidad: ' . $modalidades[$modalidad][0]
                                   . '. Tutor propuesto: ' . $tutorNombre . '.',
            ));
        }
    }
}

pantalla_inicio(
    $ctx, 'registro', 'Registro del proyecto',
    'Completa los datos de tu proyecto y adjunta el perfil en PDF. Kardex lo verificará a continuación.',
    'bi-pencil-square'
);
render_errores($errores);
?>
<form method="POST" enctype="multipart/form-data" data-once
      action="<?= esc(url_pantalla($ctx, 'registro.php')) ?>">
  <input type="hidden" name="flujo" value="<?= esc($ctx['flujo']) ?>">
  <input type="hidden" name="proceso" value="<?= esc($ctx['proceso']) ?>">
  <input type="hidden" name="nro_tramite" value="<?= (int) $ctx['nro_tramite'] ?>">

  <div class="row g-4">
    <div class="col-lg-8">

      <div class="card-soft">
        <div class="card-head"><span class="num">1</span> Datos del proyecto</div>
        <div class="card-pad">
          <div class="mb-4">
            <label class="form-label" for="titulo">Título del proyecto</label>
            <input type="text" class="form-control" id="titulo" name="titulo" maxlength="200" minlength="10"
                   required data-counter="cuenta-titulo" placeholder="Ej.: Sistema web para la gestión de ..."
                   value="<?= esc($titulo) ?>">
            <div class="form-text"><span id="cuenta-titulo">0</span>/200 caracteres · mínimo 10</div>
          </div>

          <div class="mb-4">
            <label class="form-label d-block">Modalidad de titulación</label>
            <div class="choice-grid">
              <?php foreach ($modalidades as $valor => $datos) { $id = 'mod_' . md5($valor); ?>
                <div>
                  <input type="radio" class="btn-check" name="modalidad" id="<?= $id ?>" value="<?= esc($valor) ?>"
                         required <?= $modalidad === $valor ? 'checked' : '' ?>>
                  <label class="choice-card" for="<?= $id ?>">
                    <i class="bi <?= esc($datos[1]) ?>"></i><?= esc($datos[0]) ?>
                  </label>
                </div>
              <?php } ?>
            </div>
          </div>

          <div>
            <label class="form-label" for="tutor_id">Tutor propuesto</label>
            <select class="form-select" id="tutor_id" name="tutor_id" required>
              <option value="" disabled <?= $tutorId === 0 ? 'selected' : '' ?>>Selecciona un tutor</option>
              <?php foreach ($tutores as $t) { ?>
                <option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === $tutorId ? 'selected' : '' ?>>
                  <?= esc($t['nombre'] . ' ' . $t['apellido']) ?>
                </option>
              <?php } ?>
            </select>
          </div>
        </div>
      </div>

      <div class="card-soft">
        <div class="card-head"><span class="num">2</span> Perfil del proyecto (PDF)</div>
        <div class="card-pad">
          <label class="dropzone" data-dropzone>
            <span class="dz-icon"><i class="bi bi-file-earmark-arrow-up"></i></span>
            <span>
              <strong data-file-name><?= $tienePerfil ? 'Sube una nueva versión del perfil (opcional)' : 'Haz clic o arrastra tu PDF aquí' ?></strong>
              <small>Solo archivos PDF · máximo 10 MB</small>
            </span>
            <input type="file" name="pdf" accept="application/pdf,.pdf" <?= $tienePerfil ? '' : 'required' ?>>
          </label>
          <?php if ($tienePerfil) { ?>
            <div class="mt-3"><?php render_documentos($docs); ?></div>
          <?php } ?>
        </div>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="../bandeja.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver a la bandeja</a>
        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-send-check"></i> Enviar registro</button>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-soft">
        <div class="card-head"><i class="bi bi-person-badge"></i> Tus datos</div>
        <div class="card-pad"><?php render_postulante($postulante); ?></div>
      </div>

      <div class="card-soft">
        <div class="card-head"><i class="bi bi-signpost-split"></i> ¿Qué sigue?</div>
        <div class="card-pad">
          <p class="mb-2">Al enviar, tu trámite pasa a
            <strong><?= $siguiente ? esc(nombre_pantalla($siguiente['pantalla'])) : 'el siguiente proceso' ?></strong>
            <?= $siguiente ? '(' . esc(nombre_rol($siguiente['rol_id'])) . ')' : '' ?>.</p>
          <p class="text-muted small mb-0">Si Kardex encuentra observaciones, recibirás el trámite en <strong>Subsanación</strong> para corregirlas.</p>
        </div>
      </div>
    </div>
  </div>
</form>
<?php render_boton_anterior($conexion, $ctx); ?>
<?php pantalla_fin(); ?>
