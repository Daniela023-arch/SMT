# Transiciones de traspaso

La tabla resume las transiciones permitidas por `TransferenciaService`. Cada cambio conserva estado y fecha; la autorización y los almacenes se validan en servidor dentro del tenant.

| Estado inicial | Acción y actor | Estado final | Efecto de inventario |
|---|---|---|---|
| Sin registro | Encargado autorizado solicita | `solicitada` | Reserva nada; no descuenta stock. |
| `solicitada` | Administrador autoriza | `aprobada` | No mueve stock todavía. |
| `solicitada` | Administrador rechaza | `rechazada` | No mueve stock; conserva motivo. |
| `solicitada` | Solicitante cancela | `cancelada` | No mueve stock. |
| `aprobada` | Almacén de origen despacha | `en_transito` | Descuenta origen y registra movimiento. |
| `aprobada` | Actor autorizado cancela antes de despacho | `cancelada` | Sin cambio de existencias. |
| `en_transito` o `recibida_parcial` | Almacén de destino recibe una parte | `recibida_parcial` | Incrementa destino por la cantidad recibida y registra movimiento. |
| `en_transito` o `recibida_parcial` | Destino recibe lo pendiente | `completada` | Completa el ingreso del destino y registra movimiento. |

No se permite rechazar una transferencia después de que fue aprobada, ni cancelarla después del despacho. La cantidad recibida no puede exceder la cantidad enviada pendiente.
