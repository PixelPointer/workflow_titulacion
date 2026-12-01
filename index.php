<?php
session_start();
// Si ya inició sesión, va directo a su bandeja
if (isset($_SESSION['id'])) {
    header("Location: bandeja.php");
    exit;
}
$bodyClass = 'auth-bg';
$tituloPagina = 'Iniciar sesión';
include "header.php";
?>
<div class="auth-card">
    <div class="auth-logo"><i class="bi bi-mortarboard-fill"></i></div>
    <h2 class="text-center fw-bold mb-1">Sistema de Titulación</h2>
    <p class="text-center text-muted mb-4">Ingresa con tu cuenta institucional</p>

    <?php if (isset($_GET['error'])) { ?>
        <div class="alert alert-danger alert-soft py-2" role="alert">
            <i class="bi bi-exclamation-circle"></i> Correo o contraseña incorrectos.
        </div>
    <?php } ?>

    <form action="validar_login.php" method="POST">
        <div class="mb-3">
            <label for="exampleInputEmail1" class="form-label">Correo electrónico</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" class="form-control" id="exampleInputEmail1"
                       aria-describedby="emailHelp" name="correo" placeholder="nombre@correo.com" required>
            </div>
        </div>
        <div class="mb-4">
            <label for="exampleInputPassword1" class="form-label">Contraseña</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" class="form-control" id="exampleInputPassword1"
                       name="contrasena" placeholder="••••••••" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">Iniciar sesión</button>
    </form>
</div>
<?php
include "footer.php";
?>
