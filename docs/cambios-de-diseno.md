# Cambios de diseño respecto de la Entrega 2

Este archivo registra qué se cambió respecto del diseño entregado y por qué.

| # | Qué cambió | Por qué |
|---|---|---|
| 1 | Se agregó la tabla **`devoluciones`** y se quitaron `fecha_devolucion` y `encargado_devolucion_id` de `prestamos`. | Las pantallas diseñadas permiten **devoluciones parciales** con su propio identificador (DEV-xxxx). Un préstamo puede tener varias devoluciones, así que la fecha de devolución ya no puede ir en una sola columna. |
| 2 | La tabla `herramientas` suma `codigo`, `ubicacion`, `stock_minimo`, `descripcion` y `activa`. | Los formularios de Agregar y Editar herramienta piden esos campos. `activa` permite eliminar sin perder el historial (baja lógica). |
| 3 | La tabla `usuarios` reemplaza `horario` (texto) por `hora_ingreso` y `hora_salida`, y el turno suma "vespertino". | El formulario de encargados pide hora de ingreso y de salida, y el listado muestra el turno vespertino. |
| 4 | **El encargado también puede eliminar herramientas** (en el diseño de casos de uso solo podía el director). | La pantalla "Editar herramienta" del encargado incluye el botón "Eliminar herramienta". Se mantiene el bloqueo si hay préstamos pendientes. |
| 5 | En "Registrar devolución", los datos de la persona (nombre, apellido, tipo, curso) se muestran **solo lectura**, tomados del préstamo elegido. | Evita errores de tipeo y mantiene la trazabilidad: la devolución queda vinculada al préstamo. |
| 6 | La pantalla "Retiros" lista los últimos 20 movimientos y "Devoluciones" lista los préstamos pendientes. | El mapa de navegación tenía esas secciones sin contenido definido. La búsqueda con filtros está en "Historial". |
| 7 | El stock "bajo" se define como `disponible <= stock_minimo`; con 0 unidades se muestra "Sin stock". | El diseño mostraba "Stock bajo" sin definir la regla. |
| 8 | Las notificaciones por Telegram y el historial con filtros se incorporan en la versión 3. | Plan de entregas incrementales. |
