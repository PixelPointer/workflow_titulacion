<?php
// P11 - APROBACION FINAL (rol: direccion)
require_once __DIR__ . '/_comun.php';

$ctx=pantalla_contexto($conexion,'aprobacion_final');$nro=(int)$ctx['nro_tramite'];$idProyecto=(int)$ctx['id_proyecto'];$postulante=datos_postulante($conexion,$ctx['id_postulante']);$docs=documentos_proyecto($conexion,$idProyecto);$hist=historial_tramite($conexion,$nro);$errores=array();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $observacion=limpiar_texto($_POST['observacion']??'',1200);if(mb_strlen($observacion,'UTF-8')<10)$errores[]='Registra una observación final de al menos 10 caracteres.';
 if(!$errores)enviar_a_motor(array('flujo'=>$ctx['flujo'],'proceso'=>$ctx['proceso'],'nro_tramite'=>$nro,'id_proyecto'=>$idProyecto,'accion'=>'siguiente','observacion'=>'Aprobación final: '.$observacion));
}
pantalla_inicio($ctx,'aprobacion_final','Habilitación a Defensa Pública','Dirección registra la aprobación final y cierra el flujo de titulación.','bi-award');render_errores($errores);
?>
<div class="row g-4"><div class="col-lg-7"><div class="card-soft"><div class="card-head"><i class="bi bi-journal-text"></i> Proyecto aprobado</div><div class="card-pad"><?php render_postulante($postulante);?><hr><?php render_proyecto($ctx);?></div></div><div class="card-soft"><div class="card-head"><i class="bi bi-files"></i> Documentos</div><div class="card-pad"><?php render_documentos($docs);?></div></div><div class="card-soft"><div class="card-head"><i class="bi bi-clock-history"></i> Historial completo</div><div class="card-pad"><?php render_timeline($hist);?></div></div></div><div class="col-lg-5"><div class="note-box note-info mb-4"><div class="note-title"><i class="bi bi-check-circle"></i> Flujo listo para cierre</div>El borrador fue aprobado por el tribunal. Al confirmar, el trámite quedará finalizado.</div><form method="POST" action="<?=esc(url_pantalla($ctx,'aprobacion_final.php'))?>"><input type="hidden" name="flujo" value="<?=esc($ctx['flujo'])?>"><input type="hidden" name="proceso" value="<?=esc($ctx['proceso'])?>"><input type="hidden" name="nro_tramite" value="<?=$nro?>"><div class="card-soft"><div class="card-head"><i class="bi bi-pen"></i> Resolución final</div><div class="card-pad"><label class="form-label">Observación</label><textarea class="form-control" name="observacion" rows="6" required minlength="10" maxlength="1200" placeholder="Ej.: Se habilita al postulante para defensa pública."></textarea></div></div><button class="btn btn-success btn-lg w-100"><i class="bi bi-check2-circle"></i> Aprobar y finalizar trámite</button></form></div></div>
<?php pantalla_fin(); ?>
