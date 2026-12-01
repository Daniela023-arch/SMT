# API de consulta del lector de inventario

## Consultar producto por código

`GET /api/establecimientos/{establecimiento}/almacenes/{almacen}/producto?codigo={sku_o_codigo_de_barras}`

La llamada requiere una sesión autenticada. La misma autorización que protege la pantalla de inventario verifica el rol, el tenant, la sucursal, el almacén asignado y el permiso de inventario del gerente. La consulta solo devuelve productos activos asociados al almacén indicado; los productos de otros tenants o almacenes no se revelan.

### Respuesta exitosa

```json
{
  "data": {
    "id": 12,
    "nombre": "Tornillo hexagonal 1/4",
    "sku": "FER-004",
    "categoria": "Tornillería",
    "unidad": "pieza",
    "especificacion": "1/4 pulg.",
    "unidad_empaque": "caja",
    "cantidad_por_empaque": 100,
    "existencia": 25,
    "ubicaciones": ["Rack A-02"],
    "stock_minimo": 10,
    "estado": "Disponible",
    "imagen_url": null
  }
}
```

Si el código no pertenece a un producto activo de ese almacén, responde `404` con un mensaje JSON. Si falta `codigo` o excede 255 caracteres, responde `422`.

### Uso desde la pantalla

El lector del almacén escucha el texto que ingresa el lector USB/Bluetooth y consulta este endpoint con `fetch` cuando termina de escribirse el código. El resultado JSON actualiza el panel sin recargar la pantalla. La sesión se envía como cookie del mismo origen (`credentials: 'same-origin'`).
