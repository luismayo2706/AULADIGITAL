# AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco

Plataforma educativa de acompañamiento académico para la **Profra. Ma. Ada Galeana Bautista** (COBACH Guerrero · Plantel 16 Acapulco, Guerrero). Incluye portal público institucional, registro de alumnos, portal de consulta de avance y panel docente con dashboard, seguimiento por alumno, gestión de materias/metas y exportación a PDF y Excel.

## Acceso local (AppServ)

- URL: `http://localhost/open_code/cobach-ada/`
- Panel docente: `http://localhost/open_code/cobach-ada/login.php`
- Usuario docente: `ada.galeana`
- Contraseña inicial: `gaba1963` (se recomienda cambiarla después de la instalación, ya que fue compartida durante la configuración).

## Requisitos

- AppServ con Apache y MySQL/MariaDB.
- PHP 7.3+ con extensiones: `pdo_mysql`, `mbstring`, `zip`, `gd`.
- MySQL 8 (o compatible) con base de datos `cobach_ada`.

## Instalación / base de datos

1. Crear/confirmar la base de datos y usuario MySQL (ya configurado en este entorno):
   - BD: `cobach_ada` (utf8mb4)
   - Usuario app: `cobach_app` (localhost)
2. Revisar credenciales en `config/database.local.php`.
3. Ejecutar el instalador de esquema y datos iniciales:

```powershell
C:\AppServ\php7\php.exe C:\AppServ\www\open_code\cobach-ada\database\seed.php
```

Opciones:
- `--sin-demo`: instala tablas, cuenta docente y materias/metas sin cargar alumnos de demostración.

El seed crea:
- Tablas: `usuarios`, `materias`, `metas`, `inscripciones`, `avances`, `configuracion`.
- Cuenta docente `ada.galeana`.
- 3 materias y 4 metas por materia (nombres “por definir”, editables desde el panel).
- 12 alumnos de demostración (`es_demo=1`) con avances de ejemplo (solo para visualizar el diseño).

## Funcionalidades

### Portal público
- Inicio institucional (blanco/verde/gris, formato limpio, Arial).
- Materias, profesora, pasos de uso y acceso a registro/login.

### Registro de alumnos
- Campos: apellido paterno, apellido materno, nombre(s), matrícula/número de control, CURP.
- Validación de CURP (estructura + fecha válida) y matrícula.
- Datos normalizados a MAYÚSCULAS.
- Usuario generado automáticamente con formato `nombre.apellido` (se agrega número si ya existe).
- Contraseña definida por el alumno (mínimo 8 caracteres, letra y número).

### Portal del alumno
- Resumen de avance, alcance, estado y evolución.
- Avance por materia y detalle de metas.

### Panel docente
- Dashboard con KPIs y gráficas (evolución avance/alcance, distribución por estado, avance por materia).
- Listado de alumnos con filtros (búsqueda, materia, grupo, estado, orden).
- Ficha individual por alumno.
- Gestión de materias y metas (nombres oficiales, semestre, descripción y metas).
- Reportes exportables en PDF y Excel:
  - General (gráficas + resumen).
  - Alumnos.
  - Metas y alcances.
  - Por materia.
  - Ficha individual de alumno.

## Estructura

```text
cobach-ada/
  admin/                  # Panel docente y exportaciones
  app/                    # Bootstrap, auth, repositorios, gráficas, PDF/XLSX, vistas
  assets/                 # CSS, JS, imágenes/SVG
  config/                 # Configuración local (credenciales)
  database/               # schema.mysql.sql y seed.php
  lib/                    # FPDF (local)
  index.php               # Landing pública
  login.php / registro.php / alumno.php / logout.php
```

## Notas importantes

- Logotipo institucional oficial integrado: `assets/img/logo-cobach-guerrero-web.png` (original en `assets/img/logos/cobach-guerrero-oficial.png`, versión PDF en `assets/img/logos/cobach-guerrero-pdf.jpg`).
- Variante en blanco para fondos verdes/oscuros: `assets/img/logo-cobach-guerrero-blanco.png`.
- Modo claro/oscuro con botón de cambio (persistente en el navegador) y estilos ajustados para conservar legibilidad en ambos modos.
- Los nombres de las 3 materias y sus metas están en “Por definir” y se pueden editar desde **Panel docente > Materias y metas**.
- La carpeta `config/`, `app/`, `database/` y `lib/` se bloquean por `.htaccess`.
- Los reportes PDF usan Arial embebida (FPDF) y formato carta vertical.
- Los alumnos de demostración se marcan como `Demo` en el panel; se pueden eliminar cuando se carguen datos reales.

## Seguridad

- Contraseñas con `password_hash()` / `password_verify()`.
- Sesiones con cookie HttpOnly.
- CSRF en formularios POST.
- Consultas SQL con PDO y sentencias preparadas.
- Sin CDN: estilos, JS y librerías locales.
