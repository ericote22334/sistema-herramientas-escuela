# Casos de uso — Sistema de herramientas E.E.S.T. Nº 1

## 1. Actores

| Actor | Descripción |
|---|---|
| **Director** | Autoridad de la escuela. Administra encargados, ve reportes y recibe las notificaciones. Puede hacer todo lo que hace el encargado. |
| **Encargado de herramientas** | Persona del pañol. Registra retiros y devoluciones y mantiene el inventario. |
| **Telegram (sistema externo)** | Servicio externo que entrega los avisos al teléfono del director. |

Alumnos y profesores **no usan el sistema**: son datos que el encargado registra al entregar una herramienta.

## 2. Diagrama de casos de uso

```mermaid
flowchart LR
  D([Director])
  E([Encargado])
  T([Telegram])

  subgraph Sistema de herramientas
    CU01(CU-01 Iniciar sesión)
    CU02(CU-02 Cerrar sesión)
    CU03(CU-03 Gestionar encargados)
    CU04(CU-04 Gestionar herramientas)
    CU05(CU-05 Consultar stock)
    CU06(CU-06 Registrar retiro)
    CU07(CU-07 Registrar devolución)
    CU08(CU-08 Consultar historial de retiros)
    CU09(CU-09 Consultar historial de devoluciones)
    CU10(CU-10 Ver reportes y estadísticas)
    CU11(CU-11 Enviar notificación)
    CU12(CU-12 Ver herramientas no devueltas)
    CU13(CU-13 Consultar por Telegram)
  end

  D --- CU01 & CU02 & CU03 & CU04 & CU05 & CU06 & CU07 & CU08 & CU09 & CU10 & CU11 & CU12 & CU13
  E --- CU01 & CU02 & CU04 & CU05 & CU06 & CU07 & CU08 & CU09 & CU11 & CU12 & CU13
  CU06 -. incluye .-> CU11
  CU07 -. incluye .-> CU11
  CU11 --- T
  CU13 --- T
```

**Permisos por rol**

| Caso de uso | Director | Encargado |
|---|:---:|:---:|
| CU-01 / CU-02 Iniciar y cerrar sesión | ✔ | ✔ |
| CU-03 Gestionar encargados | ✔ | ✘ |
| CU-04 Gestionar herramientas (alta y edición) | ✔ | ✔ |
| CU-04 Eliminar herramientas | ✔ | ✔ |
| CU-05 Consultar stock | ✔ | ✔ |
| CU-06 / CU-07 Retiros y devoluciones | ✔ | ✔ |
| CU-08 / CU-09 Historiales | ✔ | ✔ |
| CU-10 Reportes y estadísticas | ✔ | ✘ |
| CU-11 Enviar notificación | ✔ | ✔ |
| CU-12 Herramientas no devueltas | ✔ | ✔ |
| CU-13 Consultar por Telegram | ✔ | ✔ |

## 3. Especificación de los casos de uso principales

### CU-01 Iniciar sesión
- **Actores:** Director, Encargado.
- **Precondición:** el usuario existe y está activo.
- **Flujo principal:** 1) Ingresa usuario y contraseña. 2) El sistema valida los datos. 3) Compara la contraseña con el hash guardado. 4) Crea la sesión y muestra el inicio según el rol.
- **Flujos alternativos:** campos vacíos → mensaje de error; usuario o contraseña incorrectos → mensaje genérico (no dice cuál falló); usuario inactivo → no puede ingresar.
- **Postcondición:** sesión iniciada con su rol.

### CU-03 Gestionar encargados
- **Actor:** Director.
- **Flujo principal:** 1) Abre "Usuarios". 2) Elige alta, edición o baja. 3) Completa nombre, usuario, contraseña, turno y horario. 4) El sistema valida y guarda (la contraseña se guarda con hash).
- **Alternativos:** el usuario ya existe → error; contraseña de menos de 8 caracteres → error; la "baja" desactiva la cuenta (no la borra, para conservar el historial).

### CU-04 Gestionar herramientas
- **Actores:** Director, Encargado.
- **Flujo principal:** 1) Abre "Herramientas". 2) Elige nueva, editar o eliminar. 3) Completa nombre, categoría y cantidad total. 4) El sistema valida y guarda.
- **Alternativos:** no se puede bajar la cantidad total por debajo de las unidades prestadas; no se puede eliminar una herramienta con préstamos pendientes (la baja es lógica: se conserva el historial).

### CU-06 Registrar retiro
- **Actores:** Encargado, Director.
- **Precondición:** sesión iniciada; la herramienta tiene stock disponible.
- **Flujo principal:** 1) Elige la herramienta y la cantidad. 2) Ingresa nombre y apellido de quien retira, si es alumno o profesor y, si es alumno, el curso. 3) El sistema valida. 4) Registra el préstamo con fecha y hora, y **descuenta el stock** (en una transacción). 5) Dispara CU-11 (notificación).
- **Alternativos:** cantidad mayor al stock disponible → error; curso vacío cuando es alumno → error; si falla Telegram, el retiro **igual se guarda** y la notificación queda como "fallida" (o "pendiente" si Telegram no está configurado); el director puede reintentarla desde Historial → Avisos de Telegram.
- **Postcondición:** préstamo abierto y stock disminuido.

### CU-07 Registrar devolución
- **Actores:** Encargado, Director.
- **Precondición:** existe un préstamo abierto.
- **Flujo principal:** 1) Elige el préstamo pendiente. 2) Indica la cantidad que devuelve (puede ser **parcial**) y la fecha y hora. 3) El sistema registra la devolución con el encargado que la recibió y **aumenta el stock**. 4) Dispara CU-11.
- **Alternativos:** el préstamo ya estaba devuelto por completo → error; cantidad mayor a la pendiente → error; devolución anterior al retiro → error; falla Telegram → se guarda igual.

### CU-08 / CU-09 Consultar historiales
- **Flujo principal:** 1) Abre el historial. 2) Filtra por herramienta, persona, curso o rango de fechas. 3) El sistema muestra la lista (sin filtros, se ven los últimos registros).
- **Alternativo:** sin resultados → mensaje "No hay registros".

### CU-10 Ver reportes y estadísticas
- **Actor:** Director.
- **Flujo principal:** 1) Abre "Reportes". 2) El sistema muestra las herramientas más solicitadas por alumnos y docentes, las tasas de devolución por herramienta y la comparación entre ambos tipos de persona.
- **Cálculo:** las tasas usan unidades devueltas ÷ unidades retiradas sobre todo el historial.
- **Fin:** ayuda a comparar el uso y las devoluciones.

### CU-11 Enviar notificación
- **Actores:** Director, Encargado; **actor secundario:** Telegram.
- **Flujo principal:** 1) El sistema arma el mensaje ("La herramienta X fue retirada/devuelta por Y"). 2) El director o el encargado la envía desde "Historial → Avisos de Telegram" al chat configurado mediante la API del bot. 3) Registra el resultado.
- **Alternativos:** la API no responde (timeout) o devuelve error → se registra como "fallida" y se reintenta; el usuario no ve interrumpido su trabajo.

### CU-12 Ver herramientas no devueltas
- **Flujo principal:** desde el resumen general o Reportes, el sistema muestra visualmente los préstamos que todavía tienen unidades pendientes, sin umbral de horas y sin mensajes automáticos.

### CU-13 Consultar retiros y devoluciones por Telegram
- **Actores:** Director, Encargado (desde un chat autorizado); **actor secundario:** Telegram.
- **Precondición:** el bot está encendido (poller o webhook) y el chat figura en el `.env`.
- **Flujo principal:** 1) La persona le escribe al bot. 2) Elige Retiros o Devoluciones. 3) Elige "Toda la lista" o "Buscar por filtros" (por ejemplo `curso:3A | herramienta:taladro`). 4) El bot responde con los resultados de a cinco.
- **Alternativos:** el chat no está autorizado → no se muestran datos; filtro o fecha inválidos → el bot avisa y no busca.
