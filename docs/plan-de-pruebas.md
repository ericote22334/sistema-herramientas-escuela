# Plan de pruebas

Este plan reúne todas las pruebas del sistema: las **automáticas** (se ejecutan con un comando) y las **manuales** (se hacen en el navegador con XAMPP). La columna *Resultado obtenido* se completa al ejecutarlas; el resultado esperado sale de las reglas de `casos-de-uso.md` y `modelo-de-datos.md`.

**Datos de prueba:** base cargada con `database/schema.sql` + `database/seed.sql`. Usuarios: `director / Director123`, `mlopez / Encargado123`.

## A. Pruebas automáticas

**Cómo se ejecutan** (no necesitan base de datos ni internet, solo el PHP de XAMPP):

```powershell
cd C:\xampp\htdocs\sistema-herramientas-escuela
C:\xampp\php\php.exe tests\run.php
```

Si todo está bien, el último renglón dice `Resultado: 18 de 18 pruebas pasaron.` Si alguna falla, el programa muestra cuál y qué se esperaba.

| ID | Qué verifica | Entrada | Resultado esperado | Resultado obtenido |
|---|---|---|---|---|
| P01 | Formato de IDs | `id_prestamo(142)`, `id_devolucion(96)` | `PRE-0142`, `DEV-0096` | |
| P02 | Estado del stock | disponible 0, 1, 2, 3 con mínimo 2 | Sin stock, Stock bajo, Stock bajo, Disponible | |
| P03 | Estado del préstamo | cantidad 5 con pendiente 5, 2 y 0 | Pendiente, Parcial, Devuelto | |
| P04 | Texto de la persona | alumno de 3ºA / docente | `Matías Pérez · Alumno · 3ºA` / `Ana Gómez · Docente` | |
| P05 | Fecha válida | `2020-03-15` y `09:30` | `2020-03-15 09:30:00` | |
| P06 | Fechas inválidas | futura, 30 de febrero, `15/03/2020`, `24:00`, vacía | Todas rechazadas (`null`) | |
| P07 | Largo con acentos | `Ñandú`, vacío | 5 y 0 | |
| P08 | Aviso de retiro | retiro de 2 taladros de Matías Pérez, 3ºA | Incluye `Retiro PRE-0142`, herramienta, persona y encargado | |
| P09 | Aviso de devolución | devolución de 2 de 2 y de 1 de 2 | `Devolución completa` / `quedan 1 de 2 unidades sin devolver` | |
| P10 | Singular/plural y docente | 1 unidad, retira un profesor | `1 unidad`, `docente` (sin `alumno de`) | |
| P11 | Telegram sin configurar | token o chat id vacíos | No está configurado y no intenta conectarse | |
| P12 | Recorte de errores | texto de 400 letras con tilde | Queda en 250 caracteres | |
| P13 | Filtros del bot | `herramienta:taladro \| curso:3A`, `tipo:alumno`, filtro desconocido | Filtros combinados; el desconocido se ignora | |
| P14 | Fechas del bot | `2026-11-30`, `2026-02-30`, `30/11/2026` | Solo la primera es válida | |
| P15 | Chats autorizados | chat configurado, grupo de la lista, chat ajeno | Solo responden los autorizados | |
| P16 | Transacciones | lectura de `public/api/prestamos.php` | Usa `beginTransaction`, `FOR UPDATE`, `rollBack`, y avisa a Telegram después del `commit` | |
| P17 | CHECK de stock | lectura de `database/schema.sql` | Existe `CHECK (stock_disponible >= 0 AND stock_disponible <= stock_total)` | |
| P18 | Seguridad básica | código de login, encargados y `.gitignore` | `password_hash`, `password_verify` y `.env` ignorado | |

Registro de la última ejecución: fecha ____ / ejecutó ____ / resultado ____

## B. Pruebas manuales (en el navegador)

| ID | Caso | Pasos / entrada | Resultado esperado | Resultado obtenido |
|---|---|---|---|---|
| M01 | Login correcto | `director / Director123` con rol Director | Entra al Resumen general y se ven las 7 secciones del menú | |
| M02 | Login con rol equivocado | `mlopez / Encargado123` eligiendo Director | No ingresa; mensaje de error | |
| M03 | Login con clave incorrecta | `director` con una clave mal escrita | No ingresa; mensaje de error | |
| M04 | Permisos del encargado | Ingresar como `mlopez` y abrir `reportes.php` o `encargados.php` desde la barra de direcciones | El menú no muestra esas secciones y la dirección responde "No tenés permiso" | |
| M05 | Retiro válido | Retiros → Nuevo retiro: alumno, curso 3ºA, un taladro, 1 unidad, fecha y hora de hoy | Se guarda con ID `PRE-xxxx` y el stock disponible baja 1 | |
| M06 | Retiro sin stock | Retirar más unidades que las disponibles | Error "No hay stock suficiente" y el stock no cambia | |
| M07 | Retiro de alumno sin curso | Tipo alumno y curso vacío | Error de validación; no se guarda | |
| M08 | Retiro con fecha futura | Fecha de mañana | Error "no pueden ser futuras"; no se guarda | |
| M09 | Devolución parcial | Préstamo de 3 unidades: devolver 1 | Se guarda `DEV-xxxx`; el préstamo figura "Parcial" y quedan 2 pendientes; el stock sube 1 | |
| M10 | Devolución completa | Devolver las 2 que faltan | El préstamo figura "Devuelto" y desaparece de Devoluciones | |
| M11 | Devolver de más | Devolver más que lo pendiente | Error "Solo quedan N unidades pendientes" | |
| M12 | Devolución anterior al retiro | Fecha anterior a la del retiro | Error "no puede ser anterior al retiro" | |
| M13 | Alta de herramienta | Inventario → Agregar: código nuevo, 5 unidades, mínimo 1 | Aparece en el inventario como "Disponible" | |
| M14 | Código repetido | Agregar otra herramienta con el mismo código | Error; no se duplica | |
| M15 | Eliminar con préstamos pendientes | Eliminar una herramienta que tiene unidades prestadas | Se bloquea con un mensaje | |
| M16 | Baja lógica | Eliminar una herramienta sin préstamos pendientes | Desaparece del inventario, pero sus retiros siguen en el historial | |
| M17 | Stock bajo | Retirar hasta llegar al mínimo / hasta 0 | Estado "Stock bajo" y luego "Sin stock" | |
| M18 | Alta de encargado | Director → Encargados → Nuevo, con clave de 8 o más caracteres | Se crea y puede iniciar sesión | |
| M19 | Clave corta | Alta con clave de menos de 8 caracteres | Error de validación | |
| M20 | Baja de encargado | Desmarcar "Cuenta activa" | Ese usuario ya no puede ingresar; sus registros se conservan | |
| M21 | Historial con filtros | Historial → Retiros: filtrar por persona, fechas y estado; luego **Limpiar** | La lista se reduce según el filtro; Limpiar muestra todo | |
| M22 | Telegram sin configurar | `.env` sin token; registrar un retiro | El retiro se guarda; el aviso queda **Pendiente** con el motivo | |
| M23 | Mensaje de prueba | `.env` completo; Historial → Avisos de Telegram → Enviar mensaje de prueba | Llega el mensaje al celular | |
| M24 | Aviso de un retiro | Enviar el aviso pendiente de M05 | Llega con herramienta, persona y encargado; pasa a **Enviada** | |
| M25 | Telegram caído | Token mal escrito y enviar un aviso | Pasa a **Fallida** con el motivo; el token no aparece en el error | |
| M26 | Reintento | Corregir el `.env` y "Enviar mensajes pendientes y fallidos" | Salen con su texto original y quedan **Enviada** | |
| M27 | Reportes | Director → Reportes | Gráficos de herramientas más solicitadas, devolución por herramienta y por tipo de persona; alerta con préstamos pendientes | |
| M28 | Consulta por el bot | Escribirle al bot: Retiros → Buscar por filtros → `curso:3A` | Responde con la lista filtrada (solo si el chat está autorizado) | |
| M29 | Bot con chat ajeno | Escribirle al bot desde un chat no autorizado | No responde con datos | |
| M30 | Cerrar sesión | Cerrar sesión y volver atrás con el navegador | Vuelve al login; no se ven datos | |

## C. Pendiente de completar al ejecutar

- Completar la columna *Resultado obtenido* de las secciones A y B.
- Si algo falla, anotarlo en `retrospectiva.md` y corregirlo antes de entregar.
