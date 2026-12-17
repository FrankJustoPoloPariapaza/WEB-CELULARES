# ALEZAK Celulares

Tienda virtual académica de celulares desarrollada con Drupal Commerce y PHP, desplegable en AWS EC2 mediante Docker. Incluye catálogo de **20 modelos demostrativos**, filtros, favoritos, comparador, compra como invitado, carrito, pedidos, panel de ventas y chatbot integrado con n8n.

> Demostración académica: las imágenes, precios y especificaciones son ilustrativos. Los pagos con tarjetas de crédito y débito son simulados, sin cargo ni solicitud de números de tarjeta. No ingresar datos personales reales en HTTP. No se realizan envíos reales.

## Arquitectura

```mermaid
flowchart LR
  U[Cliente web] -->|HTTP o HTTPS| C[Caddy]
  subgraph EC2[AWS EC2 • Ubuntu • Docker Compose]
    C --> D[Drupal Commerce / PHP / Apache]
    D -->|Consultas y pedidos| DB[(MariaDB)]
    D -->|POST JSON| N[n8n: Webhook y Code]
    N -->|JSON reply| D
  end
  D --> C --> U
```

Drupal administra el catálogo y las ventas. El chatbot de Drupal envía cada consulta y los productos publicados al webhook privado de n8n. Un nodo Code en JavaScript filtra por marca, modelo o presupuesto y devuelve una respuesta JSON. No utiliza un modelo generativo ni requiere una clave de IA.

## Tecnologías

| Componente | Función |
| --- | --- |
| AWS EC2 / Ubuntu 24.04 | Servidor virtual |
| Docker Compose | Servicios aislados, redes y persistencia |
| Drupal 11 / Drupal Commerce 3 | CMS y comercio electrónico |
| PHP 8.3 / Apache | Aplicación y servidor web interno |
| MariaDB 11.4 | Datos de productos, carritos y pedidos |
| n8n | Automatización de consultas |
| Caddy | Proxy inverso y HTTPS con dominio configurado |
| Twig, CSS, JavaScript | Interfaz responsiva e interacciones |

## Estructura del repositorio

```text
ALEZAK-Celulares/
├── compose.yaml
├── Caddyfile
├── setup.sh
├── .env.example
├── .gitignore
├── drupal/
│   ├── Dockerfile
│   ├── module/
│   │   ├── src/Controller/       # Catálogo, chatbot y ventas
│   │   ├── src/Form/             # Formulario de compra
│   │   ├── src/Plugin/           # Pasarela de tarjeta simulada
│   │   ├── templates/            # Catálogo Twig
│   │   ├── translations/         # Traducciones de interfaz
│   │   ├── scripts/              # Datos y configuración del comercio
│   │   └── assets/               # Imágenes ilustrativas
│   └── theme/                    # Tema, CSS y JavaScript
├── n8n/
│   ├── chatbot.json              # Workflow importable
│   └── chat-logic.js             # Reglas del asistente
├── scripts/                      # Instalación, configuración y pruebas
├── tests/                        # Pruebas de lógica del chatbot
└── docs/                         # Documentación y pruebas
```

## Instalación en una instancia nueva

1. En AWS EC2, utiliza Ubuntu Server x86_64 y una instancia con recursos adecuados; para la demo se usó t3.medium con 30 GiB de disco.
2. Configura SSH (TCP 22) exclusivamente desde tu dirección IP. Para la web, habilita TCP 80 y 443. No expongas MariaDB (3306) ni n8n (5678) a Internet.
3. Si aún no tienes Docker instalado, ejecuta:

```bash
bash scripts/install-docker-ubuntu.sh
```

Cierra y vuelve a abrir SSH para aplicar el grupo Docker. Desde la carpeta del proyecto:

```bash
bash setup.sh
```

Introduce la dirección pública en formato `http://IP_PUBLICA` para una prueba académica. Para HTTPS, usa un dominio con DNS que apunte al servidor, e introduce el nombre del dominio sin prefijo HTTP. El script genera un archivo privado `.env` con secretos aleatorios, prepara Drupal, agrega los 20 productos, configura las tarjetas simuladas y las traducciones, y publica el flujo de n8n si el servicio está disponible. En caso de fallo, revisa los mensajes y logs; no borres volúmenes.

**No ejecutes esta instalación encima de la instancia ya operativa solamente para entregar el código.** El repositorio reconstruye el código fuente y la configuración inicial; no es una copia de la base de datos ni un respaldo integral del servidor.

## Acceder a n8n

Desde Windows PowerShell, crea un túnel SSH; no abras el puerto 5678 públicamente.

```powershell
ssh -i "C:\ruta\clave.pem" -N -L 5678:127.0.0.1:5678 ubuntu@IP_PUBLICA
```

Abre `http://localhost:5678`. Si el flujo no se publicó automáticamente, crea la cuenta propietaria, importa `n8n/chatbot.json` desde la interfaz y publica el workflow **ALEZAK | Chatbot catálogo y compras**.

Webhook de producción, interno a la red Docker: `http://n8n:5678/webhook/alezak-celulares-chat`.

## Uso y administración

- Catálogo: `/tienda`.
- Selecciona **Comprar ahora** y completa el formulario con datos ficticios; ejemplo: Ana Pérez, cliente@example.com, DNI 00000000. El producto debe agregarse al carrito.
- Revisa el carrito en `/cart`, modifica cantidades si hace falta y finaliza el pedido con una tarjeta de prueba.
- Panel de ventas: `/admin/alezak/ventas` (requiere permisos de administrador).
- Administración: `/user/login`, `/admin/commerce/products`, `/admin/commerce/orders`.
- El chatbot se abre con el botón Asistente de la tienda. Ejemplos: «Samsung hasta 1500 soles», «Xiaomi», «cómo compro».
- Las credenciales privadas se generan en el archivo `.env` del servidor. Nunca deben publicarse en GitHub.

## Pruebas

```bash
node tests/chat-test.cjs
bash scripts/check.sh
docker compose ps
```

Prueba integrada de compra como invitado, en una instalación en ejecución:

```bash
docker compose exec -T drupal vendor/bin/drush php:script /opt/drupal/web/modules/custom/alezak_shop/scripts/prueba-carrito.php
```

La prueba crea un carrito anónimo aislado, valida la redirección y que aparezcan los datos en el carrito; elimina exclusivamente su borrador de prueba. No realiza pagos. La compra finalizada debe verificarse manualmente y comprobarse en el panel de ventas.

## Seguridad y alcance

La tienda se entrega como demostración académica, no como una plataforma comercial certificada. Para producción son necesarios HTTPS, una pasarela certificada, políticas de privacidad y protección de datos, gestión de inventario y logística, SMTP y pruebas de integración. No se incluyen claves privadas, credenciales, datos de producción, historial de pedidos, exportaciones de MariaDB ni volúmenes Docker. El flujo n8n conserva la lógica que se instaló en el servidor, incluidas algunas respuestas de ayuda sobre el flujo de pago coordinado inicial; se deben adaptar esos textos antes de un uso comercial.

Este código reúne los cambios preparados durante el desarrollo. Se comprobó el catálogo y chatbot en la instancia AWS de la presentación; la instalación limpia consolidada y la última corrección del carrito requieren verificación en el entorno de despliegue. Las imágenes y datos del catálogo se incluyen como ejemplos educativos.

## Referencias

- [Drupal Commerce](https://docs.drupalcommerce.org/)
- [n8n](https://docs.n8n.io/)
- [Docker Compose](https://docs.docker.com/compose/)
- [Amazon EC2](https://docs.aws.amazon.com/ec2/)
