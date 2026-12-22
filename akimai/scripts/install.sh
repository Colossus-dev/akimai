#!/usr/bin/env bash
# Первая установка AkimAI. Требуется: Docker + Docker Compose v2. Запуск из корня репозитория.
set -euo pipefail
cd "$(dirname "$0")/.."

rand() { openssl rand -base64 "$1" | tr -d '=+/\n' | cut -c1-"$2"; }
set_env() { # set_env KEY VALUE — записывает значение, только если оно пустое
  if grep -qE "^$1=$" .env; then sed -i.bak "s|^$1=$|$1=$2|" .env && rm -f .env.bak; fi
}

echo "▶ 1/6 Настройки (.env)"
[ -f .env ] || cp .env.example .env
set_env APP_KEY "base64:$(openssl rand -base64 32)"
set_env DB_PASSWORD "$(rand 32 24)"
set_env AWS_SECRET_ACCESS_KEY "$(rand 48 32)"
set_env ML_INTERNAL_TOKEN "$(rand 48 40)"

echo "▶ 2/6 Сборка образов"
docker compose build backend ml

if [ ! -f backend/artisan ]; then
  echo "▶ 3/6 Создание каркаса Laravel 12 и подключение наших файлов"
  docker compose run --rm --no-deps -T -e HOST_UID="$(id -u)" -e HOST_GID="$(id -g)" backend bash -euc '
    composer create-project laravel/laravel:^12.0 /tmp/skel --no-interaction --prefer-dist --no-scripts
    rm -f /tmp/skel/.env /tmp/skel/database/migrations/0001_01_01_000000_create_users_table.php
    # наши файлы уже лежат в /var/www/html и имеют приоритет: копируем только отсутствующие
    cp -rn /tmp/skel/. /var/www/html/ || true
    cd /var/www/html
    composer require laravel/sanctum laravel/horizon "league/flysystem-aws-s3-v3:^3.0" --no-interaction --with-all-dependencies
    php artisan package:discover --ansi
    php artisan vendor:publish --tag=sanctum-migrations --no-interaction
    php artisan horizon:install --no-interaction || true
    chmod -R 777 storage bootstrap/cache
    chown -R "$HOST_UID:$HOST_GID" /var/www/html || true
  '
else
  echo "▶ 3/6 Каркас Laravel уже создан — пропускаю"
fi

echo "▶ 4/6 Запуск сервисов"
docker compose up -d --build

echo "▶ 5/6 Ожидание API"
for i in $(seq 1 60); do
  if curl -fs "http://localhost:$(grep -E '^WEB_PORT=' .env | cut -d= -f2)/up" >/dev/null 2>&1; then break; fi
  sleep 3
done

echo "▶ 6/6 Миграции и демо-данные"
docker compose exec -T backend php artisan migrate --force --seed
docker compose exec -T backend php artisan akimai:reindex --all || echo "⚠ Индексация не выполнена (ML ещё запускается): make reindex"

PORT=$(grep -E '^WEB_PORT=' .env | cut -d= -f2)
PASS=$(grep -E '^DEMO_PASSWORD=' .env | cut -d= -f2)
cat <<MSG

✅ AkimAI запущен:  http://localhost:${PORT}
   Пароль всех демо-пользователей: ${PASS}
   akim@akimat.local · chancellery@akimat.local · head.housing@akimat.local
   housing.1@akimat.local · analyst@akimat.local · admin@akimat.local
   Очереди (Horizon): http://localhost:${PORT}/horizon  (только APP_ENV=local)
   MinIO-консоль:     http://localhost:9001
MSG
