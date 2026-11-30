<?php
    session_start();
    include "conexion.inc.php";

    $id = $_GET['id'];

    $sql = "DELETE FROM flujo_proceso WHERE id = $id";
    $resultado = mysqli_query($conexion, $sql);

    if ($resultado) {
        header("Location: flujos.php");
        exit();
    } else {
        echo "Error al eliminar el flujo.";
    }

    include "footer.php";
?>