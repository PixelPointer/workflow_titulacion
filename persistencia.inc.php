<?php
/**
 * Borradores de las pantallas del flujo.
 *
 * Guarda los campos que el usuario llenó en cada proceso, usando como clave
 * (nro_tramite, flujo, proceso). Así, al avanzar con "Siguiente" y luego
 * pulsar "Anterior", la pantalla vuelve a mostrar lo que tenía escrito.
 */

function proceso_datos_asegurar_tabla(mysqli $db): void
{
    static $listo = array();
    $clave = spl_object_id($db);
    if (isset($listo[$clave])) {
        return;
    }
    $sql = "CREATE TABLE IF NOT EXISTS proceso_datos (
                nro_tramite INT NOT NULL,
                flujo VARCHAR(3) NOT NULL,
                proceso VARCHAR(3) NOT NULL,
                datos TEXT NOT NULL,
                fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (nro_tramite, flujo, proceso)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci";
    if (!$db->query($sql)) {
        error_log('proceso_datos: no se pudo crear la tabla: ' . $db->error);
    }
    $listo[$clave] = true;
}

/** Texto seguro para guardar en el borrador (sin etiquetas y con longitud acotada). */
function proceso_datos_texto($valor): string
{
    $texto = trim(strip_tags((string) $valor));
    return mb_substr($texto, 0, 4000, 'UTF-8');
}

/** Extrae los campos del formulario, descartando los de control del motor. */
function proceso_datos_desde_post(array $post): array
{
    $excluir = array('flujo', 'proceso', 'nro_tramite', 'id_proyecto', 'accion', 'decision');
    $datos = array();
    foreach ($post as $clave => $valor) {
        $clave = (string) $clave;
        if (in_array($clave, $excluir, true)) {
            continue;
        }
        if (is_array($valor)) {
            $grupo = array();
            foreach ($valor as $k => $v) {
                $grupo[(string) $k] = is_scalar($v) ? proceso_datos_texto($v) : '';
            }
            if ($grupo !== array()) {
                $datos[$clave] = $grupo;
            }
        } elseif (is_scalar($valor)) {
            $datos[$clave] = proceso_datos_texto($valor);
        }
    }
    return $datos;
}

function proceso_datos_guardar(mysqli $db, int $nro, string $flujo, string $proceso, array $datos): void
{
    $flujo = strtolower(trim($flujo));
    $proceso = strtolower(trim($proceso));
    if ($nro <= 0 || $flujo === '' || $proceso === '') {
        return;
    }
    $json = json_encode($datos);
    if ($json === false) {
        return;
    }
    proceso_datos_asegurar_tabla($db);
    $stmt = $db->prepare("INSERT INTO proceso_datos (nro_tramite, flujo, proceso, datos)
                          VALUES (?, ?, ?, ?)
                          ON DUPLICATE KEY UPDATE datos = VALUES(datos), fecha_actualizacion = NOW()");
    $stmt->bind_param('isss', $nro, $flujo, $proceso, $json);
    $stmt->execute();
    $stmt->close();
}

function proceso_datos_leer(mysqli $db, int $nro, string $flujo, string $proceso): array
{
    $flujo = strtolower(trim($flujo));
    $proceso = strtolower(trim($proceso));
    if ($nro <= 0 || $flujo === '' || $proceso === '') {
        return array();
    }
    proceso_datos_asegurar_tabla($db);
    $stmt = $db->prepare('SELECT datos FROM proceso_datos WHERE nro_tramite = ? AND flujo = ? AND proceso = ? LIMIT 1');
    $stmt->bind_param('iss', $nro, $flujo, $proceso);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$fila) {
        return array();
    }
    $datos = json_decode((string) $fila['datos'], true);
    return is_array($datos) ? $datos : array();
}

function proceso_datos_borrar(mysqli $db, int $nro): void
{
    if ($nro <= 0) {
        return;
    }
    proceso_datos_asegurar_tabla($db);
    $stmt = $db->prepare('DELETE FROM proceso_datos WHERE nro_tramite = ?');
    $stmt->bind_param('i', $nro);
    $stmt->execute();
    $stmt->close();
}
