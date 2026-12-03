<?php
require_once __DIR__ . '/ayudas.php';
if (!isset($base)) { $base = ''; }
$scriptActual = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
$paginaActual = basename($scriptActual);
$enProcesos   = strpos($scriptActual, '/procesos/') !== false;
$activoEntradas = $enProcesos || $paginaActual === 'bandeja.php' || $paginaActual === 'despachador.php';
$nombreUsuario  = isset($_SESSION['nombre']) ? trim($_SESSION['nombre'] . ' ' . (isset($_SESSION['apellido']) ? $_SESSION['apellido'] : '')) : '';
$rolUsuario     = isset($_SESSION['rol']) ? nombre_rol($_SESSION['rol']) : '';
?>
<nav class="navbar navbar-expand-lg app-navbar">
  <div class="container">
    <a class="navbar-brand" href="<?php echo $base; ?>bandeja.php">
      <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
      Workflow Titulación
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link <?php echo $activoEntradas ? 'active' : ''; ?>" href="<?php echo $base; ?>bandeja.php"><i class="bi bi-inbox"></i> Entradas</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $paginaActual === 'salidas.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>salidas.php"><i class="bi bi-send"></i> Salidas</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $paginaActual === 'nuevo_proceso.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>nuevo_proceso.php"><i class="bi bi-plus-circle"></i> Nuevo Proceso</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $paginaActual === 'flujos.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>flujos.php"><i class="bi bi-diagram-3"></i> Flujos</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $paginaActual === 'historial.php' ? 'active' : ''; ?>" href="<?php echo $base; ?>historial.php"><i class="bi bi-clock-history"></i> Historial</a>
        </li>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <?php if ($nombreUsuario !== '') { ?>
        <div class="user-chip">
          <i class="bi bi-person-circle"></i>
          <span><?php echo esc($nombreUsuario); ?></span>
          <small><?php echo esc($rolUsuario); ?></small>
        </div>
        <?php } ?>
        <a class="btn btn-sm btn-outline-light" href="<?php echo $base; ?>cerrar_sesion.php"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
      </div>
    </div>
  </div>
</nav>
