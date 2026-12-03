<?php
// P7 - DESIGNACION DE TRIBUNAL (rol: direccion)
require_once __DIR__ . '/_comun.php';

$ctx = pantalla_contexto($conexion, 'designacion');
$guardado = datos_pantalla($conexion, $ctx);
$nro = (int) $ctx['nro_tramite'];
$idProyecto = (int) $ctx['id_proyecto'];
$postulante = datos_postulante($conexion, $ctx['id_postulante']);
$docs = documentos_proyecto($conexion, $idProyecto);
$hist = historial_tramite($conexion, $nro);
$errores = array();
$docentes = array();
$res = $conexion->query("SELECT id, nombre, apellido FROM usuario WHERE rol_id = 5 ORDER BY apellido, nombre");
if ($res) while ($f = $res->fetch_assoc()) $docentes[] = $f;

$actuales = array();
$stmt = $conexion->prepare("SELECT docente_id, cargo FROM tribunal WHERE id_proyecto = ? ORDER BY FIELD(cargo,'PRESIDENTE','SECRETARIO','VOCAL')");
$stmt->bind_param('i', $idProyecto); $stmt->execute(); $r = $stmt->get_result();
while ($f = $r->fetch_assoc()) $actuales[$f['cargo']] = (int)$f['docente_id'];
$stmt->close();
foreach (array('presidente' => 'PRESIDENTE', 'secretario' => 'SECRETARIO', 'vocal' => 'VOCAL') as $clave => $cargo) {
    if (isset($guardado[$clave])) $actuales[$cargo] = (int)$guardado[$clave];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $presidente = (int)($_POST['presidente'] ?? 0);
    $secretario = (int)($_POST['secretario'] ?? 0);
    $vocal = (int)($_POST['vocal'] ?? 0);
    if (!$presidente || !$secretario || !$vocal) $errores[] = 'Selecciona los tres integrantes del tribunal.';
    if (count(array_unique(array($presidente, $secretario, $vocal))) < 3) $errores[] = 'Los tres integrantes deben ser diferentes.';
    if (count($docentes) < 3) $errores[] = 'Se necesitan al menos 3 usuarios con rol Tribunal para realizar la designación.';
    if (!$errores) {
        $conexion->begin_transaction();
        try {
            $stmt = $conexion->prepare('DELETE FROM tribunal WHERE id_proyecto = ?');
            $stmt->bind_param('i', $idProyecto); $stmt->execute(); $stmt->close();
            $stmt = $conexion->prepare('INSERT INTO tribunal (id_proyecto, docente_id, cargo, dictamen, observacion) VALUES (?, ?, ?, \'PENDIENTE\', NULL)');
            foreach (array(array($presidente,'PRESIDENTE'), array($secretario,'SECRETARIO'), array($vocal,'VOCAL')) as $item) {
                $stmt->bind_param('iis', $idProyecto, $item[0], $item[1]); $stmt->execute();
            }
            $stmt->close();
            $conexion->commit();
            enviar_a_motor(array('flujo'=>$ctx['flujo'],'proceso'=>$ctx['proceso'],'nro_tramite'=>$nro,'id_proyecto'=>$idProyecto,'accion'=>'siguiente','observacion'=>'Tribunal designado: Presidente, Secretario y Vocal.'));
        } catch (Throwable $e) {
            $conexion->rollback();
            $errores[] = 'No se pudo guardar la designación: ' . $e->getMessage();
        }
    }
}

pantalla_inicio($ctx, 'designacion', 'Designación de Tribunal',
    'Dirección asigna los tres integrantes que evaluarán técnicamente el borrador.',
    'bi-people');
render_errores($errores);
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-soft"><div class="card-head"><i class="bi bi-journal-text"></i> Proyecto avalado</div><div class="card-pad"><?php render_postulante($postulante); ?><hr><?php render_proyecto($ctx); ?></div></div>
    <div class="card-soft"><div class="card-head"><i class="bi bi-files"></i> Documentos</div><div class="card-pad"><?php render_documentos($docs); ?></div></div>
    <div class="card-soft"><div class="card-head"><i class="bi bi-clock-history"></i> Historial</div><div class="card-pad"><?php render_timeline($hist); ?></div></div>
  </div>
  <div class="col-lg-5">
    <form method="POST" action="<?= esc(url_pantalla($ctx, 'designacion.php')) ?>">
      <input type="hidden" name="flujo" value="<?= esc($ctx['flujo']) ?>"><input type="hidden" name="proceso" value="<?= esc($ctx['proceso']) ?>"><input type="hidden" name="nro_tramite" value="<?= $nro ?>">
      <div class="card-soft"><div class="card-head"><i class="bi bi-person-lines-fill"></i> Integrantes</div><div class="card-pad">
        <?php foreach (array('presidente'=>'PRESIDENTE','secretario'=>'SECRETARIO','vocal'=>'VOCAL') as $name=>$cargo) { $sel = isset($actuales[$cargo]) ? $actuales[$cargo] : 0; ?>
          <label class="form-label mt-2"><?= $cargo ?></label>
          <select name="<?= $name ?>" class="form-select" required><option value="">Seleccionar docente</option><?php foreach ($docentes as $d) { ?><option value="<?= (int)$d['id'] ?>" <?= $sel === (int)$d['id'] ? 'selected' : '' ?>><?= esc($d['nombre'].' '.$d['apellido']) ?></option><?php } ?></select>
        <?php } ?>
        <div class="form-text mt-3">Los tres cargos deben corresponder a docentes diferentes.</div>
      </div></div>
      <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-save"></i> Guardar designación y continuar</button>
      <a href="../bandeja.php" class="btn btn-outline-secondary w-100 mt-2">Volver a la bandeja</a>
    </form>
    <?php render_boton_anterior($conexion, $ctx, 'w-100'); ?>
  </div>
</div>
<?php pantalla_fin(); ?>
