# Sistema de herramientas — E.E.S.T. Nº 1 (Santa Teresita)

Sistema web para controlar el stock y los préstamos de herramientas del pañol de la escuela. Resuelve la falta de información sobre cuántas herramientas hay y quién tiene cada una.

**Materia:** Proyecto, diseño e implementación de sistemas computacionales — **Docente:** Gastón Ferreyra

## Integrantes y responsabilidades

| Integrante | Módulos a cargo |
|---|---|
| Eric Roth | Login y roles, gestión de encargados, notificaciones por Telegram (Menú A), arquitectura y pantallas |
| Joaquín Ferreira | Herramientas e inventario, retiros y devoluciones, reportes y estadísticas (Menú B), pruebas automatizadas |

Los dos conocen y pueden explicar todo el proyecto.

## Qué hace

- Inicio de sesión con dos roles: **director** y **encargado de herramientas**.
- El director da de alta encargados (nombre, usuario, contraseña, turno y horario).
- Alta, edición y baja de herramientas, con control de stock.
- Registro de retiros y devoluciones (con la persona que retira: alumno o profesor y curso).
- El stock baja al retirar y sube al devolver.
- Historial de retiros y de devoluciones con filtros de búsqueda (persona, herramienta o número de registro, fechas, tipo de persona y estado).
- **Menú A:** los avisos de Telegram de retiros y devoluciones quedan pendientes. El director o un encargado puede enviarlos desde **Historial → Avisos de Telegram**.
- **Menú B:** reportes para el director con herramientas más solicitadas por alumnos y docentes, porcentajes de devolución por herramienta y tipo de persona. El resumen general también muestra una alerta visual de préstamos con unidades pendientes; no usa umbral horario ni envía Telegram automáticamente.

## Tecnologías

PHP 8 · MySQL (PDO) · Bootstrap 5 · JavaScript (AJAX con `fetch`) · Chart.js · API de Telegram Bot · pruebas automáticas con un script PHP propio (`tests/run.php`).

## Requisitos

- [XAMPP](https://www.apachefriends.org) con PHP 8 o superior (Apache y MySQL).
- Un navegador actualizado.

## Instalación paso a paso

1. **Descargar el proyecto.** En GitHub: botón verde *Code → Download ZIP*, o clonar `sistema-herramientas-escuela`.
2. **Copiarlo a XAMPP.** Descomprimir y colocar la carpeta como `C:\xampp\htdocs\sistema-herramientas-escuela`.
3. **Iniciar XAMPP.** En el panel de control, activar **Apache** y **MySQL** (botón *Start*).
4. **Crear la base de datos.**
   1. Abrir `http://localhost/phpmyadmin`.
   2. Pestaña **Importar** → elegir `database/schema.sql` → **Importar**. (Este script borra y recrea las tablas: sirve también para reiniciar.)
5. **Cargar los datos de prueba.** En phpMyAdmin, elegir la base `herramientas_eest1` → pestaña **Importar** → elegir `database/seed.sql` → **Importar** (una sola vez).
   > **¿Ya tenías instalada la V2 y no querés perder los datos?** En lugar de `schema.sql`, importá solo `database/migracion-v3.sql`: agrega la tabla `notificaciones` sin borrar nada.
6. **Configurar el archivo `.env`.** Copiar `.env.example`, pegarlo en la misma carpeta y renombrarlo a `.env`. En XAMPP los valores por defecto sirven sin cambios:
   ```
   DB_HOST=localhost
   DB_NAME=herramientas_eest1
   DB_USER=root
   DB_PASS=
   ```
7. **Abrir el sistema:** `http://localhost/sistema-herramientas-escuela/public/login.php`

### Usuarios de prueba

| Rol | Usuario | Contraseña |
|---|---|---|
| Director | `director` | `Director123` |
| Encargado (mañana) | `mlopez` | `Encargado123` |
| Encargado (tarde) | `cmendez` | `Encargado123` |
| Encargado (vespertino) | `dsuarez` | `Encargado123` |

Cambiar estas contraseñas antes de usar el sistema en la escuela.

## Configurar las notificaciones de Telegram (Menú A)

1. En Telegram, hablar con **@BotFather**, enviar `/newbot` y seguir los pasos. Guardar el **token** que entrega.
2. El director le escribe cualquier mensaje al bot nuevo (el bot no puede escribirle a quien no lo inició).
3. Abrir `https://api.telegram.org/bot<TOKEN>/getUpdates` en el navegador y copiar el número `id` dentro de `chat`.
4. Completar en `.env`:
   ```
   TELEGRAM_BOT_TOKEN=el_token_del_bot
   TELEGRAM_CHAT_ID=el_numero_de_chat
   ```
5. Ingresar como director o encargado → **Historial → Avisos de Telegram** → **Enviar mensaje de prueba**. Si llega el mensaje al celular, está todo listo.
6. Para que el bot responda consultas sin tener una URL pública, abrir PowerShell en la carpeta del proyecto y dejar corriendo:
   ```powershell
   cd "C:\xampp\htdocs\sistemas computacionales\sistema-herramientas-escuela"
& "C:\xampp\php\php.exe" .\poller_telegram.php
   ```

Cada retiro y devolución genera un aviso que queda registrado en la tabla `notificaciones` con su estado:

| Estado | Significa |
|---|---|
| Enviada | Telegram confirmó la entrega. |
| Fallida | Se intentó y Telegram no respondió a tiempo o rechazó el mensaje. Se ve el motivo. |
| Pendiente | Todavía no se solicitó el envío manual o falta completar el `.env`. |

El registro de un retiro o devolución **no envía mensajes ni espera a Telegram**. El director o un encargado puede enviar avisos individualmente o en lote desde **Historial → Avisos de Telegram**.

**Problema frecuente en XAMPP:** si el mensaje de prueba falla con `SSL certificate problem`, PHP no encuentra los certificados. Solución recomendada: descargar `cacert.pem` desde curl.se/docs/caextract.html, guardarlo (por ejemplo en `C:\xampp\php\extras\ssl\cacert.pem`) y en `php.ini` poner `curl.cainfo="C:\xampp\php\extras\ssl\cacert.pem"`; reiniciar Apache. Solo para probar en una computadora local se puede poner `TELEGRAM_VERIFICAR_SSL=0` en el `.env`.

> **Seguridad:** el archivo `.env` contiene claves y **nunca se sube a GitHub** (está en `.gitignore`).

### Consultar retiros y devoluciones desde Telegram

1. Importá `database/migracion-v3.sql` si ya tenías instalada la V3, o instalá desde `database/schema.sql`.
2. Activá el webhook con una URL pública HTTPS:
   `https://api.telegram.org/bot<TOKEN>/setWebhook?url=https://TU-SITIO/public/api/telegram-webhook.php&secret_token=CLAVE_SECRETA`
3. Opcionalmente agregá a `.env`:
   ```
   TELEGRAM_WEBHOOK_SECRET=CLAVE_SECRETA
   ```
4. Escribí cualquier mensaje al bot. Elegí **Devoluciones** o **Retiros**, y luego **Toda la lista** o **Buscar por filtros**.

Ejemplos de búsqueda: `Matias`, `nombre:Matias`, `herramienta:taladro`, `codigo:HER-001`, `registro:PRE-001`, `persona:alumno`, `curso:3A`, `estado:parcial`, `desde:2026-01-01`, `hasta:2026-11-30` y `encargado:Maria`. Los filtros pueden combinarse con `|`.

En XAMPP, mientras no tengas una URL HTTPS pública, dejá abierto el poller:

```powershell
C:\xampp\php\php.exe poller_telegram.php
```

No cierres esa consola. Al instalar el sistema nuevo, importá `database/migracion-v3.sql` para crear `telegram_conversaciones`.

Para permitir un grupo de Telegram, configurá:

```text
TELEGRAM_ALLOWED_CHAT_IDS=-5331128644
```

Podés separar varios chats con comas. El bot debe estar agregado al grupo y recibir permisos para leer mensajes. Un grupo de WhatsApp no puede comunicarse con este bot de Telegram.

Si el bot puede responder pruebas pero no escucha los mensajes normales del grupo:

1. Abrí `@BotFather`.
2. Enviá `/setprivacy`.
3. Elegí `FerreyiraBot`.
4. Elegí `Disable`.
5. Quitá y agregá nuevamente el bot al grupo.
6. En Telegram, desde el grupo, enviá `/start`.

## Estructura del proyecto

```
sistema-herramientas-escuela/
├── config/        Lectura del archivo .env
├── includes/      Conexión a la base, sesiones, permisos, encabezado y pie
├── database/      schema.sql (tablas), seed.sql (datos de prueba) y migracion-v3.sql
├── public/        Pantallas y recursos accesibles desde el navegador
│   ├── api/       Servicios JSON que usa AJAX
│   └── assets/    css, js e imágenes
├── docs/          Documentación de cada etapa
├── tests/         Pruebas automatizadas
├── .env.example   Modelo de configuración
└── README.md
```

## Documentación (`/docs`)

- `casos-de-uso.md`, `modelo-de-datos.md`, `tecnologias.md`, `metodologia.md`
- `cambios-de-diseno.md`: diferencias entre el diseño original y el sistema final
- `plan-de-pruebas.md`: pruebas automáticas y manuales, con resultado esperado y obtenido
- `manual-de-usuario.md`: cómo usar el sistema como director y como encargado
- `uso-de-ia.md`: uso de herramientas de IA en el proyecto
- `retrospectiva.md`: qué salió bien, qué salió mal y qué haríamos distinto

## Ejecutar las pruebas automatizadas

No hace falta instalar nada: alcanza con el PHP de XAMPP. Desde PowerShell, dentro de la carpeta del proyecto:

```powershell
C:\xampp\php\php.exe tests\run.php
```

Si todo está bien, el último renglón dice `Resultado: 18 de 18 pruebas pasaron.`; si alguna falla, se muestra cuál y qué se esperaba. Las pruebas no usan la base de datos ni internet: verifican formatos de ID, estado del stock y de los préstamos, validación de fechas, armado de los avisos de Telegram, filtros del bot y reglas del diseño en el código (transacciones, `CHECK` de stock, contraseñas con hash). Los casos completos, incluidas las pruebas manuales en el navegador, están en `docs/plan-de-pruebas.md`.

## Estado del proyecto

| Versión | Contenido | Estado |
|---|---|---|
| V1 | Base, login con dos roles, herramientas y stock | Hecha |
| V2 | Nuevo diseño, inventario, encargados, retiros y devoluciones | Hecha |
| V3 | Historiales con filtros y notificaciones por Telegram | Hecha |
| V4 | Reportes y alertas de no devueltas | Hecha |
| V5 | Pruebas automáticas, plan de pruebas, manual de usuario, uso de IA y retrospectiva | Hecha |
