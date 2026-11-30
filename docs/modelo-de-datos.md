# Modelo de datos (actualizado en la versión 2)

Base de datos relacional **MySQL/MariaDB** (motor InnoDB). Se eligió relacional porque los datos tienen relaciones claras y el stock requiere **transacciones**. Los cambios respecto de la Entrega 2 están en `cambios-de-diseno.md`.

## Diagrama entidad-relación

```mermaid
erDiagram
  USUARIOS ||--o{ PRESTAMOS : "registra retiro"
  USUARIOS ||--o{ DEVOLUCIONES : "recibe devolución"
  HERRAMIENTAS ||--o{ PRESTAMOS : "se presta en"
  PRESTAMOS ||--o{ DEVOLUCIONES : "se devuelve en"
  PRESTAMOS ||--o{ NOTIFICACIONES : "genera"

  USUARIOS {
    int id PK
    varchar nombre
    varchar usuario UK
    varchar password_hash
    enum rol "director | encargado"
    enum turno "mañana | tarde | vespertino"
    time hora_ingreso
    time hora_salida
    bool activo
  }
  HERRAMIENTAS {
    int id PK
    varchar codigo UK
    varchar nombre
    varchar categoria
    varchar ubicacion
    int stock_total
    int stock_minimo
    int stock_disponible
    varchar descripcion
    bool activa
  }
  PRESTAMOS {
    int id PK
    int herramienta_id FK
    int cantidad
    varchar nombre
    varchar apellido
    enum tipo_persona "alumno | profesor"
    varchar curso "solo alumnos"
    int encargado_retiro_id FK
    datetime fecha_retiro
  }
  DEVOLUCIONES {
    int id PK
    int prestamo_id FK
    int cantidad
    int encargado_id FK
    datetime fecha_devolucion
  }
  NOTIFICACIONES {
    int id PK
    int prestamo_id FK
    enum tipo "retiro | devolucion | no_devuelta"
    enum estado "enviada | fallida | pendiente"
    varchar mensaje "texto exacto del aviso"
    varchar detalle_error
    int intentos
    datetime fecha
  }

  TELEGRAM_CONVERSACIONES {
    varchar chat_id PK
    enum tipo "retiros | devoluciones"
    varchar filtros
    int offset_lista
  }
```

## Tablas

- **usuarios:** cuentas del sistema. La contraseña se guarda con `password_hash`. `activo` permite dar de baja sin perder historial.
- **herramientas:** inventario. `stock_disponible` se guarda (lectura rápida) y se protege con una transacción y un `CHECK (stock_disponible >= 0 AND stock_disponible <= stock_total)`. `activa = 0` es una baja lógica.
- **prestamos:** un registro por retiro. Guarda quién retira (nombre, apellido, tipo y curso).
- **devoluciones:** un registro por devolución. Un préstamo puede tener varias (devoluciones parciales). Lo **pendiente** de un préstamo se calcula como `cantidad − SUM(devoluciones.cantidad)`.
- **notificaciones** *(V3)*: un registro por aviso de Telegram. `estado` es `enviada`, `fallida` (se intentó y Telegram no respondió o rechazó el mensaje) o `pendiente` (todavía no se pudo intentar, por ejemplo porque falta configurar el `.env`). `mensaje` guarda el texto exacto para reenviarlo igual; `detalle_error` guarda el motivo; `intentos` cuenta los envíos reales.
- **telegram_conversaciones** *(V3)*: una fila por chat del bot de consultas. Guarda qué lista está viendo (`retiros` o `devoluciones`), los filtros y la página, para poder seguir la conversación. No se relaciona con las demás tablas.
- Los reportes *(V4)* se calculan en el momento a partir de `prestamos` y `devoluciones`; no agregan tablas ni guardan estadísticas duplicadas. El porcentaje de devolución se calcula como unidades devueltas divididas por unidades retiradas.
- Las alertas *(V4)* son los préstamos cuyo saldo pendiente es mayor que cero. No dependen de un umbral de horas y solo se muestran en pantalla.

## Reglas de integridad

- `stock_disponible` nunca es menor que 0 ni mayor que `stock_total`.
- Retiro y devolución son **transacciones**: la fila de la herramienta se bloquea (`SELECT ... FOR UPDATE`), se guarda el movimiento y se actualiza el stock, todo junto o nada.
- No se puede devolver más que lo pendiente ni devolver antes del retiro.
- No se puede eliminar una herramienta con unidades prestadas; la baja es lógica.
- Si la persona es alumno, el curso es obligatorio (validado en el servidor).

## Índices

Además de las claves primarias y los `UNIQUE` (`usuarios.usuario`, `herramientas.codigo`):
`idx_prestamos_fecha_retiro` y `idx_devoluciones_fecha` ayudan a consultar los historiales por período; las claves foráneas de `prestamo_id` permiten calcular devoluciones y saldos pendientes. `idx_notificaciones_estado` ayuda a encontrar avisos pendientes o fallidos.

## Normalización

1FN: valores atómicos. 2FN: claves primarias simples. 3FN: los datos de la herramienta y del encargado están una sola vez y se referencian por clave foránea.
Excepciones conscientes: (1) nombre, apellido y curso de quien retira van en `prestamos` (no hay padrón de alumnos); (2) se guarda `stock_disponible` aunque podría calcularse, para leerlo rápido, protegido por transacción y `CHECK`.
