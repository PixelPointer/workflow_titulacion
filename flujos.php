<?php
    session_start();
    include "header.php";
    include "navbar.php";
    include "conexion.inc.php";


    $sql1 = "SELECT f.*, rol.nombre AS nombre_rol FROM flujo_proceso f JOIN rol ON f.rol_id = rol.id ORDER BY f.id";
    $resultado1 = mysqli_query($conexion, $sql1);

    include "form_flujo.php";
?>


<div class="container">

<h2>Flujos existentes</h2>

<table class="table table-striped">
    <tr>
        <th>ID</th>
        <th>Flujo</th>
        <th>Proceso</th>
        <th>SIguiente</th>
        <th>tipo</th>
        <th>Rol</th>
        <th>Pantalla</th>
        <th>Acciones</th>
    </tr>
    <?php while ($flujo = mysqli_fetch_assoc($resultado1)) { ?>
        <tr>
            <td><?php echo $flujo['id']; ?></td>
            <td><?php echo $flujo['flujo']; ?></td>
            <td><?php echo $flujo['proceso']; ?></td>
            <td><?php echo $flujo['proceso_siguiente']; ?></td>
            <td><?php echo $flujo['tipo']; ?></td>
            <td><?php echo $flujo['nombre_rol']; ?></td>
            <td><?php echo $flujo['pantalla']; ?></td>
            <td>
                <a class="btn btn-success" href="editar_flujo.php?id=<?php echo $flujo['id']; ?>">Editar</a>
                <a class="btn btn-danger" href="eliminar_flujo.php?id=<?php echo $flujo['id']; ?>">Eliminar</a>
            </td>
        </tr>
    <?php } ?>
</table>    

<?php
    $sql1 = "SELECT * FROM condicional ORDER BY id";
    $resultado1 = mysqli_query($conexion, $sql1);
?>
<br>
<h2>Condicionales existentes</h2>
<table class="table table-striped">
    <tr>
        <th>ID</th>
        <th>Flujo</th>
        <th>Proceso</th>
        <th>SI</th>
        <th>No</th>
        <th>Acciones</th>
    </tr>
    <?php while ($condicional = mysqli_fetch_assoc($resultado1)) { ?>
        <tr>
            <td><?php echo $condicional['id']; ?></td>
            <td><?php echo $condicional['flujo']; ?></td>
            <td><?php echo $condicional['proceso']; ?></td>
            <td><?php echo $condicional['si']; ?></td>
            <td><?php echo $condicional['no']; ?></td>
            <td>
                <a class="btn btn-success" href="editar_condicional.php?id=<?php echo $condicional['id']; ?>">Editar</a>
                <a class="btn btn-danger" href="eliminar_condicional.php?id=<?php echo $condicional['id']; ?>">Eliminar</a>
            </td>
        </tr>
    <?php } ?>
</table>

</div>

<?php
    include "footer.php";
?>