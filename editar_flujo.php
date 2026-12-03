<?php
    session_start();
    include "header.php";
    include "navbar.php";
    include "conexion.inc.php";

    if (empty($_SESSION['id'])) {
        header("Location: index.php");
        exit;
    }

    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if (isset($_POST['id'])) {
        $id = (int) $_POST['id'];
    }
    if ($id <= 0) {
        header("Location: flujos.php");
        exit;
    }

    /** Imprime las opciones de un desplegable, marcando la seleccionada. */
    function opciones($resultado, $valor, bool $vacio = false): void
    {
        if ($vacio) {
            echo '<option value="">(ninguno)</option>';
        }
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $valorFila = (string) reset($fila);
            $selected = $valorFila === (string) $valor ? ' selected' : '';
            echo '<option value="' . esc($valorFila) . '"' . $selected . '>' . esc($valorFila) . '</option>';
        }
    }

    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $flujo     = strtolower(trim((string) $_POST['flujo']));
        $proceso   = strtolower(trim((string) $_POST['proceso']));
        $siguiente = strtolower(trim((string) $_POST['siguiente']));
        $tipo      = strtolower(trim((string) $_POST['tipo']));
        $rolId     = (int) $_POST['rol'];
        $pantalla  = strtolower(trim((string) $_POST['pantalla']));

        if ($flujo === '' || $proceso === '' || $tipo === '' || $rolId <= 0 || $pantalla === '') {
            $error = 'Complete todos los campos obligatorios.';
        } else {
            $sig = $siguiente !== '' ? $siguiente : null;

            $stmt = $conexion->prepare('SELECT flujo, proceso FROM flujo_proceso WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $anterior = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $stmt = $conexion->prepare('UPDATE flujo_proceso SET flujo = ?, proceso = ?,
                                        proceso_siguiente = ?, tipo = ?, rol_id = ?, pantalla = ?
                                        WHERE id = ?');
            $stmt->bind_param('ssssisi', $flujo, $proceso, $sig, $tipo, $rolId, $pantalla, $id);
            $stmt->execute();
            $stmt->close();

            // Si el proceso es condicional, mantiene su fila de condicional alineada.
            if ($anterior && ($anterior['flujo'] !== $flujo || $anterior['proceso'] !== $proceso)) {
                $stmt = $conexion->prepare('UPDATE condicional SET flujo = ?, proceso = ?
                                            WHERE flujo = ? AND proceso = ?');
                $stmt->bind_param('ssss', $flujo, $proceso, $anterior['flujo'], $anterior['proceso']);
                $stmt->execute();
                $stmt->close();
            }

            header("Location: flujos.php");
            exit;
        }
    }

    $stmt = $conexion->prepare('SELECT id, flujo, proceso, proceso_siguiente, tipo, rol_id, pantalla
                                FROM flujo_proceso WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $flujoProceso = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$flujoProceso) {
        header("Location: flujos.php");
        exit;
    }

    $procesos = mysqli_query($conexion, 'SELECT DISTINCT proceso FROM flujo_proceso ORDER BY proceso');
    $tipos = mysqli_query($conexion, 'SELECT DISTINCT tipo FROM flujo_proceso ORDER BY tipo');
    $roles = mysqli_query($conexion, 'SELECT id, nombre FROM rol ORDER BY id');
    $pantallas = mysqli_query($conexion, 'SELECT DISTINCT pantalla FROM flujo_proceso ORDER BY pantalla');
?>

<div class="container">
    <h2>Editar flujo</h2>

    <?php if ($error !== '') { ?>
        <div class="alert alert-danger"><?php echo esc($error); ?></div>
    <?php } ?>

    <form class="row g-3" action="editar_flujo.php?id=<?php echo $id; ?>" method="POST">
        <input type="hidden" name="id" value="<?php echo $id; ?>">

        <div class="col-md-3">
            <label for="flujo" class="form-label">Flujo</label>
            <input type="text" class="form-control" id="flujo" name="flujo" required
                   value="<?php echo esc($flujoProceso['flujo']); ?>">
        </div>

        <div class="col-md-3">
            <label for="proceso" class="form-label">Proceso actual</label>
            <select class="form-select" id="proceso" name="proceso" required>
                <option selected disabled value="">Seleccione el proceso</option>
                <?php opciones($procesos, $flujoProceso['proceso']); ?>
            </select>
        </div>

        <div class="col-md-3">
            <label for="siguiente" class="form-label">Proceso siguiente</label>
            <select class="form-select" id="siguiente" name="siguiente">
                <?php opciones($procesos, $flujoProceso['proceso_siguiente'], true); ?>
            </select>
        </div>

        <div class="col-md-3">
            <label for="tipo" class="form-label">Tipo</label>
            <select class="form-select" id="tipo" name="tipo" required>
                <option selected disabled value="">Seleccione el tipo</option>
                <?php opciones($tipos, $flujoProceso['tipo']); ?>
            </select>
        </div>

        <div class="col-md-3">
            <label for="rol" class="form-label">Rol</label>
            <select class="form-select" id="rol" name="rol" required>
                <option selected disabled value="">Seleccione el rol</option>
                <?php opciones($roles, $flujoProceso['rol_id']); ?>
            </select>
        </div>

        <div class="col-md-3">
            <label for="pantalla" class="form-label">Pantalla</label>
            <select class="form-select" id="pantalla" name="pantalla" required>
                <option selected disabled value="">Seleccione la pantalla</option>
                <?php opciones($pantallas, $flujoProceso['pantalla']); ?>
            </select>
        </div>

        <div class="col-12">
            <button class="btn btn-primary" type="submit">GUARDAR FLUJO</button>
            <a class="btn btn-outline-secondary" href="flujos.php">Volver</a>
        </div>
    </form>
</div>

<?php include "footer.php"; ?>
