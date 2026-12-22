.PHONY: install up down logs migrate seed fresh test-ml test-api shell load-test reindex

install:            ## Первая установка: .env, каркас Laravel, сборка, миграции, демо-данные
	bash scripts/install.sh

up:                 ## Запуск всех сервисов
	docker compose up -d --build

down:
	docker compose down

logs:
	docker compose logs -f --tail=100 backend queue ml web

migrate:
	docker compose exec backend php artisan migrate --force

seed:
	docker compose exec backend php artisan db:seed --force

fresh:              ## Пересоздать БД с демо-данными
	docker compose exec backend php artisan migrate:fresh --seed --force
	docker compose exec backend php artisan akimai:reindex --all

reindex:
	docker compose exec backend php artisan akimai:reindex --all

test-ml:
	docker compose run --rm --no-deps ml python -m pytest -q tests

test-api:
	docker compose exec backend php artisan test

shell:
	docker compose exec backend bash

load-test:          ## Нагрузочный тест реестра и поиска (нужен k6)
	k6 run -e BASE_URL=http://localhost:8080 tests/load/registry.js
