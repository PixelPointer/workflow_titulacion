<?php
    include 'conexion.inc.php';
    $flujo = $_POST['flujo'];
    $actual = $_POST['actual'];
    $siguiente = $_POST['siguiente'];
    $tipo = $_POST['tipo'];
    $rol = $_POST['rol'];
    $pantalla = $_POST['pantalla'];
    $condicional = $_POST['condicional'];
    $si = $_POST['si'];
    $no = $_POST['no'];

    $con = "SELECT id FROM rol WHERE nombre = '$rol'";
    $res = mysqli_query($conexion, $con);
    $row = mysqli_fetch_assoc($res);
    $rol_id = $row['id'];

    $sql = "INSERT INTO flujo_proceso (flujo, proceso, proceso_siguiente, tipo, rol_id, pantalla) VALUES ('$flujo', '$actual', '$siguiente', '$tipo', '$rol_id', '$pantalla')";
    if (mysqli_query($conexion, $sql)) {
        if ($condicional == "SI") {
            $sql_condicional = "INSERT INTO condicional (flujo, proceso, si, no) VALUES ('$flujo', '$actual', '$si', '$no')";
            if (mysqli_query($conexion, $sql_condicional)) {
                header("Location: flujos.php");
                exit;
            } else {
                echo "Error al insertar el condicional: " . mysqli_error($conexion);
            }
        } else {
            header("Location: flujos.php");
            exit;
        }
    } else {
        echo "Error al insertar el flujo: " . mysqli_error($conexion);
    }
    mysqli_close($conexion);
?>