# workflow_titulacion

Sistema de workflow para el proceso de titulación (PHP + MySQL/MariaDB + Bootstrap 5).

## Instalación
1. Copia la carpeta en `htdocs` (XAMPP).
2. Importa `titulacion.sql` en phpMyAdmin (crea las tablas y los datos de prueba).
   > `bd.sql` es una versión antigua del esquema; la vigente es `titulacion.sql`.
3. Abre `http://localhost/workflow_titulacion/`.
4. La carpeta `uploads/` guarda los PDF; debe tener permiso de escritura.

## Tramo inicial del flujo f1 (pantallas en `procesos/`)
| Proceso | Pantalla | Archivo | Rol |
|---|---|---|---|
| P1 | Registro | `procesos/registro.php` | Postulante |
| P2 | Verificación | `procesos/verificacion.php` | Kardex |
| P3 | Cumple requisitos (condicional) | `procesos/cumple_requisitos.php` | Kardex |
| P4 | Subsanación | `procesos/subsanacion.php` | Postulante |

Recorrido: P1 → P2 → P3 → (sí) P5 / (no) P4 → P2.

## Usuarios de prueba (clave `12345`)
- juan.perez@example.com (postulante)
- maria.gomez@example.com (kardex)
- carlos.lopez@example.com (tutor)

## Salidas (Mis trámites)
`salidas.php`: estado de cada trámite, historial con observaciones y documentos. El postulante ve sus trámites; los demás roles ven los que ya atendieron.
