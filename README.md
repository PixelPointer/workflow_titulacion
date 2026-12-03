# workflow_titulacion

Sistema de workflow para el proceso de titulación (PHP + MySQL/MariaDB + Bootstrap 5).

## Instalación
1. Copia la carpeta en `htdocs` (XAMPP).
2. Importa `titulacion.sql` en phpMyAdmin (crea las tablas y los datos de prueba).
   > `bd.sql` es una versión antigua del esquema; la vigente es `titulacion.sql`.
3. Abre `http://localhost/workflow_titulacion/`.
4. La carpeta `uploads/` guarda los PDF; debe tener permiso de escritura.

### Si aparece «No se pudo guardar el archivo en el servidor»

El servidor web de XAMPP corre como `daemon` (uid 2), mientras la carpeta
normalmente pertenece a tu usuario. Otorga escritura con:

```bash
chmod 775 uploads
setfacl -m u:daemon:rwx uploads   # si el sistema usa ACL
```

`guardar_pdf()` ya verifica `is_writable()`, usa `copy()` como respaldo de
`move_uploaded_file()` y escribe la causa real en `/opt/lampp/logs/error_log`.

## Tramo inicial del flujo f1 (pantallas en `procesos/`)
| Proceso | Pantalla | Archivo | Rol |
|---|---|---|---|
| P1 | Registro | `procesos/registro.php` | Postulante |
| P2 | Verificación | `procesos/verificacion.php` | Kardex |
| P3 | Cumple requisitos (condicional) | `procesos/cumple_requisitos.php` | Kardex |
| P4 | Subsanación | `procesos/subsanacion.php` | Postulante |

Recorrido: P1 → P2 → P3 → (sí) P5 / (no) P4 → P2.

## Botón "Anterior"

Las pantallas de proceso muestran un botón **Anterior** solo si, según la BD:

1. existe un proceso predecesor definido en el **mismo flujo** (`flujo_proceso.proceso_siguiente` o `condicional.si/no`);
2. ese predecesor pertenece al **mismo rol** que la pantalla actual (por ejemplo, en `f4` hay botón de P2 a P1 si ambos son rol 1, pero no de P3 a P2 si P3 es de otro rol).

El botón envía `accion=anterior` a `motor.php`, que valida otra vez ambas reglas antes de mover el trámite.

### Los datos se conservan al retroceder

Cada pantalla guarda un borrador de sus campos en la tabla `proceso_datos`
(clave: `nro_tramite` + `flujo` + `proceso`). Al avanzar con "Siguiente" se
guarda el formulario completo; al pulsar "Anterior" se guardan además los
cambios que aún no se habían enviado. Al volver a abrir la pantalla, los
campos (textos, radios, selects y textareas) aparecen con el último valor.
Los archivos PDF no se repoblan por seguridad del navegador, pero los ya
subidos siguen visibles en la lista de documentos. Los borradores se
eliminan cuando el trámite finaliza.

## Usuarios de prueba (clave `12345`)
- juan.perez@example.com (postulante)
- maria.gomez@example.com (kardex)
- carlos.lopez@example.com (tutor)

## Salidas (Mis trámites)
`salidas.php`: estado de cada trámite, historial con observaciones y documentos. El postulante ve sus trámites; los demás roles ven los que ya atendieron.

## Historial
`historial.php` (enlace **Historial** del navbar): tabla completa de `historial`
(id, trámite, flujo, proceso, pantalla, rol, usuario, fechas y observación).
Los encabezados **ID** y **Fecha de inicio** ordenan ascendente/descendente.
Sin filtros de búsqueda.
