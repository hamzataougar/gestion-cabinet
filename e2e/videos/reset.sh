#!/bin/sh
# Remet les données de démonstration à zéro avant d'enregistrer les vidéos (elles s'enchaînent : 1 → 2 → 3…).
set -e
cd "$(dirname "$0")/../.."
docker compose exec -T php php artisan migrate:fresh --seed --force >/dev/null
docker compose exec -T php php artisan cache:clear >/dev/null
docker compose exec -T php php artisan tinker --execute='App\Models\Site::withoutGlobalScopes()->get()->each(fn($s)=>App\Support\SiteCache::flush($s));' >/dev/null
curl -s -X DELETE http://mail.tabibpro.localhost/api/v1/messages >/dev/null || true
echo "Données de démonstration rechargées."
