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
- Historial de retiros y de devoluciones con filtros de búsqueda.
- **Menú A:** aviso por Telegram al director en cada retiro y devolución.
- **Menú B:** reportes y gráficos de las herramientas más solicitadas.

## Tecnologías

PHP 8 · MySQL (PDO) · Bootstrap 5 · JavaScript (AJAX con `fetch`) · Chart.js · API de Telegram Bot · PHPUnit.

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

Disponible desde la versión 3.

1. En Telegram, hablar con **@BotFather**, enviar `/newbot` y seguir los pasos. Guardar el **token** que entrega.
2. El director le escribe cualquier mensaje al bot nuevo.
3. Abrir `https://api.telegram.org/bot<TOKEN>/getUpdates` y copiar el número `id` dentro de `chat`.
4. Completar en `.env`:
   ```
   TELEGRAM_BOT_TOKEN=el_token_del_bot
   TELEGRAM_CHAT_ID=el_numero_de_chat
   ```

Si Telegram no responde, el retiro o la devolución se guardan igual y el aviso queda registrado como fallido para reintentarlo.

> **Seguridad:** el archivo `.env` contiene claves y **nunca se sube a GitHub** (está en `.gitignore`).

## Estructura del proyecto

```
sistema-herramientas-escuela/
├── config/        Lectura del archivo .env
├── includes/      Conexión a la base, sesiones, permisos, encabezado y pie
├── database/      schema.sql (tablas) y seed.sql (datos de prueba)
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
- `uso-de-ia.md`: uso de herramientas de IA en el proyecto

## Ejecutar las pruebas automatizadas

Disponible desde la versión 5. Con Composer instalado: `composer install` y luego `vendor/bin/phpunit`.

## Estado del proyecto

| Versión | Contenido | Estado |
|---|---|---|
| V1 | Base, login con dos roles, herramientas y stock | Hecha |
| V2 | Nuevo diseño, inventario, encargados, retiros y devoluciones | Hecha |
| V3 | Historiales y notificaciones por Telegram | Pendiente |
| V4 | Reportes y alertas de no devueltas | Pendiente |
| V5 | Pruebas, manual de usuario y cierre | Pendiente |
