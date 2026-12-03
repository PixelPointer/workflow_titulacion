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

    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $flujo    = strtolower(trim((string) $_POST['flujo']));
        $proceso  = strtolower(trim((string) $_POST['proceso']));
        $si       = strtolower(trim((string) $_POST['si']));
        $no       = strtolower(trim((string) $_POST['no']));

        if ($flujo === '' || $proceso === '' || $si === '' || $no === '') {
            $error = 'Complete todos los campos.';
        } else {
            $stmt = $conexion->prepare('UPDATE condicional SET flujo = ?, proceso = ?, si = ?, no = ? WHERE id = ?');
            $stmt->bind_param('ssssi', $flujo, $proceso, $si, $no, $id);
            $stmt->execute();
            $stmt->close();

            header("Location: flujos.php");
            exit;
        }
    }

    $stmt = $conexion->prepare('SELECT id, flujo, proceso, si, no FROM condicional WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $condicional = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$condicional) {
        header("Location: flujos.php");
        exit;
    }

    $resultado = mysqli_query($conexion, 'SELECT DISTINCT proceso FROM flujo_proceso ORDER BY proceso');
?>

<div class="container">
    <h2>Editar condicional</h2>

    <?php if ($error !== '') { ?>
        <div class="alert alert-danger"><?php echo esc($error); ?></div>
    <?php } ?>

    <form class="row g-3" action="editar_condicional.php?id=<?php echo $id; ?>" method="POST">
        <input type="hidden" name="id" value="<?php echo $id; ?>">

        <div class="col-md-3">
            <label for="flujo" class="form-label">Flujo</label>
            <input type="text" class="form-control" id="flujo" name="flujo" required
                   value="<?php echo esc($condicional['flujo']); ?>">
        </div>

        <div class="col-md-3">
            <label for="proceso" class="form-label">Proceso actual</label>
            <select class="form-select" id="proceso" name="proceso" required>
                <option selected disabled value="">Seleccione el proceso</option>
                <?php
                while ($fila = mysqli_fetch_assoc($resultado)) {
                    $valor = strtolower((string) $fila['proceso']);
                    $selected = $valor === strtolower((string) $condicional['proceso']) ? ' selected' : '';
                    echo '<option value="' . esc($valor) . '"' . $selected . '>' . esc($valor) . '</option>';
                }
                ?>
            </select>
        </div>

        <div class="col-md-3">
            <label for="si" class="form-label">SI</label>
            <select class="form-select" id="si" name="si" required>
                <option selected disabled value="">Seleccione el proceso</option>
                <?php
                mysqli_data_seek($resultado, 0);
                while ($fila = mysqli_fetch_assoc($resultado)) {
                    $valor = strtolower((string) $fila['proceso']);
                    $selected = $valor === strtolower((string) $condicional['si']) ? ' selected' : '';
                    echo '<option value="' . esc($valor) . '"' . $selected . '>' . esc($valor) . '</option>';
                }
                ?>
            </select>
        </div>

        <div class="col-md-3">
            <label for="no" class="form-label">NO</label>
            <select class="form-select" id="no" name="no" required>
                <option selected disabled value="">Seleccione el proceso</option>
                <?php
                mysqli_data_seek($resultado, 0);
                while ($fila = mysqli_fetch_assoc($resultado)) {
                    $valor = strtolower((string) $fila['proceso']);
                    $selected = $valor === strtolower((string) $condicional['no']) ? ' selected' : '';
                    echo '<option value="' . esc($valor) . '"' . $selected . '>' . esc($valor) . '</option>';
                }
                ?>
            </select>
        </div>

        <div class="col-12">
            <button class="btn btn-primary" type="submit">GUARDAR CONDICIONAL</button>
            <a class="btn btn-outline-secondary" href="flujos.php">Volver</a>
        </div>
    </form>
</div>

<?php include "footer.php"; ?>
