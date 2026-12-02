# IntegraPapel

Una tiendita web de papelería hecha con ASP.NET Core y C#, HTML, CSS, JavaScript y Bootstrap. El catálogo, los precios en pesos dominicanos, el carrito y la confirmación de pedidos están conectados a una API REST sencilla.

## Para correrlo local

Necesitas el SDK de .NET 10. En la carpeta del proyecto ejecuta:

```bash
dotnet run
```

Abre la dirección local que aparece en la consola. La API y la tienda se sirven desde la misma aplicación.

## Rutas de la API

- `GET /api/health` — comprueba que la aplicación esté arriba.
- `GET /api/products` — lista los productos. Opcionalmente acepta `category` y `search`, por ejemplo `/api/products?category=Cuadernos`.
- `POST /api/orders` — confirma un pedido y devuelve su número de orden.

Ejemplo de cuerpo para crear un pedido:

```json
{
  "customerName": "Ana Pérez",
  "email": "ana@example.com",
  "address": "Santo Domingo, Distrito Nacional",
  "items": [
    { "productId": 1, "quantity": 2 }
  ]
}
```

## Nota de esta demo

Los pedidos se guardan en memoria mientras la aplicación está corriendo; se borran al reiniciarla. El checkout solo confirma pedidos de demostración: no cobra ni procesa pagos reales. Las fotos y fuentes se cargan desde servicios externos.
