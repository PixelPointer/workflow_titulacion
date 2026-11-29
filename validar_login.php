<?php
include "conexion.inc.php";

session_start();

$correo = $_POST['correo'] ?? '';
$contrasena = $_POST['contrasena'] ?? '';

$stmt = mysqli_prepare(
    $conexion,
    "SELECT * FROM usuario WHERE correo = ? AND contrasena = ?"
);
if (!$stmt) {
    die("Error al preparar la consulta: " . mysqli_error($conexion));
}
mysqli_stmt_bind_param($stmt, "ss", $correo, $contrasena);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);
$registro = mysqli_fetch_assoc($resultado);

if (!$registro) {
    header("Location: index.php");
    exit;
}

$_SESSION["correo"] = $registro["correo"];
$_SESSION["rol"] = $registro["rol"];

header("Location: bandeja.php");
exit;
?>
