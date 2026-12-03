<?php
// P8 - EVALUACION TECNICA DE BORRADOR (rol: tribunal)
require_once __DIR__ . '/_comun.php';

$ctx = pantalla_contexto($conexion, 'evaluacion');
$guardado = datos_pantalla($conexion, $ctx);
$nro = (int)$ctx['nro_tramite']; $idProyecto = (int)$ctx['id_proyecto']; $usuarioId = (int)$ctx['usuario_id'];
$postulante = datos_postulante($conexion, $ctx['id_postulante']); $docs = documentos_proyecto($conexion,$idProyecto); $hist=historial_tramite($conexion,$nro); $errores=array();
$miembro = null;
$stmt=$conexion->prepare("SELECT t.cargo, t.dictamen, t.observacion, u.nombre, u.apellido FROM tribunal t INNER JOIN usuario u ON u.id=t.docente_id WHERE t.id_proyecto=? AND t.docente_id=? LIMIT 1");
$stmt->bind_param('ii',$idProyecto,$usuarioId);$stmt->execute();$miembro=$stmt->get_result()->fetch_assoc();$stmt->close();
if (!$miembro) $errores[]='No estás registrado como integrante del tribunal de este proyecto.';
$observacion = isset($guardado['observacion']) ? (string)$guardado['observacion'] : (string)($miembro['observacion'] ?? '');

if ($_SERVER['REQUEST_METHOD']==='POST' && !$errores) {
    $observacion=limpiar_texto($_POST['observacion'] ?? '',1500);
    if (mb_strlen($observacion,'UTF-8')<10) $errores[]='La evaluación debe tener al menos 10 caracteres.';
    if (!$errores) {
        $stmt=$conexion->prepare("UPDATE tribunal SET dictamen='PENDIENTE', observacion=? WHERE id_proyecto=? AND docente_id=?");
        $stmt->bind_param('sii',$observacion,$idProyecto,$usuarioId);$stmt->execute();$stmt->close();
        enviar_a_motor(array('flujo'=>$ctx['flujo'],'proceso'=>$ctx['proceso'],'nro_tramite'=>$nro,'id_proyecto'=>$idProyecto,'accion'=>'siguiente','observacion'=>'Evaluación técnica registrada por '.$miembro['cargo'].': '.$observacion));
    }
}

pantalla_inicio($ctx,'evaluacion','Evaluación técnica de borrador','El integrante del tribunal registra su evaluación técnica del borrador antes de la decisión de aprobación.','bi-search');
render_errores($errores);
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-soft"><div class="card-head"><i class="bi bi-person-badge"></i> Postulante y proyecto</div><div class="card-pad"><?php render_postulante($postulante); ?><hr><?php render_proyecto($ctx); ?></div></div>
    <div class="card-soft"><div class="card-head"><i class="bi bi-files"></i> Borrador</div><div class="card-pad"><?php render_documentos($docs); ?></div></div>
    <div class="card-soft"><div class="card-head"><i class="bi bi-clock-history"></i> Historial</div><div class="card-pad"><?php render_timeline($hist); ?></div></div>
  </div>
  <div class="col-lg-5">
    <?php if ($miembro) { ?><div class="note-box note-info mb-4"><div class="note-title"><i class="bi bi-person-check"></i> Tu designación</div><?= esc($miembro['cargo']) ?> · <?= esc($miembro['nombre'].' '.$miembro['apellido']) ?></div><?php } ?>
    <form method="POST" action="<?= esc(url_pantalla($ctx,'evaluacion.php')) ?>">
      <input type="hidden" name="flujo" value="<?= esc($ctx['flujo']) ?>"><input type="hidden" name="proceso" value="<?= esc($ctx['proceso']) ?>"><input type="hidden" name="nro_tramite" value="<?= $nro ?>">
      <div class="card-soft"><div class="card-head"><i class="bi bi-clipboard2-pulse"></i> Evaluación</div><div class="card-pad">
        <label class="form-label" for="observacion">Informe técnico</label><textarea class="form-control" id="observacion" name="observacion" rows="8" required minlength="10" maxlength="1500" placeholder="Escribe los aspectos técnicos evaluados, fortalezas y observaciones."><?= esc($observacion) ?></textarea>
      </div></div>
      <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> Registrar evaluación</button>
      <a href="../bandeja.php" class="btn btn-outline-secondary w-100 mt-2">Volver a la bandeja</a>
    </form>
    <?php render_boton_anterior($conexion, $ctx, 'w-100'); ?>
  </div>
</div>
<?php pantalla_fin(); ?>
