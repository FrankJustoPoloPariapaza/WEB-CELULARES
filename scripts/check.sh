#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose ps
docker compose exec -T drupal vendor/bin/drush status
docker compose exec -T drupal vendor/bin/drush php:eval 'echo "Productos publicados: ".\Drupal::entityQuery("commerce_product")->accessCheck(FALSE)->condition("status", 1)->count()->execute().PHP_EOL;'
echo 'Probando webhook de n8n:'
docker compose exec -T n8n node -e 'fetch("http://127.0.0.1:5678/webhook/alezak-celulares-chat",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({message:"Cómo compro",catalog:[]})}).then(async r=>{console.log(r.status,await r.text());if(!r.ok)process.exit(1)}).catch(e=>{console.error(e);process.exit(1)})'
