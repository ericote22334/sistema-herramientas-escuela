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
| 8 | Las notificaciones por Telegram y el historial con filtros se incorporaron en la versión 3. | Plan de entregas incrementales. |
| 9 | La tabla `notificaciones` suma las columnas `mensaje` e `intentos` (el diseño solo tenía `id`, `prestamo_id`, `tipo`, `estado`, `detalle_error` y `fecha`). | Para **reintentar** un aviso fallido hay que reenviar exactamente el mismo texto, y `intentos` muestra cuántas veces se probó. Sin `mensaje` habría que reconstruirlo y podría cambiar. |
| 10 | El **Historial** suma una tercera pestaña, "Avisos de Telegram", visible para director y encargado (el diseño tenía solo Retiros y Devoluciones). | Ambos roles pueden ver si cada aviso se envió, por qué falló y reintentarlo. Se evitó agregar una sexta opción al menú lateral para respetar la navegación diseñada. |
| 11 | En el historial, los filtros de fecha arrancan por defecto en "1.º del mes actual → hoy" (como en el mockup) y el botón **Limpiar** quita todos los filtros, incluidas las fechas. | El diseño no definía qué hacía "Limpiar". Así se puede ver todo el historial con un clic. |
| 12 | Los avisos se envían **dentro de la misma petición** del retiro o la devolución, con un timeout de 4 segundos. | Es lo más simple con PHP en XAMPP. Si Telegram no responde, el movimiento ya está guardado y la pantalla espera como máximo 4 segundos extra. |
| 13 | La versión 4 agrega "Reportes" para el director: herramientas más solicitadas por alumnos y docentes, porcentajes de devolución por herramienta y comparación entre ambos tipos de persona. | Permite comparar el uso y la devolución en unidades, usando todo el historial. |
| 14 | Los préstamos con unidades pendientes se muestran como alerta visual en el resumen general y en Reportes, sin umbral de horas ni envío automático por Telegram. | Se pueden identificar devoluciones pendientes sin clasificar como alerta un préstamo según una espera arbitraria. |
