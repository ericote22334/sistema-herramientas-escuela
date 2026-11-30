# Manual de usuario

Sistema de herramientas — E.E.S.T. Nº 1 (Santa Teresita). Sirve para saber cuántas herramientas hay en el pañol y quién tiene cada una.

> **Para completar:** donde dice **[Captura: …]** conviene pegar una imagen de esa pantalla (tecla Windows + Shift + S).

## 1. Quién usa el sistema

| Rol | Qué puede hacer |
|---|---|
| **Encargado de herramientas** | Registrar retiros y devoluciones, mantener el inventario, ver los historiales y enviar avisos de Telegram. |
| **Director** | Todo lo del encargado, y además: dar de alta y de baja encargados y ver los reportes. |

Los alumnos y docentes **no usan el sistema**: el encargado anota sus datos cuando entrega una herramienta.

## 2. Ingresar y salir

1. Abrir `http://localhost/sistema-herramientas-escuela/public/login.php`.
2. Elegir el rol (**Encargado** o **Director**), escribir usuario y contraseña, y tocar **Ingresar**.
3. Para salir, usar **Cerrar sesión** al pie del menú lateral.

**[Captura: pantalla de login]**

Si el rol elegido no corresponde al usuario, o la contraseña es incorrecta, el sistema no deja entrar y muestra un mensaje.

## 3. Cómo se organiza la pantalla

El menú verde de la izquierda tiene estas secciones (Reportes y Encargados aparecen solo para el director):

1. **Resumen general:** indicadores, alerta de herramientas pendientes de devolución, herramientas con stock bajo y actividad del día.
2. **Inventario:** lista de herramientas con su stock.
3. **Retiros:** últimos retiros registrados.
4. **Devoluciones:** préstamos que todavía tienen unidades pendientes.
5. **Historial:** búsqueda con filtros de retiros, devoluciones y avisos de Telegram.
6. **Reportes** *(director)*: gráficos y porcentajes.
7. **Encargados** *(director)*: cuentas del personal.

**[Captura: Resumen general]**

## 4. Tareas del encargado

### 4.1 Registrar un retiro
1. En **Resumen general** tocar **Registrar retiro** (o ir a **Retiros → Nuevo retiro**).
2. Completar nombre y apellido de quien retira, si es **alumno** o **docente** y, si es alumno, el **curso**.
3. Elegir la **herramienta** y la **cantidad**. Fecha y hora vienen con el momento actual; no se aceptan fechas futuras.
4. Tocar el botón de guardar. El sistema muestra el número del registro (por ejemplo `PRE-0142`) y **resta** las unidades del stock.

Si se pide más de lo que hay disponible, el sistema avisa cuántas unidades quedan y no guarda nada.

**[Captura: formulario de retiro]**

### 4.2 Registrar una devolución
1. Ir a **Devoluciones** o tocar **Registrar devolución** en el resumen.
2. En **Buscar préstamo activo**, elegir el préstamo. Los datos de la persona aparecen solos y no se pueden cambiar.
3. Indicar la **cantidad** que devuelve. Puede ser **menos** que lo retirado (devolución parcial): el préstamo queda como **Parcial** hasta que se devuelva todo.
4. Guardar. El sistema genera un número (`DEV-0096`) y **suma** las unidades al stock.

No se puede devolver más de lo pendiente ni con una fecha anterior al retiro.

**[Captura: formulario de devolución]**

### 4.3 Consultar el stock
En **Inventario** se ven código, nombre, ubicación y unidades. Se puede buscar por nombre o código, filtrar por categoría y usar las pestañas por estado. El color indica la situación:

| Color | Significa |
|---|---|
| Verde — Disponible | Hay más unidades que el stock mínimo. |
| Amarillo — Stock bajo | Quedan tantas unidades como el mínimo, o menos. |
| Rojo — Sin stock | No quedan unidades. |

### 4.4 Agregar, editar o eliminar una herramienta
1. En **Inventario**, tocar para agregar una herramienta nueva, o abrir una existente para editarla.
2. Completar nombre, código (no puede repetirse), categoría, unidades totales y stock mínimo. Ubicación y descripción son opcionales.
3. **Eliminar herramienta** no borra el historial: la herramienta deja de verse en el inventario. No se puede eliminar si tiene unidades prestadas, ni bajar el total por debajo de lo prestado.

**[Captura: formulario de herramienta]**

### 4.5 Buscar en el historial
En **Historial** hay tres pestañas: **Retiros**, **Devoluciones** y **Avisos de Telegram**. En las dos primeras se puede filtrar por persona, herramienta o número de registro (`PRE-0142`, `DEV-0096`), fechas, tipo de persona y estado. Tocar **Aplicar filtros** para buscar y **Limpiar** para ver todo. Por defecto las fechas van del 1.º del mes a hoy.

**[Captura: historial con filtros]**

### 4.6 Enviar los avisos de Telegram
Cada retiro o devolución genera un aviso que queda **Pendiente**. Para enviarlos:

1. Ir a **Historial → Avisos de Telegram**.
2. Tocar **Enviar mensajes pendientes y fallidos** (o enviar uno por uno).
3. Revisar el estado de cada aviso:

| Estado | Significa |
|---|---|
| Enviada | Telegram confirmó la entrega. |
| Fallida | Se intentó y Telegram no respondió o rechazó el mensaje; se ve el motivo y se puede reintentar. |
| Pendiente | Todavía no se envió, o falta completar la configuración (`.env`). |

Tocar **Enviar mensaje de prueba** sirve para comprobar que la conexión funciona. Aunque Telegram falle, **el retiro o la devolución ya quedaron guardados**.

**[Captura: avisos de Telegram]**

## 5. Tareas del director

### 5.1 Administrar encargados
En **Encargados** se ve la lista de cuentas. El director puede:
- **Agregar** un encargado: nombre y apellido, usuario, contraseña (mínimo 8 caracteres), turno (mañana, tarde o vespertino) y horas de ingreso y salida.
- **Editar** los datos o cambiar la contraseña.
- **Dar de baja** desmarcando *Cuenta activa*: esa persona ya no puede ingresar, pero sus registros se conservan.

**[Captura: encargados]**

### 5.2 Ver los reportes
En **Reportes** se encuentran:
- **Herramientas pendientes de devolución:** préstamos con unidades que todavía no volvieron. Es una alerta visual; no depende de un horario ni manda mensajes solos.
- **Herramientas más solicitadas** por alumnos y por docentes.
- **Porcentaje de devolución** por herramienta (unidades devueltas ÷ unidades retiradas).
- **Porcentaje de devolución por tipo de persona:** alumnos frente a docentes.

**[Captura: reportes]**

## 6. Consultar desde Telegram (opcional)

Si el bot está encendido y el chat está autorizado, se le puede escribir al bot:
1. Elegir **Retiros** o **Devoluciones**.
2. Elegir **Toda la lista** o **Buscar por filtros**.
3. Los filtros se escriben así: `nombre:Matias`, `herramienta:taladro`, `curso:3A`, `estado:parcial`, `desde:2026-01-01`. Se combinan con `|`, por ejemplo `curso:3A | herramienta:taladro`.

Un chat que no esté autorizado no recibe información.

## 7. Problemas frecuentes

| Qué pasa | Qué hacer |
|---|---|
| "No hay stock suficiente" | Pedir menos unidades o revisar el stock en Inventario. |
| "La fecha y la hora no son válidas" | Usar una fecha que no sea futura y la hora con formato HH:MM. |
| El aviso queda **Pendiente** | Falta completar `TELEGRAM_BOT_TOKEN` y `TELEGRAM_CHAT_ID` en el `.env` (ver README). |
| El aviso queda **Fallida** | Leer el motivo; corregir (internet, token o chat id) y usar **Enviar mensajes pendientes y fallidos**. |
| Mensaje de falta de permiso | La pantalla es solo para el director. |
| "Token inválido, recargá la página" | La sesión venció o la página quedó abierta mucho tiempo: recargar con F5. |
