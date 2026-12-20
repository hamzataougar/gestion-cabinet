# Tester Tabib Pro en local

## 1. Démarrer

```bash
cd ~/projects/tabib-pro
make up          # démarre tous les services (première fois : quelques minutes)
make demo-reset  # données de démonstration propres (≈ 1 min)
```

À relancer avant chaque séance de test : `make demo-reset` remet tout à zéro, y compris les e-mails de test.

## 2. Adresses

| Adresse | Ce que c'est |
|---|---|
| http://app.tabibpro.localhost | Tableau de bord du cabinet et back-office |
| http://dr-bennani.tabibpro.localhost | Site public du Dr Salma Bennani (Casablanca) |
| http://dr-tahiri.tabibpro.localhost | Site public du Dr Youssef Tahiri, pédiatre (Rabat) |
| http://dr-chraibi.tabibpro.localhost | Site public du Dr Nawal Chraibi, gynécologue (Marrakech) |
| http://mail.tabibpro.localhost | Boîte de réception de test : invitations, mots de passe oubliés |

## 3. Comptes

Mot de passe de tous les comptes : `password`

| Compte | Rôle | Pour tester |
|---|---|---|
| `admin@tabibpro.ma` | Équipe Tabib Pro | Back-office : ouvrir un cabinet, renouveler, suspendre |
| `dr.bennani@demo.tabibpro.ma` | Médecin titulaire, Casablanca | Consultation, ordonnance, site, paramètres, statistiques |
| `secretariat@demo.tabibpro.ma` | Secrétaire du Dr Bennani | Accueil, agenda, liste d'appels, demandes en ligne, facturation (sans dossier médical) |
| `dr-tahiri@demo.tabibpro.ma` | Pédiatre, Rabat | Un autre cabinet : on n'y voit aucun patient du Dr Bennani |
| `dr-alami@demo.tabibpro.ma` | Seconde pédiatre du cabinet de Rabat | Agenda à deux praticiens |
| `comptable@demo.tabibpro.ma` | Comptable de deux cabinets (Rabat et Marrakech) | Facturation seule, changement de cabinet en haut à gauche |
| `dr-chraibi@demo.tabibpro.ma` | Gynécologue, Marrakech | Alerte « forfait bientôt échu » |

Le cabinet du Dr Mehdi Benali (Tanger) est vendu mais pas encore activé : son invitation est visible dans le back-office.

Toutes ces personnes et ces cabinets sont fictifs : les noms, numéros, adresses e-mail et numéros INPE sont inventés. La liste des médicaments, elle, est le vrai référentiel CNOPS (5 917 médicaments). L'application n'envoie aucun message elle-même.

> **Attention** : les numéros de téléphone sont inventés, mais certains peuvent appartenir à de vraies personnes. Sur la page « Appels », ne lancez pas l'appel et n'envoyez pas le message WhatsApp. Pour un essai réel, mettez votre propre numéro dans la fiche d'un patient.

## 4. Les vidéos, dans l'ordre

Dossier : `e2e/videos/out/`. Elles s'ouvrent dans Chrome, Firefox ou VLC. Chaque vidéo enchaîne sur la précédente : pour reproduire à la main, faites `make demo-reset`, puis suivez-les dans l'ordre.

1. **Ouvrir un cabinet client** (back-office) : lire le tableau et ses alertes, créer le cabinet du Dr Amine Lazrak à Fès, renouveler un forfait.
2. **Le médecin active son compte** : e-mail d'invitation, mot de passe, coordonnées du cabinet, présentation, mise en ligne du site.
3. **Le patient prend rendez-vous** : site du Dr Bennani, choix du motif et du créneau, envoi de la demande, conseils santé, version arabe.
4. **La journée du secrétariat** : valider la demande de la vidéo 3, accueillir un patient, planifier un rendez-vous par téléphone, prévenir et rappeler les patients avec la liste « Appels », agenda, dossiers, messages.
5. **La consultation** : constantes et observation, ordonnance avec la base des médicaments, demande d'analyses imprimée, message WhatsApp prêt à envoyer, signature, encaissement.
6. **Le médecin modifie son site** : textes, nouveau soin, couleur, publication, statistiques.
7. **Équipe, sécurité et arabe** : inviter une collègue, activer la double authentification, l'exiger de toute l'équipe, consulter le journal des accès, passer en arabe.
8. **Agenda partagé, dossiers et données** : déplacer un rendez-vous à la souris, corriger un dossier, joindre un fichier, ajouter un cachet et un tarif, exporter les données, changer de cabinet en tant que comptable.

Pour la vidéo 7 à la main : il faut une application d'authentification sur votre téléphone (Google Authenticator, Microsoft Authenticator ou Authy). Si vous ne voulez pas la garder activée, `make demo-reset` la retire.

## 5. À essayer aussi

- **Liste d'appels** : compte de la secrétaire → « Appels ». Notez « Confirmé », « Pas de réponse », « Déplacer » ou « Annule », puis imprimez la liste.
- **Prévenir d'un changement** : déplacez ou annulez un rendez-vous dans l'agenda. Le patient apparaît en haut de « Appels ».
- **Message de rappel** : compte du Dr Bennani → Paramètres → Message de rappel. Ajoutez par exemple « Apportez vos analyses », puis ouvrez « Appels ».
- **Modèles d'ordonnance** : compte du Dr Bennani → Ordonnances → Modèles, puis « Nouvelle ordonnance ».
- **Logo, signature et cachet** : compte du Dr Bennani → Ordonnances → Imprimer. Les images se changent dans Paramètres.
- **Certificats, radios et analyses** : dans une consultation, « Certificats et examens ». Cochez les examens, ou ajoutez le diagnostic et les médicaments prescrits au certificat, puis imprimez.
- **Pièces jointes** : dossier de Youssef El Amrani, carte « Pièces jointes ».
- **Archiver un patient** : dossier → Gestion du dossier. Il passe dans « Dossiers archivés » et peut être restauré.
- **Pages légales** : liens en bas de chaque site public.

## 6. Regénérer les vidéos

```bash
make videos   # ≈ 20 min : remet les données à zéro, enregistre les 8 vidéos, puis remet à zéro
```

Les scripts sont dans `e2e/videos/` (un fichier par vidéo).
