<?php
    session_start();

    // Si no inicio sesion, vuelve al login
    if (!isset($_SESSION['id'])) {
        header("Location: index.php");
        exit;
    }

    $tituloPagina = 'Nuevo proceso';
    include "header.php";
    include "navbar.php";
    include "conexion.inc.php";

    $sql = "SELECT DISTINCT flujo, pantalla, proceso FROM flujo_proceso WHERE rol_id = " . (int) $_SESSION['rol'] . " AND tipo = 'i'";
    $resultado = mysqli_query($conexion, $sql);
?>

<main class="container page-body">
    <div class="mb-4">
        <div class="text-muted small text-uppercase fw-semibold">Nuevo proceso</div>
        <h2 class="fw-bold mb-0">¿Qué trámite quieres iniciar?</h2>
    </div>

    <div class="row g-4">
    <?php while ($flujo = mysqli_fetch_assoc($resultado)) { ?>
        <div class="col-md-6 col-lg-4">
            <div class="flow-card">
                <div class="flow-icon"><i class="bi bi-play-circle"></i></div>
                <div>
                    <span class="badge-soft">Flujo <?php echo esc(strtoupper($flujo['flujo'])); ?></span>
                </div>
                <h5 class="fw-bold mb-0"><?php echo esc(nombre_pantalla($flujo['pantalla'])); ?></h5>
                <p class="text-muted mb-2">Comienza realizando el proceso <?php echo esc(strtoupper($flujo['proceso'])); ?>.</p>
                <a href="motor.php?flujo=<?php echo urlencode($flujo['flujo']); ?>&proceso=<?php echo urlencode($flujo['proceso']); ?>"
                   class="btn btn-primary mt-auto">COMENZAR <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    <?php } ?>
    <?php if (mysqli_num_rows($resultado) === 0) { ?>
        <div class="col-12">
            <div class="card-soft"><div class="empty-state">
                <i class="bi bi-slash-circle"></i>
                <strong>Tu rol no puede iniciar trámites</strong>
                <div>Los trámites los inicia el postulante.</div>
            </div></div>
        </div>
    <?php } ?>
    </div>
</main>

<?php
    include "footer.php";
?>
