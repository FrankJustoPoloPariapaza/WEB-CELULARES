#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
command -v docker >/dev/null || { echo "Instala Docker primero (scripts/install-docker-ubuntu.sh)."; exit 1; }
docker compose version >/dev/null
if [ ! -f .env ]; then
  echo "Dirección de la tienda (http://IP_PUBLICA para prueba, dominio para HTTPS, http://localhost local):"
  read -r -p "STORE_HOST [http://localhost]: " host
  host=${host:-http://localhost}
  case "$host" in *[!A-Za-z0-9.:/-]*) echo "Dirección no válida"; exit 1;; esac
  read -r -p "Correo de administrador [admin@example.invalid]: " email
  email=${email:-admin@example.invalid}
  case "$email" in *[!A-Za-z0-9.@_+-]*) echo "Correo no válido"; exit 1;; esac
  umask 077
  cat > .env <<ENV
STORE_HOST=$host
ADMIN_USER=admin
ADMIN_EMAIL=$email
ADMIN_PASSWORD=$(openssl rand -hex 16)
DB_PASSWORD=$(openssl rand -hex 24)
DB_ROOT_PASSWORD=$(openssl rand -hex 24)
N8N_ENCRYPTION_KEY=$(openssl rand -hex 32)
ENV
  chmod 600 .env
fi
docker compose up -d --build db drupal n8n
echo "Esperando servicios..."
docker compose exec -T drupal bash -lc '
set -e
cd /opt/drupal
if ! vendor/bin/drush status --field=bootstrap 2>/dev/null | grep -qi successful; then
  if [ -f web/sites/default/settings.php ]; then
    echo "Existe settings.php pero Drupal no inicia. Revisa la conexión a la base de datos antes de reintentar."
    exit 1
  fi
  vendor/bin/drush site:install standard --db-url="mysql://drupal:${DB_PASSWORD}@db:3306/drupal" --site-name="ALEZAK Celulares" --account-name="$ADMIN_USER" --account-pass="$ADMIN_PASSWORD" --account-mail="$ADMIN_EMAIL" --site-mail="$ADMIN_EMAIL" -y
fi
vendor/bin/drush en alezak_shop -y
vendor/bin/drush theme:enable alezak -y
if ! grep -q settings-alezak.php web/sites/default/settings.php; then
  chmod u+w web/sites/default/settings.php
  printf "\nrequire_once \"/opt/drupal/project-scripts/settings-alezak.php\";\n" >> web/sites/default/settings.php
  chmod 444 web/sites/default/settings.php
fi
mkdir -p web/sites/default/files
chown -R www-data:www-data web/sites/default/files
vendor/bin/drush php:script /opt/drupal/project-scripts/seed.php
vendor/bin/drush php:script /opt/drupal/web/modules/custom/alezak_shop/scripts/seed-catalogo.php
vendor/bin/drush php:script /opt/drupal/web/modules/custom/alezak_shop/scripts/config-compra.php
vendor/bin/drush en language locale -y
vendor/bin/drush php:script /opt/drupal/web/modules/custom/alezak_shop/scripts/config-idioma.php
if ! vendor/bin/drush locale:import es /opt/drupal/web/modules/custom/alezak_shop/translations/es.po --type=customized --override=all; then
  echo "AVISO: revisar las traducciones de Commerce."
fi
chown -R www-data:www-data web/sites/default/files
vendor/bin/drush cr
'
if [ ! -f .n8n-initialized ]; then
  echo "Importando flujo de n8n..."
  ready=0
  for i in $(seq 1 45); do
    if docker compose exec -T n8n node -e "fetch('http://127.0.0.1:5678/healthz').then(r=>{if(!r.ok)process.exit(1)}).catch(()=>process.exit(1))" >/dev/null 2>&1; then ready=1; break; fi
    sleep 2
  done
  if [ "$ready" = 1 ] && docker compose exec -T n8n n8n import:workflow --input=/workflows/chatbot.json && docker compose exec -T n8n n8n publish:workflow --id=AleZakCelChat001; then
    docker compose restart n8n
    touch .n8n-initialized
  else
    echo "IMPORTANTE: n8n requiere configuración manual. Consulta README.md: crear propietario, importar chatbot.json y publicar."
  fi
fi
docker compose up -d edge
echo "=== Instalación terminada ==="
grep '^STORE_HOST=' .env
echo "Credenciales generadas en .env (archivo privado, no compartir)."
echo "Verifica la tienda y el chatbot con scripts/check.sh."
