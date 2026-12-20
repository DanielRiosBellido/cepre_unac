# Plataforma Virtual CEPRE-UNAC

Aplicación web monolítica para la gestión integral de un Centro Preuniversitario (**CEPRE-UNAC**), diseñada para digitalizar el ciclo académico completo: desde la preinscripción pública en línea y la asignación automatizada de secciones, hasta el aula virtual semanal, control de asistencia por QR/GPS, evaluaciones sumativas con cuadro de mérito por bloques académicos, carné digital imprimible y mensajería transaccional asíncrona vía SMTP.

---

## Características Principales

- **Arquitectura multi-rol con control de acceso estricto:** separación de flujos para **Administrador**, **Docente**, **Estudiante** y **Portal Público de Preinscripción**.
- **Seguridad y sesiones:** autenticación mediante código permanente de usuario, contraseñas con `password_hash()`, control de sesión única (bloqueo de sesiones simultáneas por `session_token`), cambio obligatorio de clave inicial, recuperación de contraseña mediante tokens SHA-256 de un solo uso con expiración, protección CSRF, limitación de tasa (`Throttler`) y entrega controlada de archivos privados fuera de `public/`.
- **Interfaz responsiva mobile-first:** diseño limpio en modo claro sobre Bootstrap 5.3 con navegación adaptable, barra inferior móvil, paleta de comandos (`Ctrl+K`) para administración y vistas listas para impresión (`@media print`).
- **Migraciones SQL incrementales y reproducibles:** ejecutor CLI propio (`app/Database/aplicar_migraciones.php`) que aplica migraciones idempotentes ordenadas y lleva control de historial en base de datos.

---

## Módulos por Rol

### Portal Público y Autenticación
- **Preinscripción en línea (`/inscripcion`):** formulario guiado con oferta académica cerrada (ciclo, grupo, sede, modalidad, turno y cuotas no editables), validación de documento de identidad y datos del apoderado para menores de edad, carga privada opcional de fotografía 3:4 y documento de discapacidad, y comprobante de pago.
- **Seguimiento y constancia (`/inscripcion/estado`):** consulta del estado de la solicitud, reporte posterior de comprobantes de pago (cuota 1 o cuota 2) y constancia imprimible.
- **Acceso y recuperación:** inicio de sesión por código permanente, cambio obligatorio o voluntario de contraseña y restablecimiento seguro por correo sin enumeración de cuentas.

### Administrador
- **Panel operativo y búsqueda rápida (`Ctrl+K`):** indicadores del ciclo activo, alertas operativas (preinscripciones pendientes, contingencias docentes) y búsqueda instantánea de estudiantes, docentes y módulos.
- **Ciclos, grupos y oferta académica:** creación y activación de ciclos y grupos, control de semana vigente, apertura/cierre de matrículas con ventana de fechas, y administración de sedes, carreras habilitadas y ofertas de matrícula con cuotas.
- **Bandeja de preinscripciones:** revisión privada de comprobantes y documentos adjuntos, validación por cuotas, observaciones/rechazos y aprobación transaccional individual o por lote con generación automática de credenciales.
- **Aulas, horarios y aforo:** gestión de secciones y salones físicos, asignación de plana docente por curso, carga/autogeneración de horarios semanales, mapa de aforo en vivo por sede/turno y generación de códigos QR imprimibles por sección.
- **Estudiantes y carnés CR80:** matrícula individual e importación masiva CSV con auto-asignación de sección bajo bloqueo transaccional, edición integral en pestañas (datos personales, foto 3:4 con recorte en Canvas y verificación, datos académicos y apoderado), emisión de carnés individuales y lotes imprimibles en A4.
- **Docentes y contingencia académica:** registro y administración de docentes, estados operativos (`activo`, `licencia`, `inactivo`) y flujo de suplencia o reasignación trazable de bloques horarios sin alterar asistencias ni materiales previos.
- **Evaluaciones sumativas y cuadro de mérito:** configuración de exámenes ponderados, registro de resultados por área curricular y cálculo automático de puntajes y orden de mérito por bloques académicos y vacantes.
- **Comunicación y supervisión:** comunicados globales, repositorio institucional de exámenes, moderación de foros y monitor de cola de correos SMTP.

### Docente
- **Dashboard operativo:** resumen de cursos asignados, horario semanal interactivo y accesos rápidos a sus secciones.
- **Gestión de aula virtual:** publicación unificada de contenido semanal por curso y modalidad (descripción, enlace de clase grabada y múltiples materiales descargables).
- **Control de asistencia en vivo:** registro por QR con validación geográfica (GPS), PIN temporal de corta duración o toma manual de asistencia.
- **Foro académico y evaluaciones:** resolución de dudas semanales con marcación de solución oficial, moderación y administración de evaluaciones en línea.

### Estudiante
- **Dashboard y horario semanal:** vista de cursos activos, comunicados institucionales y agenda semanal adaptable a móvil.
- **Aula virtual progresiva:** acceso a materiales semanales desbloqueados según el avance del grupo, seguimiento de descargas y participación en foros colaborativos.
- **Asistencia y evaluaciones:** marcado rápido por QR/GPS o PIN y rendición de evaluaciones en línea.
- **Notas sumativas y simulador de ingreso:** historial de evaluaciones sumativas y simulador interactivo de puntaje por carrera y modalidad (CEPRE / Admisión General) contrastado con cortes históricos referenciales.
- **Perfil autogestionado y carné digital:** actualización de datos de contacto y fotografía 3:4, cambio de correo electrónico en dos pasos mediante código OTP de 6 dígitos con vigencia limitada, y carné universitario CR80 con código de barras Code 128B generado en SVG nativo (PHP puro).

---

## Stack Tecnológico

| Capa | Tecnologías |
| :--- | :--- |
| **Backend** | PHP `8.2+`, CodeIgniter `4.7` (MVC, Query Builder, Filters, CSRF, Throttler) |
| **Base de Datos** | MySQL / MariaDB (`MySQLi`, `utf8mb4_unicode_ci`) |
| **Frontend** | HTML5, Bootstrap `5.3`, Bootstrap Icons, Chart.js `4.4`, QRCode.js, JavaScript vanilla, CSS personalizado |
| **Utilidades Propias** | Generador SVG de códigos de barras Code 128B, servicio de archivos privados, cola persistente SMTP, ejecutor de migraciones SQL |
| **Despliegue / CI** | Apache (`mod_rewrite`), Cron CLI para worker de correos |

---

## Cola de Correos SMTP

El envío de correos transaccionales (bienvenida, rematrícula, recuperación de contraseña, verificación OTP de cambio de correo y notificaciones de preinscripción) se gestiona de forma desacoplada a través de la tabla `cola_correos` y el servicio `ColaCorreoService`:

- **Persistencia y reintentos:** cada correo se encola con estado (`pendiente`, `enviando`, `enviado`, `fallido`), contador de intentos y programación de reintentos progresivos.
- **Privacidad de credenciales:** una vez confirmado el envío exitoso, el sistema oculta automáticamente claves temporales y códigos OTP almacenados en el registro histórico de la cola.
- **Despacho por worker CLI / Cron:** ejecuta el procesador en segundo plano mediante consola o tarea programada:

```bash
php app/Database/procesar_cola_correos.php --limit=20
```

Ejemplo de tarea cron (cada 5 minutos):

```cron
*/5 * * * * php /ruta/al/proyecto/app/Database/procesar_cola_correos.php --limit=20 >> /ruta/a/logs/cola_correos.log 2>&1
```

Las credenciales SMTP (`email.protocol`, `email.SMTPHost`, `email.SMTPUser`, `email.SMTPPass`, `email.SMTPPort`, `email.SMTPCrypto`) se configuran únicamente en `.env` (nunca en el código fuente).

---

## Estructura del Proyecto

```text
CEPRE_UNAC/
├── app/
│   ├── Config/          # Configuración de rutas, filtros, seguridad, BD y correo
│   ├── Controllers/     # Auth, Preinscripción pública, Admin/, Docente/ y Estudiante/
│   ├── Database/        # Esquema, scripts CLI (migraciones y worker SMTP) y migraciones/
│   ├── Filters/         # Control de roles y cambio obligatorio de contraseña
│   ├── Libraries/       # Servicios de dominio (mérito, secciones, correo, barcode SVG, archivos privados)
│   ├── Models/          # Modelos CodeIgniter 4
│   └── Views/           # Vistas por rol, portal público y parciales reutilizables
├── public/              # DocumentRoot del servidor web (index.php, .htaccess, assets/)
├── writable/            # Caché, sesiones, logs y almacenamiento privado de archivos subidos
├── .env.example         # Plantilla de variables de entorno (BD, app y SMTP)
└── composer.json        # Metadatos y requisitos PHP
```

---

## Guía Rápida de Instalación

### Requisitos
- PHP `8.2` o superior con extensiones `intl`, `mbstring`, `mysqli`, `fileinfo` y `gd`.
- MySQL `8.0+` o MariaDB `10.4+`.
- Servidor web Apache con `mod_rewrite` habilitado (o servidor embebido de PHP para desarrollo).

### Pasos

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/DanielRiosBellido/cepre_unac.git
   cd cepre_unac
   ```

2. **Configurar el entorno a partir de `.env.example`:**
   ```bash
   cp .env.example .env
   ```
   Edita `.env` con tus parámetros locales o de servidor:
   - `CI_ENVIRONMENT` (`development` en local / `production` en servidor)
   - `app.baseURL` (incluyendo la barra final `/`)
   - `database.default.*` (host, base de datos, usuario y contraseña)
   - Variables `email.*` si deseas habilitar el despacho real por SMTP

3. **Crear la base de datos e importar el esquema inicial:**
   - Crea una base de datos vacía con intercalación `utf8mb4_unicode_ci`.
   - Importa el esquema base en tu servidor MySQL/MariaDB y ejecuta las migraciones incrementales:
     ```bash
     php app/Database/aplicar_migraciones.php --no-backup
     ```

4. **Verificar permisos y DocumentRoot:**
   - Asegúrate de que la carpeta `writable/` tenga permisos de escritura para PHP.
   - Apunta el *DocumentRoot* del servidor web a la carpeta `public/` (en local también puedes iniciar el servidor de pruebas con `php spark serve`).

5. **Procesar la cola de correos (opcional en desarrollo / recomendado en producción):**
   ```bash
   php app/Database/procesar_cola_correos.php --limit=20
   ```

---

## Licencia

Este proyecto se distribuye bajo los términos indicados en el archivo [LICENSE](LICENSE).
