# Pruebas funcionales de ALEZAK

| Prueba | Resultado esperado |
|---|---|
| Catálogo | Visualización de 20 productos e imágenes ilustrativas. |
| Búsqueda y filtros | Se muestran los equipos que coinciden con marca, precio y almacenamiento. |
| Favoritos y comparación | Se guardan favoritos locales y se comparan hasta tres equipos. |
| Modal de compra | Datos ficticios, cantidad, modalidad de entrega y tarjeta de prueba. |
| Confirmación | El artículo se incorpora al carrito real de Commerce. |
| Carrito | Visualización del artículo, cantidad, importe y datos de compra. |
| Checkout | Registro de pedido sin cobrar dinero real. |
| Panel de ventas | Acceso de administrador y consulta de estados, pedidos y modalidad de entrega. |
| Chatbot | Responde a «Samsung hasta 1500 soles» mediante n8n. |
| Persistencia | Los volúmenes sobreviven a reinicios de los contenedores. |

## Comandos

```bash
node tests/chat-test.cjs
bash scripts/check.sh
docker compose exec -T drupal vendor/bin/drush php:script /opt/drupal/web/modules/custom/alezak_shop/scripts/prueba-carrito.php
```

La última prueba requiere una instalación operativa y validada; no realiza el pago final. Realizar el checkout manualmente con datos ficticios y verificar el pedido registrado. No usar tarjetas reales.
