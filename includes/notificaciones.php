<?php
// Versión 3: acá se envían los avisos por Telegram al director.
// Por ahora no hace nada, pero retiros y devoluciones ya llaman a esta función.
function notificar_evento(string $tipo, int $prestamoId): void {
    // $tipo: 'retiro' | 'devolucion'
}
