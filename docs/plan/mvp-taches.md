# Tabib Pro — découpage du produit minimum (MVP) en tâches

**Objectif du MVP :** un médecin pilote marocain utilise au quotidien :
- son **site** (modèle « Sérénité », en français et en arabe, avec prise de rendez-vous en ligne) ;
- son **tableau de bord** (agenda, patients, dossier médical, ordonnances, factures simples, rappels WhatsApp).

Le tout est hébergé au Maroc, sécurisé.

**Hors MVP** (après les pilotes) :
- feuilles de soins AMO et clôture de caisse ;
- facturation automatique de Tabib Pro et paiement CMI ;
- les modèles de site « Sourire », « Famille » et « Prestige » ;
- l'espace patient, la téléconsultation, l'assistant IA, l'application mobile, le mode hors ligne.

**Références :** [schéma de base](../database/schema.md), maquettes v1, présentation d'analyse.

## Comment lire ce plan

- **ID** : `T` = tâche de développement, `U` = tâche de ton côté, `D` = décision à prendre, `J` = jalon (démo).
- **Dépend de** : ce qui doit être terminé avant de commencer. Les tâches sans dépendance entre elles peuvent avancer en parallèle.
- **Validé quand** : le critère objectif qui permet de cocher la tâche.
- **Taille** : S ≈ 1 jour, M ≈ 2–3 jours, L ≈ 4–5 jours, pour un développeur expérimenté sur ce socle.

---

## Décisions à prendre avant de coder

| ID | Décision | Recommandation | Bloque |
|---|---|---|---|
| D1 | Composant d'agenda | **FullCalendar Premium** (licence payante, vue par médecin prête à l'emploi). L'alternative maison coûte environ 2 semaines de plus | T2.8 |
| D2 | Durée de conservation des dossiers et du journal d'accès | À fixer avec le juriste | T4.5 |
| D3 | Doctori est-il en production avec de vrais patients ? | **Réponse : non** (9 décembre 2026). Pas de correctif de Doctori ni de reprise de données : on part d'une base vide | — |
| D4 | Fournisseur SMS marocain et hébergeur au Maroc | À choisir sur devis | T3.16, T4.1 |

---

## Étape 0 — Préparer

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T0.1 | Valider le schéma DBML dans dbdiagram.io et corriger les erreurs restantes | — | 0 erreur affichée, diagramme lisible par module | S |
| T0.7 | Écrire la spécification du MVP : parcours par rôle (médecin, secrétaire, propriétaire du cabinet, patient en ligne) et critères d'acceptation | — | Document `docs/plan/mvp-spec.md` relu et validé par toi | M |

## Étape 1 — Socle technique

### 1.1 Dépôt et outillage

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T1.1 | Créer le dépôt GitLab (monorepo `apps/` + `packages/`, espaces pnpm, README, conventions de commit) | — | Un clone neuf + `pnpm install` fonctionne | S |
| T1.2 | Environnement Docker local : PHP 8.4, Caddy, MySQL 8, Redis, Mailpit, MinIO | T1.1 | `make up` démarre tous les services ; `make test` passe | M |
| T1.3 | Créer `apps/api` : Laravel (dernière version), Pest, Larastan, Pint, configuration MySQL et Redis | T1.2 | `php artisan test` est vert ; Larastan niveau 8 sans erreur | S |
| T1.4 | Créer `apps/dashboard` : React, Vite, TypeScript strict, Tailwind 4, shadcn/ui, TanStack Router et Query, i18next FR/AR | T1.1 | Une page de test bascule entre FR et AR, avec l'écriture de droite à gauche | M |
| T1.5 | Créer `apps/sites` (Next.js) et un `apps/marketing` vide | T1.1 | `pnpm build` passe pour les deux | S |
| T1.6 | `packages/ui` : couleurs, polices et espacements des maquettes ; composants de base (bouton, champ, carte, badge de statut, tableau, fenêtre modale) | T1.4 | Une page de démo montre tous les composants, en clair et en RTL | M |
| T1.7 | Pipeline GitLab CI : vérification du code, tests et build de chaque application | T1.3, T1.4, T1.5 | Pipeline vert sur une demande de fusion (merge request) | S |

### 1.2 Données de base et isolation des cabinets

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T1.8 | Migrations et données initiales des référentiels : régions, villes (FR + AR), spécialités, assureurs, modèles de site | T1.3, T0.1 | `migrate:fresh --seed` passe ; les villes de Doctori sont présentes | M |
| T1.9 | Commande d'import des médicaments, relançable sans doublon, avec index FULLTEXT | T1.8, U7 | Toute la liste est importée ; la recherche « amoxi » répond en moins de 50 ms | M |
| T1.10 | Migrations : comptes, cabinets, équipe, praticiens, services, invitations, `audit_logs` | T1.8 | Migrations réversibles (`migrate:rollback` sans erreur) | M |
| T1.11 | Trait `BelongsToCabinet` (filtre automatique + remplissage de `cabinet_id`) et résolution du cabinet courant | T1.10 | Tests : une requête ne renvoie jamais les lignes d'un autre cabinet | M |
| T1.12 | Jeu de tests d'isolation réutilisable : chaque route × un utilisateur d'un autre cabinet | T1.11 | Ajouter une route sans test d'isolation fait échouer la CI | S |

### 1.3 Connexion, droits, traçabilité

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T1.13 | Connexion Sanctum (session par cookie, `app.` ↔ `api.`) : connexion, déconnexion, profil, mot de passe oublié | T1.10 | Connexion depuis le tableau de bord en local ; protection CSRF active | M |
| T1.14 | Double authentification (Fortify, code à usage unique), obligatoire pour tout le personnel | T1.13 | Aucune page n'est accessible sans 2FA confirmée ; codes de secours fonctionnels | M |
| T1.15 | Rôles et permissions (spatie, un jeu de rôles par cabinet) : owner, practitioner, secretary, nurse, accountant. Matrice documentée | T1.10 | Un test par case de la matrice rôle × action. La secrétaire ne lit aucun contenu médical | M |
| T1.16 | Invitation d'un membre de l'équipe par email, avec acceptation | T1.13, T1.15 | Parcours complet testé ; un lien expiré est refusé | S |
| T1.17 | Journal d'audit : chaque lecture, impression ou export d'un dossier patient est enregistré | T1.10 | Ouvrir une fiche patient crée une ligne d'audit ; l'application ne peut pas modifier le journal | S |
| T1.18 | Documentation OpenAPI (Scramble) + client TypeScript généré (orval) dans `packages/api-client` | T1.13 | `pnpm gen:api` produit les types ; la CI échoue si le client n'est pas à jour | S |

### 1.4 Structure du tableau de bord et administration de la plateforme

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T1.19 | Mise en page du tableau de bord (menu, barre du haut, changement de cabinet et de langue) + écrans de connexion et de 2FA | T1.6, T1.14 | Conforme à la maquette, utilisable sur tablette | M |
| T1.20 | Back-office Tabib Pro (`is_platform_admin`) : créer un cabinet, son propriétaire, sa licence et son forfait (saisis à la main en MVP), suspendre un cabinet | T1.15 | Création d'un cabinet de démo en moins de 10 minutes | M |
| T1.21 | Paramètres du cabinet : coordonnées, logo, mise en page des ordonnances, services, praticiens (signature, cachet, INPE) | T1.19 | Le propriétaire configure son cabinet sans aide | M |
| **J1** | **Jalon : une équipe de démo se connecte (avec 2FA) à son cabinet configuré** | T1.1–T1.21 | Démo faite, isolation prouvée par la CI | — |

## Étape 2 — Cœur métier du cabinet

### 2.1 Patients

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T2.1 | Migrations patients, assurances, consentements, avec clés étrangères composées | J1 | Insérer un lien vers le patient d'un autre cabinet échoue au niveau de la base | S |
| T2.2 | API patients : création, modification, suppression logique, recherche (nom FR/AR, téléphone, n° de dossier), CIN chiffré + empreinte | T2.1 | Tests verts ; recherche en moins de 100 ms sur 10 000 patients | M |
| T2.3 | Écrans : liste et recherche, création rapide, fiche patient (allergies toujours visibles, onglets), recherche Ctrl+K | T2.2 | Une secrétaire crée un patient en moins de 30 secondes | L |

### 2.2 Agenda

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T2.4 | Migrations : motifs, horaires, absences, rendez-vous | T2.1 | Migrations réversibles | S |
| T2.5 | Réglage des horaires de chaque praticien, des motifs (durée, couleur, prix) et des absences : API + écrans | T2.4 | Un médecin règle sa semaine type et ses congés | M |
| T2.6 | Service de calcul des créneaux libres (horaires − absences − rendez-vous), dans le fuseau du cabinet | T2.4 | Tests sur les cas limites : chevauchements, congés, pause de midi, fin de mois, passage à l'heure de Ramadan | M |
| T2.7 | Créer, déplacer et annuler un rendez-vous, avec un verrou contre la double réservation | T2.6 | Deux requêtes simultanées sur le même créneau : une seule réussit | M |
| T2.8 | Écran agenda : jour et semaine, une colonne par praticien, glisser-déposer, création rapide | T2.7, D1 | Conforme à la maquette ; un déplacement s'enregistre immédiatement | L |
| T2.9 | Salle d'attente et statuts (arrivé, en consultation, terminé, absent) en temps réel avec Reverb | T2.7 | Un changement chez la secrétaire s'affiche chez le médecin en moins de 2 secondes | M |
| T2.10 | Écran « Aujourd'hui » : chiffres clés, agenda du jour, patient suivant, salle d'attente | T2.9 | Conforme à la maquette v1 | M |

### 2.3 Dossier médical

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T2.11 | Migrations : consultations, antécédents, constantes, traitements en cours, documents (colonnes chiffrées) | T2.1 | En base, les colonnes sensibles sont illisibles sans la clé | S |
| T2.12 | Consultation : ouverture depuis le rendez-vous, motif, examen, diagnostic, conduite à tenir, constantes, signature | T2.11, T2.7 | Le médecin fait une consultation complète sans quitter l'écran ; une consultation signée n'est plus modifiable | L |
| T2.13 | Antécédents, allergies et traitements en cours | T2.11 | Une allergie active apparaît sur la fiche, la consultation et l'ordonnance | M |
| T2.14 | Documents patients : envoi, stockage chiffré, téléchargement par un lien temporaire, enregistré dans le journal d'audit | T2.11 | Aucun fichier n'est accessible sans session ; le lien expire après 5 minutes | M |

### 2.4 Ordonnances et documents

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T2.15 | Migrations : ordonnances, lignes, modèles d'ordonnance, modèles de documents, documents générés | T2.11 | Migrations réversibles | S |
| T2.16 | Éditeur d'ordonnance : recherche dans les médicaments, posologie, durée, modèles, alerte si allergie connue | T2.15, T1.9, T2.13 | Une ordonnance de 3 médicaments est rédigée en moins de 30 secondes | L |
| T2.17 | PDF de l'ordonnance (en-tête du cabinet, cachet, signature, QR code de vérification) + page publique de vérification | T2.16, U8 | Le PDF est validé par un médecin pilote | M |
| T2.18 | Certificats, arrêts de travail, lettres d'orientation à partir de 3 modèles par défaut | T2.15, U8 | Un certificat est généré en 3 clics | M |

### 2.5 Facturation simple

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T2.19 | Migrations : actes, factures, lignes, paiements | T2.11 | Migrations réversibles | S |
| T2.20 | Catalogue d'actes, facture depuis la consultation, totaux calculés par le serveur, paiements multiples, reçu PDF | T2.19 | Un total modifié dans la requête est ignoré ; statut « payé » ou « partiellement payé » correct | L |
| T2.21 | Numérotation continue des factures par cabinet, sans trou ni doublon | T2.20 | Test de 50 factures créées en parallèle : numéros consécutifs | S |
| **J2** | **Jalon : démo interne d'une journée complète de cabinet** (RDV → salle d'attente → consultation → ordonnance → facture) | T2.1–T2.21 | Démo faite sur des données fictives | — |

## Étape 3 — Le site du médecin, la prise de RDV en ligne et les rappels

### 3.1 Site du médecin

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T3.1 | Migrations : sites, domaines, pages, blocs, versions, médiathèque, blog, FAQ, messages de contact, statistiques | J1 | Migrations réversibles | S |
| T3.2 | API publique du site : site publié retrouvé par nom de domaine, mis en cache dans Redis | T3.1 | Domaine inconnu → 404 ; réponse en moins de 50 ms depuis le cache | M |
| T3.3 | `apps/sites` : identification du cabinet par nom de domaine, affichage de la version publiée, pages pré-générées mises à jour à chaque publication | T3.2, T1.5 | Deux sous-domaines locaux affichent deux cabinets différents ; une publication est en ligne en moins de 10 secondes | M |
| T3.4 | Modèle « Sérénité » complet en FR et AR (tous les blocs de la maquette), conçu pour le mobile | T3.3, T1.6 | Conforme à la maquette ; Lighthouse mobile ≥ 90 en performance, SEO et accessibilité | L |
| T3.5 | Référencement : données structurées `Physician` / `MedicalClinic`, plan du site, robots.txt, balises de partage | T3.4 | Le test des résultats enrichis de Google passe | S |
| T3.6 | « Mon site » : édition par blocs, aperçu en direct, publication, historique et retour à une version précédente | T3.2, T1.19 | Un médecin modifie et publie son site sans aide | L |
| T3.7 | Médiathèque : envoi d'images, redimensionnement, conversion WebP, texte alternatif FR/AR | T3.1 | Une photo de 8 Mo est servie en moins de 200 Ko | M |
| T3.8 | Blog « Conseils santé » : éditeur de texte riche, catégories, brouillon et publication | T3.6, T3.7 | Un article publié apparaît sur le site et dans le plan du site | M |
| T3.9 | Formulaire de contact → boîte de réception du tableau de bord, anti-spam (champ piège, limite de fréquence) | T3.4 | 20 envois automatiques sont bloqués ; un vrai message arrive dans le tableau de bord | S |
| T3.10 | Sous-domaines `*.tabibpro.ma` et domaines personnels : certificat HTTPS automatique avec Caddy, vérification DNS | T3.3, U3 | Un domaine de test obtient le HTTPS sans intervention manuelle | M |
| T3.11 | Statistiques du site sans cookie : collecte, regroupement chaque nuit, bloc « Votre site cette semaine » | T3.4, T2.10 | Les chiffres du tableau de bord correspondent aux visites de test | M |

### 3.2 Prise de rendez-vous en ligne

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T3.12 | Réglages de la prise de RDV en ligne par praticien (motifs ouverts, délais, validation par le cabinet) | T2.5, T3.1 | Le médecin choisit ce qui est réservable en ligne | S |
| T3.13 | Parcours patient sur le site : motif → jour → créneau → identité → code reçu par SMS ou WhatsApp → confirmation | T3.12, T2.7, T3.16 | Le RDV apparaît dans l'agenda avec la source « en ligne » ; un numéro non vérifié ne peut pas réserver | L |
| T3.14 | Validation ou refus des RDV en ligne par le secrétariat, avec notification au patient | T3.13 | Le patient reçoit la réponse en moins d'une minute | S |

### 3.3 Messages et rappels

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T3.15 | Modèles de messages FR/AR, soumis à la validation de WhatsApp | U5 | Les modèles sont approuvés par Meta | S |
| T3.16 | Couche d'envoi commune : WhatsApp Cloud API, SMS (fournisseur D4), email, et un mode « journal » pour le développement | T1.3, D4 | Le même code envoie sur les trois canaux ; en développement, rien ne part réellement | M |
| T3.17 | Rappels planifiés (règles par cabinet, file d'attente), sans double envoi | T3.16, T2.7 | Test avec horloge simulée : un seul rappel par règle et par RDV, y compris si la tâche est relancée | M |
| T3.18 | Retours de WhatsApp : statut de livraison et de lecture, réponses du patient (confirmer ou annuler), mise à jour du RDV | T3.17 | La réponse « Annuler » libère le créneau dans l'agenda | M |
| T3.19 | Crédits de messages : décompte dans une transaction, blocage à zéro, alerte de seuil bas, recharge par le back-office | T3.16, T1.20 | Le solde est toujours égal à la somme des mouvements | S |
| T3.20 | Envoi de l'ordonnance au patient par WhatsApp, avec un lien sécurisé qui expire | T2.17, T3.16 | Le lien ne fonctionne plus après 7 jours ; l'envoi est enregistré dans le journal d'audit | S |
| **J3** | **Jalon : démo commerciale complète** — site du médecin → RDV en ligne → rappel WhatsApp → consultation → ordonnance envoyée | T3.1–T3.20 | Démo enregistrée en vidéo, réutilisable pour la vente | — |

## Étape 4 — Mise en production et cabinets pilotes

| ID | Tâche | Dépend de | Validé quand | Taille |
|---|---|---|---|---|
| T4.1 | Production au Maroc : serveurs, MySQL chiffré, Redis, stockage objet, Caddy, sauvegardes chiffrées quotidiennes + copie sur un second site, Sentry, surveillance de disponibilité | D4, U4 | **Une restauration complète a été testée** ; une alerte arrive si le site tombe | L |
| T4.2 | Environnement de test (staging) et déploiement automatique (branche principale → staging, tag → production), migrations sans interruption | T4.1, T1.7 | Une mise en production se fait en une commande, sans coupure | M |
| T4.3 | Revue de sécurité : en-têtes (CSP, HSTS), limites de fréquence, revue des policies, scan OWASP ZAP, revue de l'isolation | J3, T4.2 | Aucune faille haute ou critique ouverte | M |
| T4.5 | Intégration des documents juridiques : contrat de licence, CGV, politique de confidentialité, mentions du site du médecin, contrat de sous-traitance | U2, D2 | Le juriste valide les textes en ligne | S |
| T4.6 | Guide de prise en main, 5 vidéos courtes, séance de formation de la secrétaire | J3 | Un pilote démarre seul avec le guide | M |
| T4.7 | Mise en route de 3 à 5 cabinets pilotes, suivi des retours et des bugs, 2 cycles de corrections | T4.1–T4.6, U9 | Les pilotes l'utilisent chaque jour pendant 4 semaines | L |
| **J4** | **Jalon : MVP en production chez les pilotes** | T4.7 | Premiers retours et prix validés | — |

---

## Tes tâches, en parallèle

Elles prennent du temps et bloquent certaines tâches de développement : à lancer dès maintenant.

| ID | Tâche | Bloque | Quand |
|---|---|---|---|
| U1 | Créer la société (SARL) | U4, U5, T4.5 | Tout de suite |
| U2 | Juriste : démarches CNDP (loi 09-08), contrat de licence, CGV, contrat de sous-traitance ; question à l'Ordre des médecins sur le contenu autorisé des sites | T4.5, T3.4 | Tout de suite |
| U3 | Déposer la marque Tabib Pro à l'OMPIC ; acheter `tabibpro.ma` (+ `.com`) et configurer le DNS wildcard | T3.10 | Tout de suite |
| U4 | Choisir l'hébergeur au Maroc et ouvrir le compte | T4.1 | Avant l'étape 3 |
| U5 | Compte Meta Business vérifié + WhatsApp Business API ; compte chez le fournisseur SMS | T3.15, T3.16 | Avant l'étape 3 (la vérification Meta peut prendre plusieurs semaines) |
| U6 | Trancher les décisions D1 à D4 | Voir le tableau des décisions | Avant l'étape 2 |
| U7 | Trouver la source de la liste officielle des médicaments au Maroc | T1.9 | Avant l'étape 2 |
| U8 | Récupérer chez un médecin de vrais modèles d'ordonnance, de certificat et d'arrêt de travail | T2.17, T2.18 | Avant l'étape 2 |
| U9 | Recruter 3 à 5 médecins pilotes ; récupérer leurs photos et leurs textes de présentation | T4.7, démos | Pendant les étapes 2 et 3 |
| U10 | Fixer les prix : achat, forfait annuel, packs de messages | Commercialisation | Avant J4 |

## Le chemin critique

C'est la suite de tâches qui fixe la date de fin :

```
T1.1 → T1.2 → T1.3 → T1.10 → T1.11 → T1.13 → T1.14 → T1.19 → J1
     → T2.1 → T2.4 → T2.6 → T2.7 → T2.8 → T2.12 → T2.16 → T2.17 → J2
     → T3.13 (attend T3.16, donc U5 côté WhatsApp) → J3
     → T4.1 (attend U4) → T4.3 → T4.7 → J4
```

Les deux risques de retard viennent de l'extérieur : **la vérification Meta pour WhatsApp (U5)** et **l'hébergeur (U4)**. Il faut les lancer dès maintenant.

## Estimation globale

Somme des tailles (S = 1 j, M = 2,5 j, L = 4,5 j), hors tâches de ton côté :

| Étape | Tâches | Jours de développement |
|---|---|---|
| 0 · Préparer | 2 | ≈ 3.5 |
| 1 · Socle | 21 | ≈ 40.5 |
| 2 · Cœur métier | 21 | ≈ 53.5 |
| 3 · Site, RDV en ligne, rappels | 20 | ≈ 44 |
| 4 · Production et pilotes | 6 | ≈ 17.5 |
| **Total** | **70** | **≈ 159 jours** |

C'est une estimation de premier niveau. Il faut ajouter une marge de 20 à 30 % pour les imprévus et les retours des pilotes, soit environ :
- **9 à 10 mois** pour un développeur seul ;
- **5 à 6 mois** pour deux développeurs (un backend, un frontend), car les étapes 2 et 3 se parallélisent bien.

Les délais extérieurs (vérification Meta, hébergeur, juriste) se déroulent en parallèle, à condition d'être lancés tôt.
