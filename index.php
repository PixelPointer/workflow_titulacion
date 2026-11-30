<?php
include "header.php";
?>
<br>
<h2 class="text-center ">Sistema de Titulación</h2>
<div class="container mt-5 d-flex justify-content-center align-items-center">
    <form action="validar_login.php" method="POST">
        <h2>Iniciar Sesión</h2>
    <div class="mb-4">
        <label for="exampleInputEmail1" class="form-label">Correo Electrónico</label>
        <input 
            type="email" 
            class="form-control" 
            id="exampleInputEmail1" 
            aria-describedby="emailHelp"
            name="correo"
            >
    </div>
    <div class="mb-4">
        <label for="exampleInputPassword1" class="form-label">Contraseña</label>
        <input 
            type="password" 
            class="form-control" 
            id="exampleInputPassword1"
            name="contrasena"
            >
    </div>

    <button type="submit" class="btn btn-primary ">Iniciar Sesión</button>
    </form>
</div>
<?php
include "footer.php";
?>