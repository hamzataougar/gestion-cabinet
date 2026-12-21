# Gestion Cabinet — Tabib Pro

Logiciel de cabinet médical pour le Maroc, en français et en arabe :

- **site vitrine du médecin** : présentation, horaires, prise de rendez-vous en ligne, conseils santé ;
- **tableau de bord du cabinet** : agenda, dossiers patients, consultations, ordonnances, certificats et demandes d'examens imprimables, facturation, liste d'appels quotidienne, statistiques ;
- **back-office** de l'éditeur : ouverture des cabinets clients, licences et forfaits.

Tout tourne dans Docker : rien d'autre à installer que Docker.

## 1. Installation en local

### Prérequis

| Outil | Version | Vérifier |
|---|---|---|
| Docker Engine (ou Docker Desktop) | 24 ou plus récent | `docker --version` |
| Docker Compose | v2 | `docker compose version` |
| make et git | toute version | `make --version`, `git --version` |

Il faut aussi :

- le **port 80 libre** : arrêtez tout autre serveur web local (Apache, nginx, autre projet Docker) ;
- environ **5 Go d'espace disque** (images Docker, dépendances PHP et Node) ;
- sous Windows : passer par WSL 2 et cloner le projet **dans** WSL (`~/…`), pas sur `C:\`.

Les adresses `*.localhost` pointent d'elles-mêmes vers votre machine dans Chrome, Firefox et Edge : pas besoin de modifier `/etc/hosts`. Si `curl` ne les résout pas, ajoutez au fichier `/etc/hosts` : `127.0.0.1 app.tabibpro.localhost api.tabibpro.localhost mail.tabibpro.localhost dr-bennani.tabibpro.localhost dr-tahiri.tabibpro.localhost dr-chraibi.tabibpro.localhost`.

### Étapes

```bash
git clone git@github.com:hamzataougar/gestion-cabinet.git
cd gestion-cabinet
make install
```

`make install` fait, dans l'ordre :

1. copie `apps/api/.env.example` en `apps/api/.env` (s'il n'existe pas déjà) ;
2. construit l'image PHP et démarre tous les services : nginx, PHP-FPM, worker de file, planificateur, MySQL, Redis, Mailpit, tableau de bord (Vite) et sites (Next.js) ;
3. installe les dépendances PHP (`composer install`) ;
4. génère la clé de l'application (`APP_KEY`) ;
5. crée la base, toutes les tables et les données de démonstration (voir la partie 2).

Comptez 5 à 10 minutes la première fois. Les conteneurs du tableau de bord et des sites installent ensuite leurs dépendances Node tout seuls : le premier affichage peut prendre encore 1 à 2 minutes (`make logs` pour suivre).

Ouvrez ensuite http://app.tabibpro.localhost et connectez-vous avec un des comptes de démonstration ci-dessous.

| Adresse | Rôle |
|---|---|
| http://app.tabibpro.localhost | Tableau de bord (React). `/api` et `/sanctum` y sont servis par Laravel, même origine. |
| http://dr-bennani.tabibpro.localhost | Site public du cabinet de démonstration (Next.js) |
| http://api.tabibpro.localhost | API Laravel en accès direct |
| http://mail.tabibpro.localhost | Mailpit : tous les e-mails envoyés en local (invitations, mots de passe oubliés) |
| `127.0.0.1:33061` | MySQL (`tabibpro` / `tabibpro`) |

Comptes de démonstration, mot de passe `password` pour tous :

| Compte | Rôle |
|---|---|
| `dr.bennani@demo.tabibpro.ma` | Médecin titulaire (Casablanca), accès complet |
| `secretariat@demo.tabibpro.ma` | Secrétariat : agenda, liste d'appels, facturation, sans dossier médical |
| `dr-tahiri@demo.tabibpro.ma` et `dr-alami@demo.tabibpro.ma` | Cabinet de deux pédiatres (Rabat), agenda à deux praticiens |
| `comptable@demo.tabibpro.ma` | Comptable de deux cabinets : facturation et statistiques seulement |
| `admin@tabibpro.ma` | Équipe Tabib Pro : back-office (`/admin`) uniquement |

Le guide de démonstration ([docs/guide-demo.md](docs/guide-demo.md)) décrit quoi tester avec chaque compte.

### Au quotidien

| Commande | Effet |
|---|---|
| `make up` | Démarre la pile (après un redémarrage de la machine) |
| `make down` | Arrête la pile (les données sont conservées) |
| `make logs` | Journaux de tous les services |
| `make sh` | Shell dans le conteneur PHP |
| `make artisan c="route:list --path=api"` | Lance une commande Artisan |

### En cas de problème

- **« port is already allocated »** : le port 80 (ou 33061) est pris par un autre programme. Arrêtez-le, puis `make up`.
- **Page blanche ou erreur 502** juste après l'installation : le tableau de bord installe encore ses dépendances. Attendez 1 à 2 minutes ; `make logs` montre l'avancement.
- **Erreur de droits sur des fichiers** : les conteneurs utilisent votre UID. Ne lancez pas `make` avec `sudo`.
- **Tout reprendre de zéro** : `docker compose down -v` (supprime aussi la base), puis `make install`.

## 2. Base de données et données de démonstration

La base MySQL `tabibpro` est créée par le conteneur `mysql`. Les migrations sont dans `apps/api/database/migrations`, le schéma complet et ses explications dans [docs/database](docs/database).

```bash
make fresh        # supprime toutes les tables, les recrée et charge les données de démonstration
make demo-reset   # idem, et vide aussi les caches, les pages des sites et les e-mails de test
```

Utilisez `make demo-reset` avant une séance de démonstration ou avant de lancer les parcours dans le navigateur.

Le chargement (`php artisan migrate:fresh --seed`) exécute `DatabaseSeeder`, qui appelle :

| Seeder | Contenu | Quand |
|---|---|---|
| `ReferenceSeeder` | Régions et villes du Maroc, spécialités, organismes de couverture (CNSS, CNOPS…), offres commerciales, modèles de site, de messages, de certificats et de demandes d’examens | Toujours |
| `RolesSeeder` | Rôles et permissions : titulaire, médecin, secrétariat, infirmier·e, comptable | Toujours |
| `DemoSeeder` puis `DemoExtrasSeeder` | 4 cabinets fictifs, leurs équipes, patients, rendez-vous, consultations, ordonnances, factures et sites publiés, plus le référentiel CNOPS des médicaments (5 917 références) | Seulement si `APP_ENV=local` |

Toutes les personnes et tous les cabinets de démonstration sont fictifs. En production (`APP_ENV=production`), seules les données de référence et les rôles sont chargés.

Pour charger ou mettre à jour le référentiel des médicaments sans toucher au reste : `make artisan c="drugs:import"` (voir la partie Médicaments).

## 3. Tests

### Tests de l'API (Pest)

```bash
make test
```

`make test` crée d'abord, si besoin, la base dédiée `tabibpro_test` : les tests ne touchent jamais aux données de démonstration. Résultat attendu : **86 tests verts**.

Pour lancer un seul fichier ou un seul test :

```bash
make artisan c="test tests/Feature/ContactListTest.php"
make artisan c="test --filter=ordonnance"
```

Les tests couvrent :

- l'isolation entre cabinets et les permissions par rôle ;
- le refus des créneaux qui se chevauchent ;
- la prise de rendez-vous en ligne et la protection anti-spam ;
- la liste d'appels et le message de rappel modifiable ;
- les rappels automatiques (crédits, remboursement, réponses 1/2) ;
- les ordonnances, certificats, demandes d'imagerie et d'analyses, et leur vérification publique ;
- les paramètres et l'équipe ;
- l'éditeur de site et le cache des sites publics ;
- la double authentification, le mot de passe oublié et les limites de tentatives ;
- le back-office et l'ouverture d'un cabinet ;
- l'import des médicaments ;
- les pièces jointes, l'export, le journal des accès, la double authentification imposée et le code de réservation.

### Contrôle des types et compilation des front-ends

```bash
make dash-typecheck                                   # tableau de bord
make dash-build
docker compose exec sites corepack pnpm typecheck     # sites publics
```

### Parcours dans un vrai navigateur (Playwright)

```bash
make demo-reset
make checks       # 10 parcours, captures d'écran dans e2e/checks/out/
make videos       # facultatif : les 8 vidéos de démonstration dans e2e/videos/out/ (≈ 20 min)
```

La première fois, `make checks` télécharge l'image Playwright (≈ 2 Go) et installe ses dépendances. Les deux commandes ont besoin que la pile tourne (`make up`). Elles remettent ou supposent des données de démonstration propres.

### Intégration continue

GitHub Actions (`.github/workflows/ci.yml`) lance les tests de l'API sur MySQL, puis le contrôle des types et la compilation des deux front-ends, à chaque push sur `master` et à chaque pull request.

## 4. Organisation du code

```
apps/api         Laravel 13 (PHP 8.4) : API REST, session Sanctum, multi-cabinet
apps/dashboard   React 19 + Vite + TypeScript + Tailwind 4 + TanStack Router/Query, FR/AR (RTL)
apps/sites       Next.js 16 : sites des médecins, un domaine par cabinet, FR/AR
docker/          images et configuration nginx
docs/            schéma de base (DBML + explications) et découpage du MVP
.github/         CI : tests API (MySQL), typecheck et build des deux front-ends
```

## Règles à connaître

- **Isolation** : chaque table métier porte `cabinet_id`. Le trait `BelongsToCabinet` filtre toutes les requêtes sur le cabinet courant et ne renvoie rien si aucun cabinet n'est défini. Le cabinet courant est fixé par le middleware `cabinet` (en-tête `X-Cabinet` ou premier cabinet actif de l'utilisateur).
- **Identifiants publics** : les URL et l'API exposent des ULID, jamais les id numériques.
- **Données médicales** chiffrées en base (colonnes marquées [E] dans le schéma), accès tracé dans `audit_logs` et consultable par le titulaire (Paramètres → Journal des accès).
- **Droits** : spatie/permission en mode équipes (équipe = cabinet). Rôles : titulaire, médecin, secrétariat, infirmier·e, comptable.
- **Sites publics** : le site lit `/api/public/…` et garde les pages en cache. Chaque modification dans l'éditeur ou les paramètres appelle `SiteCache::flush()`, qui vide le cache Laravel puis demande à Next.js de régénérer (`POST /api/revalidate`, protégé par `SITES_REVALIDATE_SECRET`). Sur les domaines des médecins, nginx bloque `/api/` sauf `/api/public/`.
- **Messages patients** : jamais de contenu médical. Les modèles n'utilisent que `{{1}}` prénom, `{{2}}` date en toutes lettres et `{{3}}` nom du cabinet. Les crédits sont réservés avant l'envoi et rendus en cas d'échec.
- **Heures** stockées en UTC, affichées en `Africa/Casablanca`. Le Maroc est à UTC+0 depuis le 20 septembre 2026 (décret n° 2.26.530) : l'image PHP installe l'extension `timezonedb` pour avoir une base des fuseaux à jour, et les dates des messages sont converties par PHP avant d'être mises en forme par ICU. Montants en `decimal(12,2)`, en MAD.

## Back-office (équipe Tabib Pro)

`http://app.tabibpro.localhost/admin`, réservé aux comptes `is_platform_admin`. On y trouve :

- **Nouveau cabinet** : en une étape, crée le cabinet, ses rôles et ses réglages, un motif « Consultation » et un rappel WhatsApp la veille (actif seulement en mode automatique). Crée aussi le site en brouillon sur `{adresse}.{SITES_BASE_DOMAIN}`, la licence, le forfait annuel et les crédits offerts, puis envoie l'invitation au médecin titulaire.
- **Acceptation de l'invitation** par le médecin : il choisit son mot de passe ; sa fiche praticien, des horaires de départ (lundi–vendredi, 9h–13h et 15h–19h) et la prise de RDV en ligne sont créés. Il publie lui-même son site depuis « Mon site ».
- **Suivi de chaque cabinet** : recharge de crédits (packs, offerts, corrections), renouvellement du forfait annuel, suspension et réactivation (accès au tableau de bord et site public coupés), renvoi de l'invitation.

Le tableau de bord du cabinet affiche deux alertes :

- au titulaire, quand le forfait annuel arrive à échéance (30 jours avant) ou a expiré ;
- à toute l'équipe, quand il reste moins de 50 crédits (mode automatique uniquement).

## Fichiers et export

- Les pièces jointes, la signature, le cachet et le logo sont chiffrés (`EncryptedFile`) sur le disque privé `local`, jamais servis par une URL publique. Le secrétariat peut déposer un fichier, seuls les soignants l'ouvrent.
- La clé de chiffrement est `APP_KEY`. La perdre rend ces fichiers illisibles : sauvegardez-la à part.
- Le titulaire peut exporter tout son cabinet (archive ZIP de CSV et de pièces jointes) après avoir retapé son mot de passe. L'export est inscrit au journal.

## Réservation en ligne : vérification du numéro

Inactive dans le mode gratuit (`WHATSAPP_DRIVER=manual`) : le cabinet appelle le patient, ce qui vérifie son numéro. En mode automatique :

Le patient reçoit un code à 6 chiffres sur WhatsApp : valable 10 minutes, 5 essais, 1 envoi par minute et 5 par jour pour un même numéro. Sans WhatsApp, il envoie sa demande sans code : elle reste « à confirmer » et le cabinet voit « numéro non vérifié ».

| Variable | Rôle |
|---|---|
| `BOOKING_PHONE_VERIFICATION` | `true` par défaut ; `false` supprime l'étape du code |
| `HOSTING_PROVIDER` | Nom et adresse de l'hébergeur, affichés dans les mentions légales des sites |

Avant la mise en production :

- en mode automatique seulement, faire approuver par Meta le modèle `phone_verification` (catégorie « authentification », FR et AR) ;
- faire valider par un juriste les mentions légales et la politique de confidentialité.

## Reporté volontairement

- **Personnalisation des messages automatiques** : Meta doit approuver chaque texte, donc pas d'éditeur libre. En mode gratuit, le cabinet modifie déjà son message de rappel dans les paramètres.
- **SMS de secours** : aucun envoi SMS n'est codé ; la liste d'appels le remplace. Seule la valeur `sms` existe dans l'énumération des canaux. Il faudra une classe qui implémente `App\Messaging\Gateway`.

## Médicaments

`php artisan drugs:import [fichier.csv] [--source=…] [--deactivate-missing]` importe le référentiel au format CNOPS. L'import est relançable : il met à jour par code officiel, sans doublon.

Le fichier livré (`apps/api/database/data/medicaments-cnops-2014.csv`, 5 917 références) vient du « Référentiel des médicaments » CNOPS publié sur data.gov.ma. Ses prix datent de 2014 : ils ne sont pas affichés. `make fresh` l'importe automatiquement.

## Contacter les patients sans frais (mode par défaut)

Avec `WHATSAPP_DRIVER=manual`, l'application n'envoie rien elle-même : ni API Meta, ni SMS, ni crédits.

- La page **Appels** (`/appels`) liste chaque jour les patients du prochain jour avec rendez-vous, et ceux à prévenir d'un changement : demande acceptée, rendez-vous déplacé ou annulé.
- Pour chaque patient : appeler, ou ouvrir WhatsApp (`https://wa.me/…`) avec le message déjà écrit, en français ou en arabe. La secrétaire l'envoie depuis le WhatsApp du cabinet.
- Elle note le résultat (confirmé, pas de réponse, déplacé, annulé) : l'agenda suit. La liste s'imprime avec des cases à cocher.
- Le texte se modifie dans Paramètres → Message de rappel. Balises : `{prenom}`, `{date}` (obligatoire), `{cabinet}`, `{adresse}`.
- Un patient qui refuse WhatsApp reste dans la liste, sans bouton WhatsApp.

Code : `App\Support\ContactList`, `ContactListController`, `apps/dashboard/src/pages/Calls.tsx`.

## Rappels WhatsApp automatiques (payants, désactivés)

Passer `WHATSAPP_DRIVER` à `cloud` réactive les envois automatiques, les crédits et le code de réservation. Le service `scheduler` lance `reminders:dispatch` toutes les 5 minutes ; l'envoi passe par la file (`queue`).

| Variable | Rôle |
|---|---|
| `WHATSAPP_DRIVER` | `manual` par défaut (gratuit, liste d'appels) ; `cloud` : envois automatiques par Meta ; `log` : simule ces envois dans les journaux |
| `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID` | Accès à l'API WhatsApp Cloud (Meta) |
| `WHATSAPP_APP_SECRET` | Vérifie la signature HMAC des webhooks |
| `WHATSAPP_VERIFY_TOKEN` | Validation du webhook par Meta |
| `SITES_BASE_DOMAIN` | Domaine des sous-domaines des cabinets (`tabibpro.localhost` en local, `tabibpro.ma` en production) |

Webhook : `GET/POST /api/webhooks/whatsapp`. Il met à jour les statuts de remise. Le patient répond `1` pour confirmer ou `2` pour annuler, et reçoit un accusé de réception.

En mode `cloud`, les modèles de message doivent être approuvés par Meta avant leur premier envoi.

## Sécurité des comptes
- Mot de passe oublié : lien par e-mail valable 60 minutes et à usage unique. La réponse est identique pour un e-mail inconnu.
- Limites de tentatives par action et par compte (connexion : 5/min par compte, 40/min par IP) : une équipe derrière la même IP ne se bloque pas mutuellement.

- Double authentification TOTP, avec 8 codes de secours chiffrés et une protection contre la réutilisation d'un code.
- `REQUIRE_TWO_FACTOR` : obligatoire pour tous en production (valeur par défaut), facultative en local. Un titulaire peut aussi l'imposer à son équipe. Tant qu'elle n'est pas activée, l'application n'affiche que l'écran d'activation.
- La connexion se fait en deux étapes quand la double authentification est active : l'étape 2 doit être validée dans les 10 minutes.
- Connexions et échecs tracés dans `audit_logs`. Tentatives de connexion limitées.
