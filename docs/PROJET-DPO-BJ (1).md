# dpo.bj et Sitael : documentation du projet

> Document de suivi pour l'équipe. Mis à jour le 02/12/2026.
> Les références (section 2.3, 3.0…) renvoient au cahier des charges de dpo.bj.
> Ce fichier est sur GitHub : **n'y écrivez jamais de mot de passe, de clé ou d'adresse IP de serveur.**

---

## 1. Ce que contient le projet

Un seul projet Laravel, qui sert **trois espaces** :

| Espace | Adresse | Technologie | Pour qui |
|---|---|---|---|
| **Site public dpo.bj** | `https://dpo.bj` | Blade (pages HTML) | Tout le monde : présentation, tarifs, diagnostic, Livre V, formulaires APDP, contact |
| **Sitael** (l'outil) | `https://dpo.bj/login` | React + Inertia | Les clients (organisations) et les apprenants |
| **Back-office** | `https://dpo.bj/admin` | Filament | L'équipe dpo.bj : administrateurs et formateurs |

Aucun lien public ne mène au back-office.

**Technique** : Laravel 13, PHP 8.4, Filament 5, Inertia React, Fortify (connexion), Pest (tests).
Base de données : PostgreSQL sur le PC, MySQL sur le serveur, SQLite en mémoire pour les tests.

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

Sitael travaille **par organisation** (dans le code : une « équipe », *team*). Dans chaque organisation, un utilisateur a **un rôle** :

| Rôle | Droits |
|---|---|
| **Administrateur de compte** | Abonnement, facturation, organisations, utilisateurs |
| **Responsable du traitement** | Valide les fiches et signe les dossiers APDP ; ne peut pas être DPO de son organisme |
| **DPO** | Accès complet aux organisations qui lui sont assignées : registre, demandes, AIPD, violations, rapport annuel, signalements |
| **Référent métier** | Renseigne les fiches et les tâches qui lui sont attribuées |
| **Lecteur / auditeur** | Consultation seule |

Règles du cahier :
- Sitael **bloque** le cumul « responsable du traitement » et « DPO » sur une même organisation (art. 431), et **signale** les autres cumuls à risque (direction informatique, direction générale, ressources humaines).
- La fiche du DPO enregistre ses qualités (art. 430), son statut (salarié ou prestataire), ses moyens et ses pièces justificatives.
- Technique prévue : rôles par organisation avec `spatie/laravel-permission` et des *Policies* ; séparation des organisations avec `stancl/tenancy` et la Row-Level Security de PostgreSQL.
- Création de compte (section 4.3) : compte d'essai de 15 jours, validé par e-mail ou SMS, puis un *onboarding* (secteur, taille, public ou privé, établi au Bénin ou non, DPO désigné ou non).

**L'apprenant** n'est pas un rôle du cahier : c'est une personne inscrite à une formation de l'Académie. Sitael web lui donne « l'accès aux formations de l'Académie » (section 3.0).
Une même personne peut être apprenant **et** membre d'une organisation.

À la création d'un compte, le code actuel crée un espace personnel (« Espace de … »).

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

---

## 5. Travailler sur le projet

### Lancer le projet sur le PC

Deux terminaux dans le dossier du projet :

```
php artisan serve
npm run dev
```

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
php artisan optimize:clear
php artisan migrate --force        (seulement s'il y a une nouvelle migration)
php artisan optimize
```

Puis recharger le site avec **Ctrl + F5**.

### Règles à retenir

- `php artisan optimize` : **seulement sur le serveur**. Sur le PC, seulement `php artisan optimize:clear`.
- Après toute modification du `.env` du serveur : `optimize:clear` puis `optimize`.
- Les majuscules comptent sur le serveur (Linux) : `App\Filament\Pages` = dossier `app/Filament/Pages`.
- Le serveur ne peut pas lancer `npm` : les fichiers construits (`public/build`) partent avec Git.
- Le `.env` n'est **jamais** envoyé sur GitHub. Les mots de passe ne s'écrivent nulle part ailleurs.
- Le site de test ne contient que des **données fictives**.

---

## 6. Hébergement et e-mails

- Hébergeur : **Hostinger**, hors du Bénin. Ce transfert doit faire l'objet d'une **formalité auprès de l'APDP** (art. 391), en attente.
- Domaine `dpo.bj` (acheté chez TSD), relié à Hostinger, HTTPS actif.
- E-mails envoyés depuis `dpo@houedonou.com` (SMTP Hostinger) : invitations des formateurs, confirmation d'e-mail, mot de passe oublié.

---

## 7. Ce qui reste à faire

### Sitael, espace apprenant
- [ ] **Inscription de l'apprenant lui-même à une formation** (catalogue des sessions ouvertes, places restantes, paiement)
- [ ] Ressources (manuels, vidéos), quiz, attestations avec QR code et page de vérification
- [ ] Mode formation : Sitael sur une organisation fictive

### Sitael, outil de conformité
- [ ] Organisations et **5 rôles** (administrateur de compte, responsable du traitement, DPO, référent métier, lecteur), avec le blocage du cumul responsable / DPO
- [ ] *Onboarding* de l'organisation (secteur, taille, public ou privé, DPO désigné ou non)
- [ ] Écran « Sitael verrouillé » et abonnement
- [ ] Paiement en ligne (Mobile Money : FedaPay ou KKiapay, à choisir)

### Décisions attendues du boss
- [ ] Prix par an ou par mois, public cible de chaque offre
- [ ] Adresse `contact@dpo.bj` : existe-t-elle ?
- [ ] Formalité APDP pour le transfert vers Hostinger
- [ ] Adresse de l'hébergeur, pays des serveurs, ville du tribunal, durée de conservation des données de formation
- [ ] Carte « La formation » de l'accueil, qui mène encore à `/academie`
- [ ] Adresse de Sitael : le cahier prévoit `app.dpo.bj` (aujourd'hui `dpo.bj/login`)
- [ ] Adresses e-mail prévues par le cahier : contact@, support@, facturation@ et dpo@dpo.bj
- [ ] Hébergement : le cahier prévoit le Bénin, le site est chez Hostinger
