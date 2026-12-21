# Tabib Pro — commandes locales
# Les conteneurs tournent avec votre UID : les fichiers qu'ils créent restent modifiables.
export UID := $(shell id -u)
export GID := $(shell id -g)
DC = docker compose
PLAYWRIGHT = docker run --rm --network host -u $(UID):$(GID) -e HOME=/tmp -v $$PWD/e2e:/e2e -w /e2e mcr.microsoft.com/playwright:v1.66.1-noble
PHP = $(DC) exec php

.PHONY: install test-db up down restart logs ps fresh seed test artisan tinker dash-typecheck dash-build sh demo-reset checks videos

install:       ## Première installation après un clone (≈ 5 à 10 min)
	test -f apps/api/.env || cp apps/api/.env.example apps/api/.env
	$(DC) build php
	$(DC) up -d
	$(PHP) composer install --no-interaction
	grep -q '^APP_KEY=base64:' apps/api/.env || $(PHP) php artisan key:generate --force
	$(PHP) php artisan storage:link --force
	$(PHP) php artisan migrate:fresh --seed --force
	$(DC) restart queue scheduler
	@echo "Installation terminée : http://app.tabibpro.localhost (le premier affichage peut prendre 1 à 2 min)."
up:            ## Démarre toute la pile
	$(DC) up -d
down:          ## Arrête la pile
	$(DC) down
restart:
	$(DC) restart
logs:          ## Journaux en direct
	$(DC) logs -f --tail=50
ps:
	$(DC) ps
fresh:         ## Recrée la base avec les données de démonstration
	$(PHP) php artisan migrate:fresh --seed
test-db:       ## Crée la base des tests si elle n'existe pas
	$(DC) exec -T mysql mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS tabibpro_test; GRANT ALL ON tabibpro_test.* TO 'tabibpro'@'%';"
test: test-db  ## Tests de l'API (isolation, permissions)
	$(PHP) php artisan test
artisan:       ## make artisan c="route:list --path=api"
	$(PHP) php artisan $(c)
tinker:
	$(PHP) php artisan tinker
sh:            ## Shell dans le conteneur PHP
	$(PHP) bash
dash-typecheck:
	$(DC) exec dashboard corepack pnpm typecheck
dash-build:
	$(DC) exec dashboard corepack pnpm build
demo-reset:    ## Données de démonstration propres (base, caches, e-mails de test)
	e2e/videos/reset.sh
e2e/node_modules: e2e/package-lock.json
	$(PLAYWRIGHT) npm ci --no-audit --no-fund
	touch e2e/node_modules
checks: e2e/node_modules  ## Parcours V1 dans un vrai navigateur (après make demo-reset)
	$(PLAYWRIGHT) node checks/v1.mjs
videos: e2e/node_modules  ## Regénère les vidéos de démonstration dans e2e/videos/out (≈ 20 min)
	e2e/videos/reset.sh
	$(PLAYWRIGHT) node videos/run.mjs
	e2e/videos/reset.sh

