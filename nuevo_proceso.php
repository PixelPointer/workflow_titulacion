<?php
    session_start();
    include "header.php";
    include "navbar.php";
    include "conexion.inc.php";

    $sql = "SELECT DISTINCT flujo, pantalla, proceso FROM flujo_proceso WHERE rol_id = " . $_SESSION['rol'] . " AND tipo = 'i'";
    $resultado = mysqli_query($conexion, $sql);
?>

<?php

while ($flujo = mysqli_fetch_assoc($resultado)) {
    echo "<div class='card'>";
    echo "<div class='card-header'>";
    echo "Flujo: " . $flujo['flujo'];
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<h5 class='card-title'>" . $flujo['pantalla'] . "</h5>";
    echo    "<p class='card-text'>Comienza realizando el proceso: " . $flujo['proceso'] . "</p>";
    echo    "<a href='motor.php?flujo=" . urlencode($flujo['flujo']) . "&proceso=" . urlencode($flujo['proceso']) . "' class='btn btn-primary'>COMENZAR</a>";
    echo "</div>";
    echo "</div>";
}
?>



<?php
    include "footer.php";
?>