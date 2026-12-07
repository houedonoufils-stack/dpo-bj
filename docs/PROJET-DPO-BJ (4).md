# dpo.bj et Sitael : documentation du projet

> Document de suivi pour l'équipe. Mis à jour le 07/12/2026.
> Les références (section 2.3, 3.0…) renvoient au cahier des charges de dpo.bj.
> Ce fichier est sur GitHub : **n'y écrivez jamais de mot de passe, de clé ou d'adresse IP de serveur.**

---

## 1. Ce que contient le projet

Un seul projet Laravel, qui sert **trois espaces** :

| Espace | Adresse | Technologie | Pour qui |
|---|---|---|---|
| **Site public dpo.bj** | `https://dpo.bj` | Blade (pages HTML) | Tout le monde : présentation, tarifs, diagnostic, Livre V, formulaires APDP, contact |
| **Sitael** (l'outil) | `https://dpo.bj/login` | React + Inertia | Les clients (organisations), leurs membres invités et les apprenants |
| **Back-office** | `https://dpo.bj/admin` | Filament | L'équipe dpo.bj : administrateurs et formateurs |

Aucun lien public ne mène au back-office.

### Les technologies en ligne

| Backend (serveur) | Frontend (navigateur) |
|---|---|
| PHP 8.4 | React 19 |
| Laravel 13 | TypeScript |
| Laravel Fortify (connexion, inscription, double authentification) | Inertia (côté React) |
| Filament 5 (back-office) | Tailwind CSS 4 |
| Inertia (côté Laravel) | Radix UI (composants) |
| dompdf (export PDF) et OpenSpout (export Excel) | lucide-react (icônes) |
| MySQL (base de données) | sonner (messages de confirmation) |
| Hostinger, avec une tâche cron | Blade (pages du site public dpo.bj) |

Sur le PC seulement : PostgreSQL (base de développement), Pest (tests, SQLite en mémoire), Larastan et Pint (qualité du code), Mailpit (e-mails de test), Vite (construction des fichiers JavaScript et CSS).

---

## 2. Les comptes et les utilisateurs

### Un seul compte, deux portes

Chaque personne a **un seul compte** (table `users`). Selon son rôle, elle entre par une porte ou par l'autre :

- **`/admin/login`** : le back-office, réservé à l'équipe dpo.bj ;
- **`/login`** : Sitael, pour les clients et les apprenants.

### Les rôles de l'équipe dpo.bj (colonne `role_plateforme`)

| Rôle | Ce qu'il peut faire |
|---|---|
| `admin` | Tout le back-office : formations, sessions, inscriptions, formateurs |
| `formateur` | Voir **ses** sessions, générer le code de présence du jour, pointer présent ou absent, recevoir ses notifications |
| *(vide)* | Pas d'accès au back-office : c'est un client ou un apprenant de Sitael |

Règle de sécurité : `role_plateforme` ne peut **jamais** être rempli par un formulaire. Il est donné seulement par le code (`forceFill`).
Un formateur est créé par l'admin et reçoit un e-mail pour choisir son mot de passe.

### Les utilisateurs de Sitael (cahier des charges, section 2.3)

Sitael travaille **par organisation** (dans le code : une « équipe », *team*). Dans chaque organisation, un membre a **deux choses** : un **accès au compte** (l'argent et les membres) et un **rôle de conformité** (le travail APDP).

**Accès au compte** (`TeamRole`)

| Accès | Renommer | Abonnement | Inviter | Changer les rôles, retirer | Supprimer l'organisation |
|---|:-:|:-:|:-:|:-:|:-:|
| **Titulaire du compte** (le créateur) | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Administrateur de compte** | ✅ | ✅ | ✅ | ❌ | ❌ |
| **Membre** | ❌ | ❌ | ❌ | ❌ | ❌ |

**Rôle de conformité** (`RoleConformite`)

| Rôle | Consulter | Remplir les fiches | Valider et signer | Tout gérer (AIPD, violations…) | Présenter l'organisation |
|---|:-:|:-:|:-:|:-:|:-:|
| **Responsable du traitement** | ✅ | ✅ | ✅ | ❌ | ✅ |
| **DPO** | ✅ | ✅ | ❌ | ✅ | ✅ |
| **Référent métier** | ✅ | ✅ (ce qui lui est confié, plus tard) | ❌ | ❌ | ❌ |
| **Lecteur / auditeur** | ✅ | ❌ | ❌ | ❌ | ❌ |

Exemple : dans « Clinique Exemple », le directeur est Titulaire et Responsable du traitement ; la comptable est Administrateur et Lectrice ; le consultant dpo.bj est Membre et DPO ; la cheffe RH est Membre et Référente.

Règles du cahier :
- Sitael **bloque** le cumul « responsable du traitement » et « DPO » sur une même organisation (art. 431), et **signale** les autres cumuls à risque (direction informatique, direction générale, ressources humaines).
- La fiche du DPO enregistre ses qualités (art. 430), son statut (salarié ou prestataire), ses moyens et ses pièces justificatives.
- Technique prévue : rôles par organisation avec `spatie/laravel-permission` et des *Policies* ; séparation des organisations avec `stancl/tenancy` et la Row-Level Security de PostgreSQL.
- Création de compte (section 4.3) : compte d'essai de 15 jours, validé par e-mail ou SMS, puis un *onboarding* (secteur, taille, public ou privé, établi au Bénin ou non, DPO désigné ou non).

**L'apprenant** n'est pas un rôle du cahier : c'est une personne inscrite à une formation de l'Académie. Sitael web lui donne « l'accès aux formations de l'Académie » (section 3.0).
Une même personne peut être apprenant **et** membre d'une organisation.

À la création d'un compte, le code actuel crée un espace personnel (« Espace de … »).

### Deux espaces, deux menus, deux tableaux de bord (en place depuis le 04/12/2026)

Le sélecteur en haut du menu permet de passer d'un espace à l'autre :

| Espace choisi | Menu | Tableau de bord |
|---|---|---|
| **Espace personnel** | MA FORMATION : Tableau de bord, Mes formations, Mes attestations | Celui de l'apprenant (session en cours, code de présence) |
| **Une organisation** | CONFORMITÉ · NOM DE L'ORGANISATION : seulement les liens du rôle | Celui de l'organisation : « Mes actions », chiffres du registre, abonnement et utilisateurs (titulaire et administrateur seulement) |

Code : `app/Support/TableauOrganisation.php`, page `resources/js/pages/organisation/tableau-de-bord.tsx`.

### Le menu de l'organisation, selon le rôle (en place)

Le menu ne montre à chacun **que les liens de ses actions**. Les règles sont dans `app/Support/EspaceOrganisation.php`.

| Lien | Titulaire / Admin | Responsable | DPO | Référent | Lecteur |
|---|:-:|:-:|:-:|:-:|:-:|
| Tableau de bord | ✅ | ✅ | ✅ | ✅ | ✅ |
| Mon organisation (membres, rôles) | ✅ | ✅ | ✅ | ✅ | ✅ |
| Fiche de l'organisation (onboarding) | | ✅ | ✅ | | |
| Registre | | ✅ | ✅ | ✅ | ✅ |
| Tâches | | ✅ | ✅ | ✅ | ✅ |
| Fiches à valider | | ✅ | | | |
| Mes fiches à remplir | | | | ✅ | |
| Formalités APDP *(bientôt, étape C)* | | | ✅ | | |
| Abonnement | ✅ | | | | |

Une personne qui a deux rôles voit les liens des deux. Sur téléphone, le menu s'ouvre avec le bouton **☰ Menu**, en haut à gauche.

### Le registre des traitements (cahier §3.1, en place)

**Les fiches**
- Créées depuis l'onboarding, préremplies selon le secteur (`config/registre.php`, durées marquées « à confirmer »).
- Une fiche suit le formulaire de l'APDP et les champs de l'art. 409, avec la base légale (art. 389), la complétude et des contrôles de cohérence.
- Dispense du registre pour les PME (art. 435) calculée, avec la recommandation de le tenir quand même.
- Le responsable et le DPO créent les fiches et peuvent les **confier** à un référent.

**Le circuit de validation**

Brouillon → **Envoyer** (référent, responsable ou DPO) → À vérifier → **Vérifier** (DPO) → À valider → **Valider et signer** (responsable) → Validée. Le DPO ou le responsable peut **renvoyer** la fiche avec un commentaire obligatoire.

- On ne peut envoyer que si les champs obligatoires de l'art. 409 sont remplis.
- *Proposition* : sans DPO dans l'organisation, la fiche va directement chez le responsable.
- Une fiche **à valider** ou **validée** ne se modifie plus. Pour la changer : **Modifier (nouvelle version)**.
- Chaque étape est inscrite dans un **journal** qu'on ne peut pas modifier (qui, quoi, quand, commentaire), et la personne suivante reçoit une alerte 🔔.

**Les versions** : à chaque signature, Sitael garde une **copie figée** de la fiche. Le lien « voir les versions » montre chaque version, ce qui a changé (ancien texte barré, nouveau en vert), et ce qui a changé depuis la dernière signature.

**La modification substantielle** : pour ouvrir une nouvelle version, on choisit le type (extension, réduction, modification, renouvellement) et un motif. À la signature, si un champ substantiel a changé, Sitael prépare un **brouillon d'engagement de conformité** et crée une **tâche** « Déposer l'engagement » pour le DPO (sinon le responsable), à 30 jours.
- *Proposition* : champs substantiels = finalité, base légale, personnes concernées, catégories de données, données sensibles, destinataires, sous-traitants, durée de conservation, transfert hors du Bénin (`app/Support/ModificationSubstantielle.php`).

**La page Tâches** : chacun voit ses tâches ; le DPO et le responsable voient toutes celles de l'organisation. Terminer « Déposer l'engagement » demande la date de dépôt à l'APDP. Les tâches à faire apparaissent aussi dans « Mes actions ».

**L'export** : boutons **Exporter en PDF** et **Exporter en Excel** sur la page Registre, pour le responsable et le DPO (*proposition*). Le PDF rappelle que seules les fiches validées engagent le responsable et qu'il ne remplace pas un récépissé de l'APDP. Dans l'Excel, chaque cellule est écrite comme du texte (aucune formule possible).

### Les notifications 🔔 (en place)

Une cloche en haut à droite de chaque page de Sitael, avec le nombre de notifications non lues. Chacun ne reçoit que les siennes. Elles restent dans Sitael (pas d'e-mail) et ne contiennent **aucun nom de personne**.

| Quand | Qui la reçoit |
|---|---|
| Une invitation est acceptée : « Un nouveau membre a rejoint « X » (rôle) » | Le titulaire et les administrateurs |
| On rejoint une organisation : « Vous avez rejoint « X » comme … » | La personne elle-même |
| L'essai gratuit se termine dans 3 jours, puis le jour même (sans abonnement payé) | Le titulaire et les administrateurs |
| Fiche envoyée : « Fiche à vérifier » | Le DPO (ou le responsable s'il n'y a pas de DPO) |
| Fiche vérifiée : « Fiche à valider » | Le responsable |
| Fiche validée, ou renvoyée avec un commentaire | Le référent de la fiche, sinon la personne qui l'a créée |
| Modification substantielle : « Engagement de conformité à déposer » | Le DPO (ou le responsable) |

On ne reçoit jamais d'alerte pour sa propre action.

Code : `app/Notifications/AlerteSitael.php` (une seule classe pour toutes les alertes), commande `sitael:rappels-essai`.

### Inviter un membre (en place)

1. Sur **Mon organisation**, le titulaire ou un administrateur clique sur **Inviter** : adresse e-mail, accès au compte, rôle de conformité.
2. La personne reçoit l'e-mail « Rejoindre l'organisation » (sans le nom de la personne qui invite).
3. Le lien envoie au bon endroit : **Créer un compte** (adresse déjà remplie et verrouillée) si elle n'a pas de compte, **Se connecter** sinon.
4. Un compte créé depuis l'invitation est **confirmé tout de suite** (le lien reçu prouve l'adresse) et l'invitation est **acceptée** : pas de deuxième e-mail.
5. La personne arrive sur **Se connecter**, se connecte, et entre dans l'organisation avec le menu de son rôle.
6. Si un **autre compte** est déjà connecté sur l'ordinateur, une page l'explique et propose « Me déconnecter et continuer ».

### Qui peut créer une organisation (en place)

- Un nouveau compte (client, apprenant) : **oui**.
- Le titulaire d'au moins une organisation : **oui** (par exemple pour une filiale).
- Une personne qui n'est entrée dans une organisation **que par invitation** : **non**. Le bouton « Nouvelle organisation » est caché, et le serveur refuse.

### L'onboarding d'une organisation (PROPOSITION, à valider par le boss)

Après la création d'une organisation, Sitael ouvre l'onboarding (`/{organisation}/demarrage`, lien « Fiche de l'organisation » dans le menu) :

1. **Votre organisation** : 5 questions à cliquer (secteur, taille, privé ou public, établie au Bénin, DPO désigné). Le panneau « Ce que Sitael en déduit » se met à jour à chaque réponse.
2. **Vos traitements** : Sitael propose les traitements habituels du secteur, plus ceux de toute organisation (personnel et paie, vidéosurveillance, clients, site web). On coche ceux que l'on fait. Chacun porte la formalité probable : AUTORISATION (art. 407) ou DÉCLARATION (art. 405).
3. **Vos formalités** : viendra avec l'étape C (formalités APDP). Pour l'instant, la fin de l'étape 2 crée les fiches du registre et ouvre la page Registre.

Choix faits par défaut, que le boss peut corriger :
- **11 secteurs** : les 8 de la page « Secteurs » du site, plus commerce, association ou ONG, et « autre ». Liste dans `config/onboarding.php`.
- **Pas obligatoire** : lien « Je répondrai plus tard ». Tant que ce n'est pas fait, la page de l'organisation affiche un rappel.
- **Traitements types** : repris des fiches secteurs du site (`config/secteurs.php`), dans `config/onboarding.php`.
- Seuls le **responsable du traitement** et le **DPO** répondent (c'est de la conformité, pas de l'administration du compte).
- Changer de secteur efface les traitements cochés.

⚠️ Les formalités et les articles affichés sont **indicatifs** : à faire valider par un juriste avant d'ouvrir Sitael à de vrais clients. Les règles de déduction sont dans `app/Support/Onboarding.php`.

---

## 3. Les formations (l'Académie)

### Les éléments

- **Formation** : le contenu (titre, durée, public…). Exemple : `ADB-DPO`.
- **Session** : une date de début et de fin, un formateur, un lien de visio, un nombre de places.
- **Inscription** : une personne inscrite à une session (nom, e-mail, et le compte lié s'il existe).
- **Présence** : une par inscrit et par jour (présent ou absent, par code ou pointée par le formateur).
- **Code de présence** : 6 chiffres, un par session et par jour, valable 15 minutes.

### Le déroulement d'une journée de formation

1. Le formateur ouvre son tableau de bord dans le back-office et clique sur **« Générer le code »**.
2. Il écrit le code dans la discussion de la visio.
3. Chaque apprenant le saisit dans son tableau de bord Sitael : sa présence est enregistrée.
4. Le formateur voit le compteur « X / Y l'ont saisi » et peut pointer à la main un retardataire.

### Comment une inscription est reliée à un compte

Aujourd'hui, l'admin peut inscrire une personne **avec son adresse e-mail**, même si elle n'a pas encore de compte.
Quand cette personne crée son compte Sitael **avec la même adresse** et **confirme son e-mail** (en cliquant sur le lien reçu), l'inscription s'attache automatiquement à son compte.
La confirmation est obligatoire : sinon, quelqu'un pourrait créer un compte avec l'adresse d'un autre et voir sa formation.

**À venir** (demande du boss) : l'apprenant **s'inscrit lui-même** à une formation (voir section 7).

### Ce que dit le cahier sur l'Académie

- Le **site dpo.bj** présente le « catalogue des six formations, calendrier des sessions, **inscription et paiement** » (section 4.1).
- **Sitael web** donne « l'accès aux formations de l'Académie » (section 3.0).
- Le **mode formation** (Sitael sur une organisation fictive, pour les travaux pratiques) est prévu en **P2** (section 5.2).
- Les formateurs sont rémunérés par session sur les recettes d'inscription.
- **Décision du boss (01/12/2026)** : la formation est retirée du menu du site et se gère dans Sitael. À confirmer : l'inscription et le paiement se font-ils dans Sitael ou sur le site, comme le prévoit le cahier ?

---

## 4. Les offres (page Tarifs)

Prix **HT par an** (« 12 mois payés 10 »), TVA 18 % en plus, essai gratuit de 15 jours.

| Offre | Prix | Contenu principal |
|---|---|---|
| Basic | 50 000 F | 1 formulaire APDP, 1 utilisateur, cartographie, accompagnement, DPO externe |
| Essentiel | 100 000 F | 3 formulaires, 3 utilisateurs |
| Avancé | 200 000 F | 5 formulaires, 5 utilisateurs, injonctions APDP, rapport annuel, formation |
| Pro | 400 000 F | Tous formulaires, 10 utilisateurs, registre, violations, audit et AIPD |

Le détail est dans `config/tarifs.php`. Le bouton « Choisir » transmet l'offre à l'inscription (`/register?offre=basic`).

### L'abonnement dans Sitael (en place, sans paiement en ligne)

- Page **Abonnement** (`/organisations/{organisation}/abonnement`), ouverte depuis le menu ou le bouton « Choisir une offre » de **Mon organisation**. Réservée au titulaire et aux administrateurs du compte.
- On choisit une offre : elle est enregistrée « en attente de paiement », au prix **calculé par le serveur** (HT, TVA 18 %, TTC, dans `app/Support/Tarifs.php`), puis un **récapitulatif** s'affiche.
- Le bouton « Payer par Mobile Money » est **désactivé** : en attendant, le client écrit à l'adresse de facturation (`DPO_EMAIL_FACTURATION` dans le `.env`).
- Chaque abonnement garde le prix payé (table `abonnements`), même si les tarifs changent plus tard.

### Les limites par offre

- **Nombre d'utilisateurs (en place)** : Basic 1, Essentiel 3, Avancé 5, Pro 10 ; **3 pendant l'essai**. On compte les membres (titulaire compris) et les invitations en attente, **sans le DPO** (décision du 04/12/2026, à confirmer par le boss).
  - À la limite, une invitation de plus est refusée avec un message ; un DPO peut toujours être invité.
  - Un DPO ne peut pas passer à un autre rôle si l'offre est pleine (sinon il entrerait dans le compte).
  - Les membres déjà présents ne sont jamais retirés : une organisation au-dessus de sa limite garde ses membres, mais ne peut plus en ajouter.
  - **Mon organisation** affiche le compteur « Utilisateurs : 2 / 3 ». Réglages : `max_utilisateurs` dans `config/tarifs.php`, `essai_max_utilisateurs` dans `config/sitael.php`.
- Les **modules réservés** (registre, violations, audit et AIPD pour le Pro ; injonctions et rapport annuel à partir de l'Avancé) seront limités quand ces modules existeront.
- Le **nombre de formulaires APDP** (1, 3, 5, tous) viendra avec les formalités.

### Grille du site et cahier des charges (comparaison du 04/12/2026)

La grille du boss remplace celle du cahier (§4.2), qui ne donnait que des propositions de prix. Quatre points sont à confirmer avec lui :
1. **« Registre des traitements » seulement dans l'offre Pro**, alors que le cahier le met en P1 et que la loi l'impose (art. 435, sauf dispense des PME). Aujourd'hui, toutes les offres ont le registre dans Sitael.
2. **« Gestion des violations » seulement dans l'offre Pro**, alors que toute entreprise doit prévenir l'APDP en cas de violation (dépliant du boss).
3. L'offre **« Cabinet DPO »** du cahier (plusieurs organisations, vue consolidée) n'est pas sur le site.
4. La limite de **formulaires APDP** par offre n'est pas dans le cahier (c'est le modèle du boss) : Sitael ne la contrôle pas encore.

⚠️ Le site annonce des modules qui n'existent pas encore (AIPD, violations, rapport annuel, injonctions). Avant l'ouverture au public, il faut les construire ou les marquer « bientôt ».

---

## 5. Travailler sur le projet

### Lancer le projet sur le PC

Deux terminaux :

```
mailpit            (les e-mails de test, visibles sur http://localhost:8025)
composer run dev   (dans le dossier du projet : le site, Vite et la file d'attente des e-mails)
```

Dans le `.env` **du PC** : `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025` (Mailpit). Après un changement du `.env`, `php artisan optimize:clear` puis redémarrer `composer run dev`. Un e-mail qui a échoué se renvoie avec `php artisan queue:retry all`.

Pour tester les comptes invités : ouvrir le lien de l'invitation dans une **fenêtre privée**.

Si PostgreSQL ne répond pas : `services.msc`, puis démarrer le service **postgresql**.

### Avant chaque commit

```
php artisan test
npm run build      (si un fichier de resources/js ou resources/css/app.css a changé)
git add .
git commit -m "..."
git push
```

### Déployer sur le serveur (Hostinger, en SSH)

Une commande à la fois, **sans copier l'invite** :

```
cd ~/domains/houedonou.com/dpo-bj
git pull
composer install --no-dev --optimize-autoloader --no-scripts   (seulement si composer.json ou composer.lock a changé)
php artisan package:discover --ansi                              (seulement après composer install)
php artisan migrate --force                                      (à lancer à chaque fois : « Nothing to migrate » s'il n'y a rien)
php artisan optimize:clear
php artisan optimize
```

Puis recharger le site avec **Ctrl + F5**.

- `--no-scripts` : Hostinger désactive `proc_open`, dont Composer a besoin pour lancer ses commandes automatiques. On lance donc nous-mêmes `package:discover`.
- Oublier `migrate --force` donne une **erreur 500** sur les nouvelles pages (table manquante).
- Une erreur en ligne se lit en une ligne : `grep "ERROR" storage/logs/laravel.log | tail -1 | cut -c1-300`.

### Règles à retenir

- `php artisan optimize` : **seulement sur le serveur**. Sur le PC, seulement `php artisan optimize:clear`.
- Après toute modification du `.env` du serveur : `optimize:clear` puis `optimize`.
- Les majuscules comptent sur le serveur (Linux) : `App\Filament\Pages` = dossier `app/Filament/Pages`.
- Le serveur ne peut pas lancer `npm` : les fichiers construits (`public/build`) partent avec Git.
- Le `.env` n'est **jamais** envoyé sur GitHub. Les mots de passe ne s'écrivent nulle part ailleurs.
- Le site de test ne contient que des **données fictives**.
- Après avoir créé une migration, lancer `php artisan migrate:status` : la nouvelle ligne doit apparaître en **Pending**. Sinon, le fichier est mal nommé (un `.ph` au lieu de `.php`, par exemple).
- Dans les tests Pest, les fonctions d'aide sont **globales** : donner un préfixe propre au fichier (`tdb…`, `cv…`, `ms…`), sinon « Cannot redeclare function ».
- Sur Windows, installer un paquet sans version : `composer require nom/paquet` (PowerShell retire le caractère `^`).
- La mémoire des tests est fixée à 512 Mo dans `phpunit.xml` (l'export PDF en a besoin).
- Pour un téléchargement de fichier dans une page React : un lien `<a href>`, jamais `<Link>` d'Inertia.

---

## 6. Hébergement et e-mails

- Hébergeur : **Hostinger**, hors du Bénin. Ce transfert doit faire l'objet d'une **formalité auprès de l'APDP** (art. 391), en attente.
- Domaine `dpo.bj` (acheté chez TSD), relié à Hostinger, HTTPS actif.
- E-mails envoyés depuis `dpo@houedonou.com` (SMTP Hostinger) : invitations des formateurs et des membres, confirmation d'e-mail, mot de passe oublié.

### Les tâches automatiques (tâche cron, en place depuis le 04/12/2026)

Une seule tâche cron dans hPanel (**Avancé → Tâches Cron**, type Personnalisé, `* * * * *`) :

```
/usr/bin/php <chemin du projet, réponse de pwd>/artisan schedule:run
```

Elle lance chaque minute le planificateur de Laravel (`routes/console.php`). Pour voir ce qui est prévu : `php artisan schedule:list`.

| Quand | Tâche |
|---|---|
| Chaque minute | Envoi des e-mails en attente (`queue:work --stop-when-empty`) |
| Chaque matin à 8 h (heure du Bénin) | Rappels de fin d'essai |
| Chaque nuit | Suppression des invitations expirées et des demandes de contact de plus de 3 ans |

Hostinger refuse les caractères spéciaux (`>`, `2>&1`) dans la commande d'une tâche cron.

### Les cookies du site (relevé du 07/12/2026)

dpo.bj dépose **4 cookies**, tous internes et techniques. Aucun cookie de publicité, de mesure d'audience ou de réseau social : **pas de bandeau nécessaire** (règles de la CNIL, à confirmer avec l'APDP).

| Cookie | Rôle | Catégorie |
|---|---|---|
| `dpobj-session` | Garde la connexion (HttpOnly, Secure) | Authentification |
| `XSRF-TOKEN` | Protège les formulaires contre les attaques CSRF | Sécurité |
| `appearance` | Retient le thème choisi | Préférence d'interface |
| `sidebar_state` | Retient si le menu est ouvert ou fermé | Préférence d'interface |

Propositions : une page « Cookies » avec ce tableau et un lien dans le pied de page ; si le boss veut des statistiques, **Matomo hébergé chez nous et sans cookie** (prévu par le cahier), jamais Google Analytics. Ajouter une vidéo YouTube, un bouton Facebook ou une carte Google Maps intégrés rendrait le bandeau obligatoire : mettre plutôt un simple lien.

Étude complète : document « Benchmark Europe : sites DPO, mentions légales, cookies et outils de conformité » (07/12/2026).

---

## 7. Décisions prises

| Date | Décision |
|---|---|
| 02/12/2026 | Hébergement chez **Hostinger** avec **MySQL**, à la place de PostgreSQL et d'un hébergement au Bénin prévus par le cahier. Pas de Row-Level Security : la séparation des organisations est assurée **dans le code** (chaque requête limitée à l'organisation de l'utilisateur), avec des tests. |
| 02/12/2026 | Sitael commence par **les organisations et les 5 rôles**. |
| 02/12/2026 | Méthode de travail : on code une **proposition** déjà en place, le boss la regarde et corrige. |
| 03/12/2026 | L'onboarding est réservé au **responsable du traitement** et au **DPO**. |
| 03/12/2026 | Les organisations sortent des Paramètres : menu **Mon organisation**, sélecteur d'organisation en français. Les Paramètres gardent Profil, Sécurité, Apparence. |
| 03/12/2026 | Page **Abonnement** dans Sitael (choix de l'offre, récapitulatif), réservée au titulaire et aux administrateurs. Paiement en ligne à venir. |
| 03/12/2026 | Le tableau de bord reste celui de la formation ; c'est le **menu** qui montre à chacun les actions de son rôle. |
| 03/12/2026 | Une personne invitée ne peut pas créer d'organisation. |
| 04/12/2026 | Invitation : lien qui envoie au bon endroit, adresse pré-remplie, compte confirmé par l'invitation, connexion après l'inscription. |
| 04/12/2026 | Le DPO de dpo.bj ne compte pas dans le nombre d'utilisateurs de l'offre (à confirmer par le boss). |
| 04/12/2026 | Notifications 🔔 dans Sitael (nouveau membre, bienvenue, fin d'essai), sans nom de personne et sans e-mail. |
| 04/12/2026 | Limite d'utilisateurs par offre appliquée (3 pendant l'essai), sans compter le DPO. |
| 04/12/2026 | Tâche cron configurée sur Hostinger : e-mails chaque minute, rappels à 8 h (heure du Bénin), nettoyage chaque nuit. |
| 04/12/2026 | Registre des traitements (étape A) : fiches créées depuis l'onboarding, filtres par rôle. |
| 04/12/2026 | Un menu et un tableau de bord par espace : formation (personnel) ou conformité (organisation). |
| 04/12/2026 | Circuit de validation (étape B) : envoyer, vérifier, valider et signer, renvoyer avec commentaire, journal et alertes. |
| 04/12/2026 | On respecte le cahier des charges : chaque fonction cite sa section, et ce qui n'y est pas est marqué **proposition** et ajouté aux questions du boss. |
| 04/12/2026 | Avant l'étape C, on complète les 3 manques du §3.1 : versions, modification substantielle, export. |
| 07/12/2026 | Versions signées, engagement de conformité et tâches, export PDF et Excel : en place et en ligne (337 tests). |

## 8. Ce qui reste à faire

### Sitael, espace apprenant
- [ ] **Inscription de l'apprenant lui-même à une formation** (catalogue des sessions ouvertes, places restantes, paiement)
- [ ] Ressources (manuels, vidéos), quiz, attestations avec QR code et page de vérification
- [ ] Mode formation : Sitael sur une organisation fictive

### Sitael, outil de conformité
- [x] Organisations et **5 rôles** (administrateur de compte, responsable du traitement, DPO, référent métier, lecteur), avec le blocage du cumul responsable / DPO
- [x] *Onboarding* de l'organisation, étapes 1 et 2 (proposition à valider)
- [x] Menu selon le rôle, « Mon organisation » hors des Paramètres
- [x] Invitation des membres (lien intelligent, adresse pré-remplie)
- [x] Page Abonnement : choix de l'offre et récapitulatif
- [x] Registre des traitements, avec « confié à » pour les référents (§3.1)
- [x] Circuit de validation, journal et alertes
- [x] Un menu et un tableau de bord par espace (personnel ou organisation)
- [x] Historique des versions signées, avec comparaison (§3.1)
- [x] Modification substantielle : tâche et brouillon d'engagement de conformité (§3.1)
- [x] Page Tâches (début du §3.12)
- [x] Export du registre en PDF et en Excel (§3.1)
- [ ] **Étape C : formalités APDP (§3.2)** : régime de chaque traitement, dossiers (déclaration simple, vidéosurveillance, plateforme ou application, autorisation), suivi du dépôt « façon suivi de colis », délais de l'art. 412 (J+45, J+60, prorogation de 30 jours), « non autorisé à démarrer » / « en attente de récépissé », formulaire officiel d'engagement de conformité
- [ ] Contrôles de cohérence à compléter (§3.1) : transfert sans autorisation, données sensibles sans exception, AIPD requise
- [ ] Relances des tâches par e-mail ou SMS (§3.12)
- [ ] AIPD, demandes de droits, violations, sous-traitants (cahier)
- [x] Limite d'utilisateurs par offre (le DPO n'est pas compté)
- [ ] Limites par offre : modules réservés, nombre de formulaires
- [ ] Paiement en ligne (Mobile Money : FedaPay ou KKiapay, à choisir) et factures
- [ ] Écran « Sitael verrouillé » à la fin de l'essai sans abonnement
- [x] Notifications 🔔 dans Sitael (nouveau membre, bienvenue, fin d'essai) ; plus tard : fiche confiée, délais APDP…
- [x] Bouton ☰ « Menu » sur téléphone
- [ ] Essai gratuit donné une seule fois par personne
- [ ] DPO de dpo.bj ajouté automatiquement aux organisations abonnées

### Back-office
- [ ] Vue de toutes les organisations clientes (offre, essai, onboarding, DPO attribué)
- [ ] Page « Comptes » pour l'administrateur (voir et supprimer un compte, avec confirmation)

### Serveur
- [ ] Vérifier la base utilisée en ligne (`grep DB_CONNECTION .env`) et passer à **MySQL** si c'est encore SQLite
- [x] Tâche cron : file d'attente des e-mails et tâches planifiées (04/12/2026)

### Décisions attendues du boss
- [ ] Onboarding : liste des secteurs, onboarding obligatoire ou non, traitements types de chaque secteur
- [ ] Paiement : **FedaPay ou KKiapay** ? Ouverture du compte marchand (les clés iront seulement dans le `.env`)
- [ ] Factures à chaque paiement (e-MECeF de la DGI, à voir avec le fiscaliste)
- [ ] Une personne peut-elle créer **plusieurs organisations** (filiales), chacune avec son abonnement ? Prix réduit pour un groupe ?
- [ ] **Essai gratuit** : une seule fois par personne, ou une fois par organisation ?
- [ ] Le DPO de dpo.bj compte-t-il dans le nombre d'utilisateurs ? (aujourd'hui : non)
- [ ] Un consultant DPO attitré par client, ou partagé ?
- [ ] L'administrateur de compte peut-il changer les rôles et retirer des membres ? (aujourd'hui : seul le titulaire)
- [ ] Un seul **responsable du traitement** par organisation ? (aujourd'hui : plusieurs sont possibles)
- [ ] Limite de **3 utilisateurs pendant l'essai** : à confirmer
- [ ] Juriste : valider les formalités (autorisation ou déclaration) et les articles affichés par l'onboarding
- [ ] Prix par an ou par mois, public cible de chaque offre
- [ ] Adresse `contact@dpo.bj` : existe-t-elle ?
- [ ] Formalité APDP pour le transfert vers Hostinger
- [ ] Adresse de l'hébergeur, pays des serveurs, ville du tribunal, durée de conservation des données de formation
- [ ] Carte « La formation » de l'accueil, qui mène encore à `/academie`
- [ ] Adresse de Sitael : le cahier prévoit `app.dpo.bj` (aujourd'hui `dpo.bj/login`)
- [ ] Adresses e-mail prévues par le cahier : contact@, support@, facturation@ et dpo@dpo.bj
- [ ] Circuit : l'étape « Le DPO vérifie » est-elle voulue ? (*proposition*, le cahier dit seulement que le référent renseigne et que le responsable valide)
- [ ] Modification substantielle : liste des champs substantiels et échéance de 30 jours
- [ ] Export du registre : seulement le responsable et le DPO, ou aussi le lecteur / auditeur ?
- [ ] Grille de tarifs : registre et violations seulement en Pro ? offre « Cabinet DPO » maintenue ? (voir section 4)
- [ ] Formulaire officiel d'engagement de conformité de l'APDP : à récupérer
- [ ] Suivi des dossiers « façon colis » et notifications **SMS** (présentations du boss) : quel fournisseur de SMS ?
- [ ] Double authentification : obligatoire ou facultative ?
- [ ] Contenus de formation venus du **Togo** (loi 2019-014, IPDCP) et du RGPD : à adapter au Bénin avant publication
- [ ] Montant des sanctions : art. 454 (dépliant) ou art. 455 (cahier) ? À vérifier par le juriste
- [ ] Cookies : page « Cookies », mesure d'audience (Matomo sans cookie ?), directeur de publication pour les mentions légales

