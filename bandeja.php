<?php
    session_start();
    include "header.php";
    include "navbar.php";
    include "conexion.inc.php";
    
?>

hola <?php echo $_SESSION['nombre']; ?> <?php echo $_SESSION['apellido']; ?>, tu rol es: 
<?php 
    $sql = "SELECT nombre FROM rol WHERE id = " . $_SESSION['rol'];
    $resultado = mysqli_query($conexion, $sql);
    $rol = mysqli_fetch_assoc($resultado);
    echo $rol['nombre'];
?> <br>

<h2>PROCESOS PENDIENTES</h2>
