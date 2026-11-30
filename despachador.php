<?php
session_start();

// Si no inicio sesion, vuelve al login
if (!isset($_SESSION['id'])) {
    header("Location: index.php");
    exit;
}

include "conexion.inc.php";

// Datos del usuario que inicio sesion
$id = $_SESSION['id'];
$rol = $_SESSION['rol'];

// Datos que llegan por la URL
// (real_escape_string evita que rompan la consulta, (int) obliga a que sea numero)
$flujo = mysqli_real_escape_string($conexion, $_GET['flujo'] ?? '');
$proceso = mysqli_real_escape_string($conexion, $_GET['proceso'] ?? '');
$nro_tramite = (int) ($_GET['nro_tramite'] ?? 0);

// Busca la pantalla, solo si el tramite esta activo en ese proceso y es del rol
$sql = "SELECT fp.pantalla
        FROM historial h
        INNER JOIN proyecto p ON h.nro_tramite = p.nro_tramite
        INNER JOIN flujo_proceso fp ON h.flujo = fp.flujo AND h.proceso = fp.proceso
        WHERE h.fecha_fin IS NULL
        AND h.nro_tramite = $nro_tramite
        AND h.flujo = '$flujo'
        AND h.proceso = '$proceso'
        AND fp.rol_id = $rol";

// Rol 1 (postulante): solo sus propios tramites
if ($rol == 1) {
    $sql .= " AND p.id_postulante IN (SELECT matricula FROM postulante WHERE usuario_id = $id)";
}

// Rol 3 (tutor): los asignados a el y los que aun no tienen tutor
if ($rol == 3) {
    $sql .= " AND (p.tutor_id = $id OR p.tutor_id IS NULL)";
}

$resultado = mysqli_query($conexion, $sql);
$fila = mysqli_fetch_assoc($resultado);

// Si no le corresponde (por ejemplo, ya paso a otro rol), vuelve a su bandeja
if (!$fila) {
    header("Location: bandeja.php");
    exit;
}

// Archivo de la pantalla, por ejemplo: procesos/verificacion.php
$archivo = "procesos/" . $fila['pantalla'] . ".php";

// Si la pantalla existe, redirige a ella
if (file_exists($archivo)) {
    header("Location: $archivo?flujo=$flujo&proceso=$proceso&nro_tramite=$nro_tramite");
    exit;
}

// Si todavia no existe, muestra un aviso
include "header.php";
include "navbar.php";
?>

<div class="container mt-4">
    <div class="alert alert-info">
        La pantalla <b><?php echo htmlspecialchars($fila['pantalla']); ?></b> esta en construccion.
    </div>
    <a href="bandeja.php" class="btn btn-primary">Volver a la bandeja</a>
</div>

<?php include "footer.php"; ?>
