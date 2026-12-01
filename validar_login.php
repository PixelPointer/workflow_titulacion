<?php
include "conexion.inc.php";

session_start();

$correo = $_POST['correo'] ?? '';
$contrasena = $_POST['contrasena'] ?? '';

$sql = mysqli_prepare(
    $conexion,
    "SELECT * FROM usuario WHERE correo = ? AND contrasena = ?"
);
if (!$sql) {
    die("Error al preparar la consulta: " . mysqli_error($conexion));
}
mysqli_stmt_bind_param($sql, "ss", $correo, $contrasena);
mysqli_stmt_execute($sql);

$resultado = mysqli_stmt_get_result($sql);
$registro = mysqli_fetch_assoc($resultado);

if (!$registro) {
    header("Location: index.php?error=1");
    exit;
}

$_SESSION["correo"] = $registro["correo"];
$_SESSION["rol"] = $registro["rol_id"];
$_SESSION["nombre"] = $registro["nombre"];
$_SESSION["id"] = $registro["id"];
$_SESSION["apellido"] = $registro["apellido"];


header("Location: bandeja.php");
exit;
?>
