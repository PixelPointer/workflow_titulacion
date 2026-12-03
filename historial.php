<?php
// HISTORIAL: listado de la tabla historial, ordenable por id o por fecha de inicio.
session_start();
if (empty($_SESSION['id'])) {
    header('Location: index.php');
    exit;
}
require_once __DIR__ . '/conexion.inc.php';
require_once __DIR__ . '/ayudas.php';

// Solo se permiten dos columnas y dos direcciones: la SQL queda cerrada.
$orden = strtolower(trim((string) ($_GET['orden'] ?? 'id')));
if ($orden !== 'fecha_ini') {
    $orden = 'id';
}
$direccion = strtolower(trim((string) ($_GET['dir'] ?? 'desc')));
if ($direccion !== 'asc') {
    $direccion = 'desc';
}
$columna = $orden === 'fecha_ini' ? 'h.fecha_ini' : 'h.id';

$sql = "SELECT h.id, h.nro_tramite, h.flujo, h.proceso, h.usuario_id,
               h.fecha_ini, h.fecha_fin, h.observacion,
               u.nombre, u.apellido, fp.pantalla, fp.rol_id
        FROM historial h
        LEFT JOIN usuario u ON u.id = h.usuario_id
        LEFT JOIN (
            SELECT flujo, proceso, MIN(pantalla) AS pantalla, MIN(rol_id) AS rol_id
            FROM flujo_proceso
            GROUP BY flujo, proceso
        ) fp ON fp.flujo = h.flujo AND fp.proceso = h.proceso
        ORDER BY $columna $direccion, h.id DESC";

$resultado = $conexion->query($sql);
$filas = array();
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $filas[] = $fila;
    }
}

/** Encabezado clicable: alterna la dirección si ya es la columna activa. */
function enlace_orden(string $texto, string $columna, string $orden, string $direccion): string
{
    $dir = ($orden === $columna && $direccion === 'desc') ? 'asc' : 'desc';
    $icono = '';
    if ($orden === $columna) {
        $icono = $direccion === 'asc'
            ? ' <i class="bi bi-arrow-up-short"></i>'
            : ' <i class="bi bi-arrow-down-short"></i>';
    }
    return '<a class="link-dark text-decoration-none" href="historial.php?orden=' . esc($columna)
         . '&amp;dir=' . esc($dir) . '">' . esc($texto) . $icono . '</a>';
}

$tituloPagina = 'Historial';
include 'header.php';
include 'navbar.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="hero-top">
      <div class="hero-icon"><i class="bi bi-clock-history"></i></div>
      <div class="hero-text">
        <div class="eyebrow">Registro del sistema</div>
        <h1>Historial de procesos</h1>
        <p>Consulta todos los movimientos registrados. Ordena la tabla por ID o por fecha de inicio.</p>
      </div>
      <div class="tramite-chip"><span>Registros</span><strong><?= count($filas) ?></strong></div>
    </div>
  </div>
</section>
<main class="container page-body">
  <div class="card-soft">
    <div class="card-head"><i class="bi bi-table"></i> Movimientos del flujo</div>
    <div class="card-pad">
      <?php if (!$filas) { ?>
        <div class="empty-state">
          <i class="bi bi-clock-history"></i>
          <strong>Todavía no hay movimientos</strong>
          <div>Los procesos se registrarán aquí a medida que se atiendan los trámites.</div>
        </div>
      <?php } else { ?>
        <div class="table-responsive">
          <table class="table table-modern align-middle">
            <thead>
              <tr>
                <th><?= enlace_orden('ID', 'id', $orden, $direccion) ?></th>
                <th>Trámite</th>
                <th>Flujo</th>
                <th>Proceso</th>
                <th>Pantalla</th>
                <th>Rol</th>
                <th>Usuario</th>
                <th><?= enlace_orden('Fecha de inicio', 'fecha_ini', $orden, $direccion) ?></th>
                <th>Fecha de fin</th>
                <th>Observación</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($filas as $f) {
                  $usuario = trim((string) $f['nombre'] . ' ' . (string) $f['apellido']);
                  if ($usuario === '') {
                      $usuario = 'Sin usuario';
                  }
                  $obs = (string) $f['observacion'];
                  $obsCorta = mb_strlen($obs, 'UTF-8') > 120 ? mb_substr($obs, 0, 120, 'UTF-8') . '…' : $obs;
                  $enCurso = empty($f['fecha_fin']);
              ?>
                <tr>
                  <td class="fw-semibold"><?= (int) $f['id'] ?></td>
                  <td><?= (int) $f['nro_tramite'] ?></td>
                  <td><?= esc(strtoupper((string) $f['flujo'])) ?></td>
                  <td><?= esc(strtoupper((string) $f['proceso'])) ?></td>
                  <td><?= $f['pantalla'] ? esc(nombre_pantalla($f['pantalla'])) : '—' ?></td>
                  <td><?= $f['rol_id'] ? esc(nombre_rol($f['rol_id'])) : '—' ?></td>
                  <td title="<?= esc($usuario . ' (ID ' . (int) $f['usuario_id'] . ')') ?>"><?= esc($usuario) ?></td>
                  <td><?= esc(fecha_corta($f['fecha_ini'])) ?></td>
                  <td><?= esc(fecha_corta($f['fecha_fin'])) ?></td>
                  <td>
                    <?php if ($obs !== '') { ?>
                      <span title="<?= esc($obs) ?>"><?= nl2br(esc($obsCorta)) ?></span>
                    <?php } else { ?>
                      <span class="text-muted">—</span>
                    <?php } ?>
                  </td>
                  <td>
                    <span class="badge-soft <?= $enCurso ? 'badge-soft-warn' : 'badge-soft-ok' ?>">
                      <i class="bi <?= $enCurso ? 'bi-hourglass-split' : 'bi-check-circle-fill' ?>"></i>
                      <?= $enCurso ? 'En curso' : 'Completado' ?>
                    </span>
                  </td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      <?php } ?>
    </div>
  </div>
</main>
<?php include 'footer.php'; ?>
