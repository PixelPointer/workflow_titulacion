<?php
    include "header.php";
    include "navbar.php";
    include "conexion.inc.php";
    session_start();

    $sql = "SELECT * FROM flujo_proceso";
    $resultado = mysqli_query($conexion, $sql);
?>
aqui va el formulario para crear un flujo

<h2>Flujos existentes</h2>
<table>
    <tr>
        <th>Flujo</th>
        <th>Proceso</th>
        <th>SIguiente</th>
        <th>tipo</th>
        <th>Rol</th>
        <th>Pantalla</th>
        <th>Acciones</th>
    </tr>
    <?php while ($flujo = mysqli_fetch_assoc($resultado)) { ?>
        <tr>
            <td><?php echo $flujo['flujo']; ?></td>
            <td><?php echo $flujo['proceso']; ?></td>
            <td><?php echo $flujo['proceso_siguiente']; ?></td>
            <td><?php echo $flujo['tipo']; ?></td>
            <td><?php echo $flujo['rol']; ?></td>
            <td><?php echo $flujo['pantalla']; ?></td>
            <td>
                <a href="editar_flujo.php?id=<?php echo $flujo['id']; ?>">Editar</a>
                <a href="eliminar_flujo.php?id=<?php echo $flujo['id']; ?>">Eliminar</a>
            </td>
        </tr>
    <?php } ?>
</table>    

<?php
    $sql = "SELECT * FROM condicional";
    $resultado = mysqli_query($conexion, $sql);
?>
<br>
<h2>Condicionales existentes</h2>
<table>
    <tr>
        <th>Flujo</th>
        <th>Proceso</th>
        <th>SI</th>
        <th>No</th>
    </tr>
    <?php while ($condicional = mysqli_fetch_assoc($resultado)) { ?>
        <tr>
            <td><?php echo $condicional['flujo']; ?></td>
            <td><?php echo $condicional['proceso']; ?></td>
            <td><?php echo $condicional['si']; ?></td>
            <td><?php echo $condicional['no']; ?></td>
        </tr>
    <?php } ?>
</table>

<?php
    include "footer.php";
?>