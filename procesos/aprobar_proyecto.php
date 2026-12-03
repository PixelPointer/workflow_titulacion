<?php
// P9 - APROBAR PROYECTO (rol: tribunal)
require_once __DIR__ . '/_comun.php';

$ctx=pantalla_contexto($conexion,'aprobar_proyecto');
$guardado=datos_pantalla($conexion,$ctx);
$nro=(int)$ctx['nro_tramite'];$idProyecto=(int)$ctx['id_proyecto'];$postulante=datos_postulante($conexion,$ctx['id_postulante']);$docs=documentos_proyecto($conexion,$idProyecto);$hist=historial_tramite($conexion,$nro);$previa=ultima_observacion($conexion,$nro,$ctx['proceso']);$errores=array();
$evaluaciones=array();
$stmt=$conexion->prepare("SELECT t.cargo,t.dictamen,t.observacion,u.nombre,u.apellido FROM tribunal t INNER JOIN usuario u ON u.id=t.docente_id WHERE t.id_proyecto=? ORDER BY FIELD(t.cargo,'PRESIDENTE','SECRETARIO','VOCAL')");$stmt->bind_param('i',$idProyecto);$stmt->execute();$r=$stmt->get_result();while($f=$r->fetch_assoc())$evaluaciones[]=$f;$stmt->close();
$observacion=isset($guardado['observacion'])?(string)$guardado['observacion']:'';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $decision=strtolower(trim($_POST['decision']??''));$observacion=limpiar_texto($_POST['observacion']??'',1500);
    if(!in_array($decision,array('si','no'),true))$errores[]='Selecciona una decisión.';
    if(mb_strlen($observacion,'UTF-8')<10)$errores[]='La observación debe tener al menos 10 caracteres.';
    if(count($evaluaciones)<1)$errores[]='No existe una designación de tribunal para este proyecto.';
    if(!$errores){
        $dictamen = $decision === 'si' ? 'APROBADO' : 'OBSERVADO';
        $stmt = $conexion->prepare('UPDATE tribunal SET dictamen=? WHERE id_proyecto=?');
        $stmt->bind_param('si',$dictamen,$idProyecto);
        $stmt->execute();
        $stmt->close();
        enviar_a_motor(array('flujo'=>$ctx['flujo'],'proceso'=>$ctx['proceso'],'nro_tramite'=>$nro,'id_proyecto'=>$idProyecto,'accion'=>$decision,'observacion'=>($decision==='si'?'Borrador aprobado. ':'Borrador observado. ').$observacion));
    }
}

pantalla_inicio($ctx,'aprobar_proyecto','¿Borrador aprobado?','El tribunal revisa las evaluaciones registradas y decide si el borrador puede aprobarse o debe volver a corrección.','bi-patch-check');render_errores($errores);
?>
<div class="row g-4"><div class="col-lg-7">
<div class="card-soft"><div class="card-head"><i class="bi bi-journal-text"></i> Proyecto</div><div class="card-pad"><?php render_postulante($postulante);?><hr><?php render_proyecto($ctx);?></div></div>
<div class="card-soft"><div class="card-head"><i class="bi bi-people"></i> Evaluaciones del tribunal</div><div class="card-pad"><div class="table-responsive"><table class="table table-modern align-middle"><thead><tr><th>Cargo</th><th>Docente</th><th>Informe</th></tr></thead><tbody><?php foreach($evaluaciones as $e){?><tr><td><span class="badge-soft"><?=esc($e['cargo'])?></span></td><td><?=esc($e['nombre'].' '.$e['apellido'])?></td><td><?=nl2br(esc($e['observacion']??''))?></td></tr><?php } ?></tbody></table></div></div></div>
<div class="card-soft"><div class="card-head"><i class="bi bi-files"></i> Documentos</div><div class="card-pad"><?php render_documentos($docs);?></div></div>
<div class="card-soft"><div class="card-head"><i class="bi bi-clock-history"></i> Historial</div><div class="card-pad"><?php render_timeline($hist);?></div></div>
</div><div class="col-lg-5">
<?php if($previa){?><div class="note-box note-info mb-4"><div class="note-title"><i class="bi bi-info-circle"></i> Evaluación anterior</div><?=nl2br(esc($previa['observacion']))?></div><?php } ?>
<form method="POST" action="<?=esc(url_pantalla($ctx,'aprobar_proyecto.php'))?>"><input type="hidden" name="flujo" value="<?=esc($ctx['flujo'])?>"><input type="hidden" name="proceso" value="<?=esc($ctx['proceso'])?>"><input type="hidden" name="nro_tramite" value="<?=$nro?>">
<div class="card-soft"><div class="card-head"><i class="bi bi-gavel"></i> Decisión del tribunal</div><div class="card-pad"><label class="form-label">Observación / dictamen</label><textarea class="form-control" name="observacion" rows="6" required minlength="10" maxlength="1500" placeholder="Indica por qué se aprueba o qué debe corregirse."><?=esc($observacion)?></textarea><div class="d-grid gap-2 mt-4"><button name="decision" value="si" class="btn btn-success btn-lg"><i class="bi bi-check-circle"></i> Sí, aprobar borrador</button><button name="decision" value="no" class="btn btn-danger btn-lg"><i class="bi bi-arrow-repeat"></i> No, enviar a corrección</button></div></div></div></form>
<?php render_boton_anterior($conexion, $ctx, 'w-100'); ?>
<a href="../bandeja.php" class="btn btn-outline-secondary w-100">Volver a la bandeja</a></div></div>
<?php pantalla_fin(); ?>
