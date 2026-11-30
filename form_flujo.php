<?php

    $sql = "SELECT DISTINCT proceso FROM flujo_proceso";
    $resultado = mysqli_query($conexion, $sql);

    $condicionales = array("SI", "NO");

?>
<br>
<div class="container">    
    <form class="row g-3" action="insertar_flujo.php" method="POST">
    <div class="col-md-3">
        <label for="validationServer01" class="form-label">Flujo</label>
        <input type="text" class="form-control" id="validationServer01" required
                name="flujo">
    </div>

    <div class="col-md-3">
        <label for="validationServer01" class="form-label">Proceso Actual</label>
        <select class="form-select" required
                name="actual">
        <option selected disabled value="">Seleccione el proceso</option>
        <?php
        while ($fila = mysqli_fetch_assoc($resultado)) {
            echo "<option>" . $fila['proceso'] . "</option>";
        }
        ?>
        </select>
    </div>

    <div class="col-md-3">
        <label for="validationServer04" class="form-label">Proceso Siguiente</label>
        <select class="form-select" 
                name="siguiente">
        <option selected disabled value="">Seleccione el proceso</option>
        <?php
        mysqli_data_seek($resultado, 0);
        while ($fila = mysqli_fetch_assoc($resultado)) {
            echo "<option>" . $fila['proceso'] . "</option>";
        }
        echo "<option> </option>";
        ?>
        </select>
    </div>
    
    <div class="col-md-3">
        <label for="validationServer04" class="form-label">Tipo</label>
        <select class="form-select" required
                name="tipo">
        <option selected disabled value="">Seleccione el tipo</option>
        <?php
        $sql2 = "SELECT DISTINCT tipo FROM flujo_proceso";
        $resultado2 = mysqli_query($conexion, $sql2);
        while ($fila = mysqli_fetch_assoc($resultado2)) {
            echo "<option>" . $fila['tipo'] . "</option>";
        }
        ?>
        </select>
    </div>

    <div class="col-md-3">
        <label for="validationServer04" class="form-label">Rol</label>
        <select class="form-select" required
                name="rol">
        <option selected disabled value="">Seleccione el rol</option>
        <?php
        $sql3 = "SELECT * FROM rol";
        $resultado3 = mysqli_query($conexion, $sql3);
        while ($fila = mysqli_fetch_assoc($resultado3)) {
            echo "<option>" . $fila['nombre'] . "</option>";
        }
        ?>
        </select>
    </div>
    
    <div class="col-md-3">
        <label for="validationServer04" class="form-label">Pantalla</label>
        <select class="form-select" required
                name="pantalla">
        <option selected disabled value="">Seleccione la pantalla</option>
        <?php
        $sql3 = "SELECT DISTINCT pantalla FROM flujo_proceso";
        $resultado3 = mysqli_query($conexion, $sql3);
        while ($fila = mysqli_fetch_assoc($resultado3)) {
            echo "<option>" . $fila['pantalla'] . "</option>";
        }
        ?>
        </select>
    </div>

    <div class="col-md-2">
        <label for="validationServer04" class="form-label">Condicional</label>
        <select class="form-select" required
                name="condicional">
        <option selected disabled value="">Seleccione el condicional</option>
        <?php
        foreach ($condicionales as $condicional) {
            echo "<option>" . $condicional . "</option>";
        }
        ?>
        </select>
    </div>

    <div class="col-md-2">
        <label for="validationServer04" class="form-label">SI</label>
        <select class="form-select" 
                name="si">
        <option selected disabled value="">Seleccione el proceso</option>
        <?php
        mysqli_data_seek($resultado, 0);
        while ($fila = mysqli_fetch_assoc($resultado)) {
            echo "<option>" . $fila['proceso'] . "</option>";
        }
        ?>
        </select>
    </div>

    <div class="col-md-2">
        <label for="validationServer04" class="form-label">No</label>
        <select class="form-select" 
                name="no">
        <option selected disabled value="">Seleccione el proceso</option>
        <?php
        mysqli_data_seek($resultado, 0);
        while ($fila = mysqli_fetch_assoc($resultado)) {
            echo "<option>" . $fila['proceso'] . "</option>";
        }
        ?>
        </select>
    </div>

    <div class="col-12">
        <button class="btn btn-primary" type="submit">CREAR FLUJO</button>
    </div>
    </form>
</div>
<br>