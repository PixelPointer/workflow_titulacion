<?php
session_start();

// Si no inicio sesion, vuelve al login
if (!isset($_SESSION['id'])) {
    header("Location: index.php");
    exit;
}

include "conexion.inc.php";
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

<div class="container mt-4">

    <h3>Bienvenido <?php echo $_SESSION['nombre'] . " " . $_SESSION['apellido']; ?></h3>

    <h4 class="mt-3">PROCESOS PENDIENTES</h4>

    <!-- Buscador -->
    <form method="GET" action="bandeja.php" class="d-flex gap-2 mb-3">
        <input type="text" name="buscar" class="form-control"
               placeholder="Nro. de tramite o titulo"
               value="<?php echo htmlspecialchars($buscar); ?>">
        <button type="submit" class="btn btn-primary">Buscar</button>
        <a href="bandeja.php" class="btn btn-secondary">Limpiar</a>
    </form>

    <!-- Alerta con la cantidad de tramites -->
    <?php if ($cantidad > 0) { ?>
        <div class="alert alert-warning">Tramites pendientes: <?php echo $cantidad; ?></div>
    <?php } else { ?>
        <div class="alert alert-success">No hay tramites pendientes.</div>
    <?php } ?>

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Nro. Tramite</th>
                <th>Titulo del proyecto</th>
                <th>Proceso</th>
                <th>Pantalla</th>
                <th>Fecha de inicio</th>
                <th>Accion</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($fila = mysqli_fetch_assoc($resultado)) { ?>
            <tr>
                <td><?php echo $fila['nro_tramite']; ?></td>
                <td><?php echo htmlspecialchars($fila['titulo'] ?? 'Sin titulo'); ?></td>
                <td><?php echo $fila['proceso']; ?></td>
                <td><?php echo $fila['pantalla']; ?></td>
                <td><?php echo $fila['fecha_ini']; ?></td>
                <td>
                    <a class="btn btn-primary"
                       href="despachador.php?flujo=<?php echo $fila['flujo']; ?>&proceso=<?php echo $fila['proceso']; ?>&nro_tramite=<?php echo $fila['nro_tramite']; ?>">
                       Atender
                    </a>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>

</div>

<?php include "footer.php"; ?>
