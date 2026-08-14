.PHONY: help \
	up down restart build rebuild logs ps sh shell tinker artisan \
	migrate migrate-fresh seed queue-restart \
	npm-install dev build-frontend watch \
	install fresh test pint

help:
	@echo "Docker:"
	@echo "  make up              docker compose up -d"
	@echo "  make down            docker compose down"
	@echo "  make restart         docker compose restart"
	@echo "  make build           docker compose build"
	@echo "  make rebuild         docker compose build --no-cache && up -d"
	@echo "  make logs            tail logs (all services)"
	@echo "  make ps              docker compose ps"
	@echo "  make sh              shell into app container"
	@echo "  make tinker          php artisan tinker in app container"
	@echo "  make artisan cmd=... run arbitrary artisan command"
	@echo "  make migrate         run migrations in app container"
	@echo "  make migrate-fresh   fresh migrate + seed"
	@echo "  make seed            run db seeders"
	@echo "  make queue-restart   restart queue container"
	@echo ""
	@echo "Frontend:"
	@echo "  make npm-install     npm install"
	@echo "  make dev             vite dev server"
	@echo "  make build-frontend  vite production build"
	@echo "  make watch           vite build --watch"
	@echo ""
	@echo "Local dev:"
	@echo "  make install         composer install + npm install"
	@echo "  make fresh           key:generate + migrate:fresh --seed"
	@echo "  make test            composer run test"
	@echo "  make pint            vendor/bin/pint --dirty"

# --- Docker ---

up:
	docker compose up -d

down:
	docker compose down

restart:
	docker compose restart

build:
	docker compose build

rebuild:
	docker compose build --no-cache
	docker compose up -d

logs:
	docker compose logs -f

ps:
	docker compose ps

sh:
	docker compose exec app sh

shell: sh

tinker:
	docker compose exec app php artisan tinker

artisan:
	docker compose exec app php artisan $(cmd)

migrate:
	docker compose exec app php artisan migrate --force

migrate-fresh:
	docker compose exec app php artisan migrate:fresh --seed --force

seed:
	docker compose exec app php artisan db:seed --force

queue-restart:
	docker compose restart queue

# --- Frontend ---

npm-install:
	npm install

dev:
	npm run dev

build-frontend:
	npm run build

watch:
	npx vite build --watch

# --- Local dev (non-docker) ---

install:
	composer install
	npm install

fresh:
	php artisan key:generate
	php artisan migrate:fresh --seed

test:
	composer run test

pint:
	vendor/bin/pint --dirty
