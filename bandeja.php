<?php
session_start();

// Si no inicio sesion, vuelve al login
if (!isset($_SESSION['id'])) {
    header("Location: index.php");
    exit;
}

include "conexion.inc.php";
$tituloPagina = 'Bandeja de entrada';
include "header.php";
include "navbar.php";

// Datos del usuario que inicio sesion
$id = $_SESSION['id'];
$rol = $_SESSION['rol'];

// Lo que se escribio en el buscador
$buscar = $_GET['buscar'] ?? '';

// Tramites pendientes (sin fecha_fin) del rol del usuario
$sql = "SELECT p.nro_tramite, p.titulo, h.flujo, h.proceso, fp.pantalla, h.fecha_ini
        FROM historial h
        INNER JOIN proyecto p ON h.nro_tramite = p.nro_tramite
        INNER JOIN flujo_proceso fp ON h.flujo = fp.flujo AND h.proceso = fp.proceso
        WHERE h.fecha_fin IS NULL
        AND fp.rol_id = $rol";

// Rol 1 (postulante): solo ve sus propios tramites
if ($rol == 1) {
    $sql .= " AND p.id_postulante IN (SELECT matricula FROM postulante WHERE usuario_id = $id)";
}

// Rol 3 (tutor): ve los asignados a el y los que aun no tienen tutor
if ($rol == 3) {
    $sql .= " AND (p.tutor_id = $id OR p.tutor_id IS NULL)";
}

// Filtro por numero de tramite o titulo
if ($buscar != '') {
    // Evita que el texto escrito rompa la consulta
    $texto = mysqli_real_escape_string($conexion, $buscar);
    $sql .= " AND (p.nro_tramite = '$texto' OR p.titulo LIKE '%$texto%')";
}

// Primero los mas antiguos
$sql .= " ORDER BY h.fecha_ini";

$resultado = mysqli_query($conexion, $sql);
$cantidad = mysqli_num_rows($resultado);
?>

<main class="container page-body">

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="text-muted small text-uppercase fw-semibold">Bandeja de entrada</div>
            <h2 class="fw-bold mb-0">Hola, <?php echo esc($_SESSION['nombre'] . " " . $_SESSION['apellido']); ?></h2>
        </div>
        <div class="d-flex gap-3 flex-wrap">
            <div class="stat-card <?php echo $cantidad > 0 ? 'is-warn' : 'is-ok'; ?>">
                <div class="stat-icon"><i class="bi <?php echo $cantidad > 0 ? 'bi-hourglass-split' : 'bi-check2-circle'; ?>"></i></div>
                <div><strong><?php echo $cantidad; ?></strong><span>Trámites pendientes</span></div>
            </div>
        </div>
    </div>

    <!-- Buscador -->
    <form method="GET" action="bandeja.php" class="d-flex gap-2 mb-4">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" name="buscar" class="form-control"
                   placeholder="Buscar por nro. de trámite o título"
                   value="<?php echo htmlspecialchars($buscar); ?>">
        </div>
        <button type="submit" class="btn btn-primary">Buscar</button>
        <a href="bandeja.php" class="btn btn-outline-secondary">Limpiar</a>
    </form>

    <div class="card-soft">
        <?php if ($cantidad > 0) { ?>
        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th>Nro. trámite</th>
                        <th>Título del proyecto</th>
                        <th>Proceso</th>
                        <th>Pantalla</th>
                        <th>Fecha de inicio</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($fila = mysqli_fetch_assoc($resultado)) { ?>
                    <tr>
                        <td><strong>N.º <?php echo (int) $fila['nro_tramite']; ?></strong></td>
                        <td><?php echo htmlspecialchars($fila['titulo'] ?? 'Sin título'); ?></td>
                        <td><span class="badge-soft"><?php echo esc(strtoupper($fila['proceso'])); ?></span></td>
                        <td><?php echo esc(nombre_pantalla($fila['pantalla'])); ?></td>
                        <td class="text-muted"><?php echo esc(fecha_corta($fila['fecha_ini'])); ?></td>
                        <td class="text-end">
                            <a class="btn btn-primary btn-sm"
                               href="despachador.php?flujo=<?php echo urlencode($fila['flujo']); ?>&proceso=<?php echo urlencode($fila['proceso']); ?>&nro_tramite=<?php echo (int) $fila['nro_tramite']; ?>">
                               Atender <i class="bi bi-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } else { ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <strong>No hay trámites pendientes</strong>
            <div>Cuando un trámite llegue a tu rol, aparecerá aquí.</div>
        </div>
        <?php } ?>
    </div>

</main>

<?php include "footer.php"; ?>
