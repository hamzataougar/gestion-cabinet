# Tabib Pro — schéma de base de données v1

Ce document explique les choix du schéma. La définition complète de chaque table (colonnes, types, index, relations) est dans [schema.dbml](schema.dbml).

**Voir le diagramme :** copier le contenu de `schema.dbml` dans [dbdiagram.io](https://dbdiagram.io). Les tables y sont regroupées par module, avec des couleurs.

**En chiffres :** 62 tables métier, réparties en 11 modules. S'y ajoutent les tables techniques de Laravel et de spatie/permission.

---

## 1. Conventions

| Règle | Détail |
|---|---|
| Base | MySQL 8, InnoDB, `utf8mb4` (accents et arabe) |
| Noms | Anglais, `snake_case`, tables au pluriel, clés étrangères `xxx_id` (et non plus `id_xxx` comme dans Doctori) |
| Identifiants | `id` bigint auto-incrémenté en interne. `ulid` (26 caractères) pour tout ce qui apparaît dans une URL ou dans l'API, pour qu'aucun identifiant ne puisse être deviné |
| Montants | `decimal(12,2)` en MAD. Plus jamais de `double` : il provoque des erreurs d'arrondi. Les totaux sont toujours recalculés par le serveur |
| Dates | `datetime` stockés en UTC, affichés dans le fuseau du cabinet (`Africa/Casablanca`). Un rendez-vous a un début et une fin en date-heure, et non plus une date et une heure stockée en texte |
| Langues | Colonnes `_fr` et `_ar` pour les contenus publics courts. JSON `{"fr":…, "ar":…}` pour les blocs du site |
| Suppression | `deleted_at` (suppression logique) sur toutes les données médicales et financières. Rien n'est effacé physiquement par l'application |

## 2. Isolation entre cabinets

Plusieurs cabinets partagent la même base. C'est le point le plus critique du schéma. Trois protections s'additionnent :

1. **Colonne `cabinet_id` sur chaque table propre à un cabinet** (marquées `[T]` dans le DBML). Un trait Laravel `BelongsToCabinet` ajoute un filtre automatique (« global scope ») à chaque requête et remplit `cabinet_id` à la création.
2. **Clés étrangères composées sur les données médicales.** `patients` porte un index unique `(cabinet_id, id)`. Les tables `appointments`, `consultations`, `prescriptions`, `invoices`, `documents`… référencent `(cabinet_id, patient_id)`. Avec ce verrou, la base elle-même refuse de rattacher une consultation du cabinet A à un patient du cabinet B, même en cas de bug dans le code.
3. **Tests automatiques d'isolation** : pour chaque ressource de l'API, un utilisateur du cabinet A qui demande une ressource du cabinet B doit recevoir une erreur 404.

Les tables sans `cabinet_id` sont soit des référentiels communs (villes, médicaments, assureurs, modèles de site), soit des tables de la plateforme Tabib Pro (comptes, offres commerciales).

## 3. Données sensibles

| Niveau | Où | Comment |
|---|---|---|
| Chiffrement de toute la base | Serveur | Disque chiffré et chiffrement InnoDB au repos |
| Chiffrement colonne par colonne | Notes et contenu des consultations, antécédents, CIN, notes du patient, documents générés (marqués `[E]`) | Cast `encrypted` de Laravel, clé hors de la base |
| Fichiers | Documents patients, PDF | Stockage privé, jamais d'URL publique, téléchargement via l'API après vérification des droits |
| Recherche sur une donnée chiffrée | CIN | Une empreinte `cin_hash` (HMAC) permet de retrouver un patient sans déchiffrer la colonne |
| Traçabilité | `audit_logs` | Chaque consultation, modification, impression ou export d'un dossier est enregistré. L'application ne fait qu'ajouter des lignes dans cette table, sans jamais les modifier ni les supprimer |

Le nom, le prénom et le téléphone des patients restent en clair : la secrétaire doit pouvoir les rechercher instantanément. Ils sont protégés par le chiffrement de la base et par le contrôle des accès.

## 4. Recherche : pas d'Elasticsearch

| Besoin | Solution | Volume |
|---|---|---|
| Trouver un patient (nom, téléphone, n° de dossier) | Index classiques + index FULLTEXT MySQL sur les noms (français et arabe) | Quelques milliers de patients par cabinet |
| Saisie assistée des médicaments | Index FULLTEXT sur `drugs (name, dci)` | Quelques milliers de médicaments |
| Recherche dans les articles du blog | Inutile en v1 | — |

Elasticsearch n'apporterait rien à ces volumes. Il demanderait un serveur dédié gourmand en mémoire, et il créerait une copie supplémentaire des données de santé à sécuriser et à déclarer à la CNDP. Si le besoin apparaît, Laravel Scout permet de brancher **Meilisearch**, beaucoup plus léger, sans réécrire le code de recherche.

## 5. Les modules

```mermaid
erDiagram
    cabinets ||--o{ practitioners : emploie
    cabinets ||--o{ patients : suit
    cabinets ||--|| sites : publie
    users ||--o{ cabinet_user : "membre de"
    cabinets ||--o{ cabinet_user : "a pour membres"
    practitioners ||--o{ schedules : "a des horaires"
    practitioners ||--o{ appointments : reçoit
    patients ||--o{ appointments : prend
    appointments ||--o| consultations : "donne lieu à"
    consultations ||--o{ prescriptions : produit
    prescriptions ||--o{ prescription_items : contient
    patients ||--o{ medical_histories : a
    patients ||--o{ invoices : reçoit
    invoices ||--o{ payments : "réglée par"
    appointments ||--o{ message_logs : "rappels"
    sites ||--o{ site_pages : contient
    site_pages ||--o{ site_blocks : "composée de"
    sites ||--o{ site_domains : "accessible via"
```

| Module | Tables | Rôle |
|---|---|---|
| Référentiels | `regions`, `cities`, `specialties`, `insurers`, `drugs`, `site_templates` | Listes communes à tous les cabinets |
| Cabinets et équipe | `users`, `cabinets`, `cabinet_settings`, `cabinet_user`, `invitations`, `practitioners`, `practitioner_profiles`, `practitioner_insurer`, `services`, `practitioner_service` | Qui travaille où, avec quel rôle |
| Agenda | `appointment_types`, `schedules`, `schedule_exceptions`, `online_booking_settings`, `appointments`, `phone_verifications` | Horaires, rendez-vous, salle d'attente, prise de RDV en ligne |
| Patients | `patients`, `patient_insurances`, `consents` | Fiche administrative, couverture AMO, consentements (loi 09-08) |
| Dossier médical | `consultations`, `medical_histories`, `vital_signs`, `current_treatments`, `documents` | Le contenu médical, chiffré |
| Ordonnances et documents | `prescriptions`, `prescription_items`, `prescription_templates`, `document_templates`, `generated_documents` | Ordonnances, certificats, arrêts de travail |
| Facturation du cabinet | `acts`, `invoices`, `invoice_items`, `payments`, `daily_closings`, `amo_claims` | Le cabinet facture ses patients |
| Messages | `message_templates`, `reminder_rules`, `message_logs`, `credit_transactions` | Rappels WhatsApp et SMS, crédits |
| Site du médecin | `sites`, `site_domains`, `site_pages`, `site_blocks`, `site_versions`, `media`, `post_categories`, `posts`, `faqs`, `contact_messages`, `site_analytics_daily` | La présence en ligne du médecin |
| Commercial Tabib Pro | `plans`, `licenses`, `service_contracts`, `billing_invoices`, `billing_invoice_items` | Tabib Pro facture les cabinets : achat, forfait annuel, packs |
| Sécurité | `audit_logs` | Journal des accès aux dossiers |

### Fonctionnement de quelques points clés

- **Un médecin dans deux cabinets.** Un même `users` est relié à deux `cabinet_user`, et possède une fiche `practitioners` dans chaque cabinet. Ses horaires, son agenda et ses patients restent séparés.
- **Un patient sans compte.** `patients` ne dépend pas de `users`. La secrétaire crée la fiche ; un patient qui réserve en ligne est identifié par son téléphone, vérifié par un code (`phone_verifications`).
- **Les créneaux libres** se calculent ainsi : `schedules` − `schedule_exceptions` − `appointments` non annulés, pour un praticien donné. C'est la correction du bug de Doctori, qui bloquait la même heure pour tout le cabinet. Pour empêcher deux réservations du même créneau, la création d'un rendez-vous se fait dans une transaction qui verrouille les lignes du praticien.
- **Le site public lit une version figée.** Le médecin modifie `site_pages` et `site_blocks` comme un brouillon. « Publier » copie l'ensemble dans `site_versions.snapshot`, que l'application des sites affiche. Une erreur de saisie ne casse donc jamais le site en ligne, et on peut revenir à la version précédente.
- **Les crédits de messages.** Chaque achat ou envoi crée une ligne dans `credit_transactions` avec le solde qui en résulte. `cabinets.message_credit_balance` n'est qu'une copie, pour un affichage rapide.
- **La fin du forfait annuel.** `service_contracts` passe en `grace`, puis en `expired`. Le cabinet garde toujours l'accès à ses données : on limite des fonctions (rappels, publication du site), on ne supprime rien.

## 6. Reprise des données de Doctori

> **Décision du 9 décembre 2026 : Doctori n'est pas en production, aucune reprise de données n'est prévue.** Les colonnes `legacy_id` ont été retirées. Le tableau ci-dessous reste comme correspondance fonctionnelle entre les deux projets.

| Table Doctori | Tables Tabib Pro | Remarque |
|---|---|---|
| `settings` | `cabinets`, `cabinet_settings` | Doctori n'avait qu'un enregistrement : il devient le premier cabinet |
| `users` (rôle Patient) | `patients` | Les mots de passe des patients ne sont pas repris (pas de compte patient en v1) |
| `users` (rôle Doctor) | `users` + `cabinet_user` + `practitioners` + `practitioner_profiles` | |
| `users` (rôles Admin, Agent…) | `users` + `cabinet_user` + rôle spatie | Admin → owner, Agent → secretary |
| `departements` | `services` | |
| `programmes` | `schedules` | `jour` et les heures en texte sont convertis |
| `rdvs` | `appointments` | `date` + `heure` → `starts_at`. Fin = début + 30 min par défaut. Statut 0/1/2 → `cancelled` / `confirmed` / `pending`. `etats` et `details` → `internal_note` |
| `ordonnances` + `medicaments` | `prescriptions` + `prescription_items` | Le médicament est repris en texte (`drug_label`), sans lien vers `drugs` |
| `invoices` + `traitements` | `invoices` + `invoice_items` + `payments` | `montant_paye` devient un paiement unique. Statuts P/PP/EA → `paid` / `partially_paid` / `issued` |
| `posts`, `categories`, `images` | `posts`, `post_categories`, `media` | |
| `cities` | `cities` | Complétée avec les noms en arabe et les régions |


## 7. Tables techniques non détaillées

Elles sont créées automatiquement par Laravel et les bibliothèques :
- **Laravel** : `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`.
- **Sanctum** : `personal_access_tokens`.
- **spatie/laravel-permission** (mode équipes, avec `team_id` = `cabinet_id`) : `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.

## 8. Ordre de construction

| Étape du produit | Tables nécessaires |
|---|---|
| 1 · Socle | Référentiels, cabinets et équipe, `audit_logs`, tables techniques |
| 2 · Cœur métier | Agenda (sauf la prise de RDV en ligne), patients, dossier médical, ordonnances et documents |
| 3 · Acquisition | Site du médecin, `online_booking_settings`, `phone_verifications`, messages et rappels |
| 4 · Revenus | Facturation du cabinet (dont `amo_claims`), commercial Tabib Pro |

## 9. Points à valider

1. **Liste officielle des médicaments** : identifier la source et son format pour remplir `drugs`.
2. **Feuille de soins AMO** : récupérer les modèles CNSS et CNOPS en vigueur pour définir `amo_claims.form_data`.
3. **Durée de conservation** des dossiers et du journal d'accès : à fixer avec le juriste (loi 09-08 et obligations médicales).
4. **Compte patient** (espace patient) : non prévu en v1. S'il est ajouté, il passera par une table `patient_accounts` liée à `patients`, sans toucher au reste du schéma.
