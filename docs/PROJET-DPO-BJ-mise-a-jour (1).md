# dpo.bj / Sitael : mise à jour du 11/12/2026 (soir)

> À ajouter à la suite de `PROJET-DPO-BJ.md`. Remplace les mises à jour précédentes (09/12 et 11/12 matin).
> Rien de ce fichier ne contient de mot de passe, de clé ou d'adresse IP. Ne jamais en ajouter.

---

## 1. Où en est le projet

- **Les 6 fonctionnalités de la page Tarifs sont terminées, testées et déployées.**
- **Le paiement des abonnements avec FedaPay est terminé** (en sandbox, mode test), webhook vérifié en ligne.
- **Le back-office de l'admin** a son tableau de bord global, et les pages Organisations, Paiements, Demandes de contact, Comptes, Réglages et Accès des administrateurs.
- **Une adresse = un seul compte** : les comptes du back-office (admin, formateurs) sont séparés de Sitael, avec leur propre connexion et leur double authentification.
- **549 tests passent** (`php artisan test`).
- Le **site de test** reste en mode recette (mot de passe d'accès) jusqu'au feu vert du boss.
- FedaPay reste en **sandbox** jusqu'à l'accord du boss.

### Ce que contient chaque offre (page Tarifs, `config/tarifs.php`)

| | Essai | Basic | Essentiel | Avancé | Pro |
|---|---|---|---|---|---|
| Formulaires APDP par an | 1 | 1 | 3 | 5 | Sans limite |
| Contrôles et injonctions APDP | – | – | – | ✅ | ✅ |
| Rapport annuel | – | – | – | ✅ | ✅ |
| Formation protection données | – | – | – | ✅ | ✅ |
| Registre (proposition) | – | – | – | – | ✅ |
| Violations de données | – | – | – | – | ✅ |
| Audit et analyse d'impact (AIPD) | – | – | – | – | ✅ |

Règle commune à tous les modules :
- **la page s'ouvre toujours** ; sans le module, elle explique « compris dans les offres … » **sans afficher aucune donnée** ;
- toute **action** sans le module → **403** ;
- un dossier d'une **autre organisation** → **404** ;
- le **lien du menu** n'apparaît qu'avec le module ;
- **lecteur** : voit, ne modifie pas. **DPO / responsable** : gèrent.

---

## 2. Les modules livrés

### 2.1 Formalités APDP (cahier §3.2), « Étape C »
- **Adresse :** `/{organisation}/formalites`
- Un dossier se crée à partir de **fiches validées** du registre, avec leur version figée.
- Suivi : dépôt → accusé de réception → décision (favorable avec numéro obligatoire, ou refus).
- Délai : **alerte à J+45**, **dépassé après J+60**, **une seule prorogation** (J+90).
- Après un refus, la fiche peut repartir dans un nouveau dossier.
- La fiche affiche son état face à l'APDP : en règle / non autorisé / en attente du récépissé.
- **Tâche planifiée :** `formalites:delais`, chaque jour à 7:00 (alertes au DPO et au responsable, une seule fois).

### 2.2 Limite de formulaires par offre
- Compteur sur la liste des formalités ; « Nouveau dossier » est bloqué quand la limite est atteinte, avec un message.
- **Un dossier refusé par l'APDP ne compte pas.**
- Au **renouvellement**, les dossiers de l'année passée ne comptent plus.
- Code : `Team::maxFormulaires()`, `formulairesUtilises()`, `peutCreerFormulaire()`.

### 2.3 Violations de données (cahier §3.9), offre Pro
- **Adresse :** `/{organisation}/violations`
- **Tout membre peut déclarer** depuis le terrain (un titre et l'heure de découverte suffisent).
- **Alerte immédiate** au DPO et au responsable (sans donnée personnelle dans le message).
- **Compte à rebours de 72 h** : alerte à moins de 24 h, dépassé après 72 h, arrêté à la notification à l'APDP.
- Qualification du risque, mesures, notification APDP, information des personnes ou dispense justifiée.
- **Clôture** seulement avec : qualification, notification APDP, information ou dispense, retour d'expérience.
- **Modèles pré-remplis** (APDP et personnes concernées), marqués **« MODÈLE PROVISOIRE »** (à faire valider par un juriste).
- Au tableau de bord, les violations en cours passent **en tête**.

### 2.4 Audit et analyse d'impact, AIPD (cahier §3.8), offre Pro
- **Adresse :** `/{organisation}/analyses-impact`
- L'AIPD s'ouvre **pré-remplie depuis une fiche** du registre (une seule AIPD en cours par fiche, bouton « Continuer l'AIPD »).
- Risques notés de 1 à 4 (seuil « élevé » : 3), actions, **avis du DPO** (seul le DPO peut le donner).
- Consultation de l'APDP : réponse sous **8 semaines**, **14 après une seule prorogation** (6 semaines).
- Une AIPD terminée est **figée**, avec un **réexamen dans 3 ans**, ou plus tôt si la fiche change.
- Une fiche sensible sans AIPD terminée est signalée sur la fiche et au tableau de bord.
- Réglages : `config/aipd.php` (les listes APDP restent vides tant qu'on ne les a pas).

### 2.5 Contrôles et injonctions de l'APDP (cahier §3.12), offres Avancé et Pro
- **Adresse :** `/{organisation}/controles-apdp` (menu « Contrôles APDP »)
- Types et délais (`config/procedures_apdp.php`) :
  - contrôle (art. 486 à 489) : sans délai ;
  - mise en demeure (art. 452) : **8 jours au plus** ;
  - injonction (art. 456) : délai **obligatoire**, celui écrit sur le courrier ;
  - procédure de sanction / observations (art. 457 à 459) : **toujours 15 jours** ;
  - sanction (art. 455 et 461).
- Compte à rebours : **alerte à 3 jours ou moins**, dépassé après l'échéance ; la réponse l'arrête.
- **Procédure d'accueil d'un contrôle** : un modèle par défaut, modifiable par l'organisation.
- **Tâche planifiée :** `procedures-apdp:echeances`, chaque jour à 7:00.

### 2.6 Rapport annuel à l'APDP (cahier §3.10), offres Avancé et Pro
- **Adresse :** `/{organisation}/rapports-annuels`
- **Un rapport par année** (de 2018 à l'année en cours, jamais une année future).
- Généré **à partir des données saisies** dans Sitael : formalités, procédures APDP, formation, et violations et AIPD en offre Pro. En offre Avancé, ces deux rubriques sont « non incluses ».
- Saisie complémentaire : mesures de sécurité (7 cases de l'art. 426), demandes de droits (saisie à la main), commentaire.
- **Seul le responsable finalise** un rapport complet ; il est ensuite **figé**.
- La date d'envoi à l'APDP se note après la finalisation.
- **PDF** téléchargeable, marqué « brouillon » tant qu'il n'est pas finalisé.
- Rappel au tableau de bord du **15 janvier** à l'échéance (**31 mars**, proposition).

### 2.7 Formation à la protection des données (cahier §3.12), offres Avancé et Pro
- **Adresse :** `/{organisation}/formation-protection-donnees` (menu « Formation protection données »)
- Dans le code, le module s'appelle **`Sensibilisation`**, parce que `Formation` est déjà le modèle de l'**Académie**. Le client ne voit jamais ce nom.
- **Suivi des personnes formées** : nom, service, thème, mode (présentiel, en ligne, Académie dpo.bj), date, durée, preuve.
  - Minimisation : ni e-mail, ni téléphone, ni date de naissance.
- **Indicateur « X % du personnel formé »** :
  - l'effectif à former est saisi une fois ;
  - une personne formée 2 fois ne compte qu'une fois (« Mme Adjovi » = « mme adjovi ») ;
  - seules les formations des **12 derniers mois** comptent (proposition) ;
  - plafonné à 100 %.
- **Ressources de l'APDP** et **vidéos tutorielles par module** : la page affiche « Bientôt disponible » tant que `config/formation.php` est vide. **Aucun lien inventé.**
- Un encadré renvoie vers l'**Académie dpo.bj** pour suivre une formation.
- Le **rapport annuel** reprend le bilan de l'année (sessions, personnes, heures).

### 2.8 Pages légales et contact
- **Mentions légales** : 9 parties, mêmes informations société que sedjro.africa (**HOUEDONOU & FILS**), sans le contenu médical de Sèdjro. Plus aucun « à compléter ».
- **Politique de confidentialité** : cookies réels uniquement (session, XSRF, « se souvenir de moi », apparence et état du menu), contact de l'APDP : contact@apdp.bj.
- **Adresses :**
  - site : `dpo@houedonou.com` ;
  - directeur de la publication : `houedonou.fils@gmail.com`.
- **Hébergeur** : Hostinger International Ltd, Larnaca (Chypre). Pays des serveurs : France (**à vérifier dans hPanel**).
- Réglages : `config/editeur.php` et `config/dpo.php`.

### 2.9 La page « Tâches »
- Liste des choses à faire, **créées automatiquement** par Sitael.
- Aujourd'hui, une seule situation crée une tâche : la **modification substantielle d'une fiche validée**. Sitael prépare l'engagement (déclaration modificative à l'APDP) et crée la tâche « Déposer la déclaration modificative » pour le DPO, ou pour le responsable s'il n'y a pas de DPO.
- Pour terminer la tâche, il faut saisir la **date de dépôt**.
- Onglets : « Mes tâches » / « Toutes » (le DPO et le responsable voient toutes les tâches).

### 2.10 Paiement des abonnements avec FedaPay (nouveau, terminé)
- **Pas de nouveau menu** : tout se passe dans la page **« Abonnement »**, visible par le titulaire seulement.
- Sitael crée la transaction FedaPay au **montant TTC calculé par le serveur**. Le client paie sur la page FedaPay (Mobile Money ou carte). Sitael ne voit jamais sa carte ni son numéro.
- **Sitael n'envoie aucune donnée personnelle à FedaPay** : seulement le montant, l'offre et une référence.
- Au retour, Sitael **redemande à FedaPay** si la transaction est payée et à quel montant. On ne croit jamais l'adresse de retour. Un montant différent du prix n'active rien.
- Le **webhook** (`/webhooks/fedapay`, signé avec l'en-tête `X-FEDAPAY-SIGNATURE`) active l'abonnement même si le client ferme son navigateur. Adresse déclarée chez FedaPay : **`https://dpo.bj/webhooks/fedapay`**.
- Retour et webhook en même temps : l'abonnement est activé **une seule fois**, avec un seul numéro de reçu.
- **Renouveler la même offre** avant la fin : la nouvelle année commence le lendemain de la fin.
- Ce que voit le titulaire : son offre et sa date de fin, le **nombre de paiements** et le **total payé**, une ligne par paiement (date, offre, période, montant TTC, statut).
- **« Reçu de paiement » PDF** pour chaque paiement réussi, numéroté **SIT-AAAA-0001**. Ce n'est **pas** une facture normalisée e-MECeF (voir les questions).
- Clés **uniquement dans le `.env`** : `FEDAPAY_ENVIRONNEMENT`, `FEDAPAY_CLE_SECRETE`, `FEDAPAY_SECRET_WEBHOOK`. Jamais dans le chat, jamais sur GitHub.
- Numéros de test sandbox : **64000001** (paiement réussi), **64000000** (paiement échoué). Un vrai numéro échoue en sandbox.
- Premier paiement de test en ligne : Clinique Test, offre Pro, 472 000 FCFA, reçu SIT-2026-0001. Webhook confirmé dans les journaux.

### 2.11 Page « Mon organisation » et réglages en français (nouveau)
- « Essai gratuit » ne s'affiche plus quand l'organisation a un abonnement payé.
- La page est refaite : les **membres dans un tableau**, avec un bouton **« Modifier »** (rôle de conformité, fonction) dans une fenêtre.
- **Tout le menu de l'utilisateur est en français** : profil, sécurité, double authentification, codes de secours, apparence, suppression du compte, messages d'erreur (`lang/fr.json`).

### 2.12 Back-office de l'admin (`/admin`, nouveau)
Réservé à l'administrateur dpo.bj. **Règle d'or : l'admin voit des chiffres et des informations de compte, jamais le contenu des registres, violations ou AIPD des clients.** Il ne modifie jamais un paiement ni ce qu'un client a écrit.

Couleurs et disposition : les mêmes que Sitael (bleu ciel, cartes blanches arrondies), dans `public/css/admin.css`.

**Tableau de bord global**
- La date du jour et « Bonjour, {prénom} ».
- **Objectifs du cahier des charges** (`config/objectifs.php`) : organisations actives (80), conversion des essais (20 %), délai jusqu'au premier plan (1 jour), dossiers APDP (250), violations notifiées sous 72 h (100 %), résiliation mensuelle (3 % au plus). Sans données, « pas encore mesurable » au lieu de 0 %.
- L'activité : organisations, essais en cours, encaissé du mois et de l'année, violations en cours (nombre seulement).
- **Essais à relancer** (fin dans 3 jours), **abonnements qui expirent**, **derniers paiements**.
- Le bloc **Académie** : formations, sessions à venir, inscrits, demandes de contact (avec « X à traiter »).
- Le **formateur** ne voit jamais les chiffres de l'entreprise : seulement ses sessions.

**Clients Sitael › Organisations**
- Liste des organisations (jamais les espaces personnels) : secteur, offre, **situation** (Actif, Expire bientôt, Essai, Essai · à payer, Expiré, Essai terminé), date de fin, nombre d'utilisateurs, de fiches et de dossiers.
- Filtres : situation, offre, secteur, taille.
- Fiche d'une organisation : le compte, le titulaire, l'abonnement et ses limites, l'activité **en nombres**.

**Clients Sitael › Paiements**
- 4 chiffres : encaissé ce mois (TTC, avec HT et TVA), paiements réussis, échoués ou annulés (taux de réussite), **en attente depuis plus d'1 heure** (en orange).
- Liste avec total TTC en bas ; filtres statut, offre, période.
- Boutons : **Reçu PDF** (adresse `/back-office/recus/{paiement}`, admin seulement), **Vérifier** (redemande l'état à FedaPay), **Détail**.
- **Export Excel pour le comptable** : du / au, une ligne par paiement, ligne **TOTAL encaissé**. Le fichier est créé hors du projet et effacé juste après le téléchargement.

**Support › Demandes** (demandes du formulaire de contact)
- Statuts : **Nouvelle, En cours, Traitée, Sans suite**. Badge dans le menu = nombre de demandes nouvelles.
- Par défaut, la liste montre seulement les demandes à traiter (nouvelles + en cours).
- **Alerte orange** quand une demande nouvelle attend depuis **plus de 48 h** (le formulaire promet « réponse sous 48 h ouvrées »).
- La fiche : coordonnées, message (toujours affiché comme du texte), preuve du consentement à la prospection, date de suppression automatique (3 ans).
- Boutons : **Répondre par e-mail** (ouvre la messagerie, Sitael n'envoie rien), **Marquer en cours / traitée / sans suite**, **Retirer la prospection** (garde la preuve de l'accord d'origine et note la date du retrait).
- Le suivi (`statut`, `traitee_le`, `traitee_par`, `prospection_retiree_le`) **n'est pas remplissable** par le formulaire public.
- Pas de bouton « Supprimer » : la suppression est automatique après 3 ans.

**Paramètres › Comptes** (tous les comptes de la plateforme)
- 4 chiffres : comptes clients (dont e-mails non confirmés), équipe dpo.bj (admins et formateurs), connectés ces 30 jours, comptes désactivés.
- Liste : personne et e-mail, type (Client, Formateur, Administrateur), nombre d'organisations, inscription, **dernière connexion** (date seulement, ni IP ni appareil), état (Actif, Désactivé, E-mail non confirmé, « · 2FA » si la double authentification est active). Filtres type et état.
- Fiche : informations du compte, désactivation éventuelle (quand, par qui, motif), organisations (**noms et rôles seulement**).
- **Désactiver** (motif obligatoire) : plus de connexion, sessions ouvertes fermées, « se souvenir de moi » annulé. **Rien n'est effacé.** **Réactiver** remet la connexion.
- **Supprimer** : seulement un compte « vide » (aucune organisation, aucun paiement, pas de l'équipe dpo.bj), en retapant l'e-mail. Sinon le bouton est grisé avec la raison.
- Jamais sur **son propre compte**, ni sur l'**administrateur principal**, ni sur le dernier administrateur actif.
- **Ajouter un administrateur** (administrateur principal seulement) : nom et e-mail, la personne reçoit un lien pour choisir son mot de passe.

**Paramètres › Accès des administrateurs** (administrateur principal seulement)
- **Un seul administrateur principal** (décision du 11/12/2026). Il a **tous les accès, toujours**.
- Les **co-administrateurs** n'ont que les accès cochés parmi 9 : Tableau de bord, Organisations, Paiements, Export comptable, Académie, Demandes de contact, Comptes (voir), Comptes (gérer), Réglages.
- Accès de départ d'un nouveau co-administrateur : **Tableau de bord, Organisations, Demandes de contact**.
- « Comptes (gérer) » ajoute tout seul « Comptes (voir) ».
- Accès retiré : le lien disparaît du menu et l'adresse directe donne **403**.
- **Nommer principal** : transmet le rôle à un autre administrateur actif. L'ancien principal devient co-administrateur avec tous les accès.
- **Historique** de chaque changement (qui, quand, + ajouts, − retraits).
- Code : `App\Enums\AccesAdmin`, `User::connecteA(AccesAdmin::…)`, `App\Support\AccesAdministrateurs`.

**Paramètres › Réglages** (changer sans toucher au code)
- **Objectifs du tableau de bord** (6), **seuils d'alerte** (demande de contact sans réponse : 2 jours ; essais à relancer : 3 jours ; paiement bloqué : 1 heure) et **adresse qui reçoit les nouvelles demandes de contact**.
- Chaque champ affiche sa valeur par défaut et ses limites ; bouton « Remettre les valeurs par défaut » ; **historique** (avant → après, qui, quand).
- Tant qu'un réglage n'est pas changé, le code utilise la valeur par défaut (`config/objectifs.php`, `.env`).
- **Jamais dans les Réglages** : clés FedaPay, mode recette, mots de passe (restent dans le `.env`), prix et durée de l'essai (page Tarifs, reçus), durées de conservation et délais de l'APDP (règles légales).
- Code : `App\Support\Reglages::get('…')`.

### 2.13 Séparation des comptes et double authentification (nouveau)
- **Une adresse e-mail = un seul compte sur la plateforme.**
- Les comptes de l'**équipe dpo.bj** (admin, formateurs) se connectent **uniquement** sur `/admin/login`. Sur la connexion de Sitael, ils sont refusés avec le message « compte du back-office » (seulement après un bon mot de passe : on ne révèle rien à un inconnu).
- Un compte du back-office connecté qui ouvre une page de Sitael est renvoyé vers `/admin`. Le site public reste visible.
- Les nouveaux formateurs n'ont plus d'espace dans Sitael.
- **« Mon compte » du back-office** : nom, e-mail, mot de passe et **double authentification par application** (Google Authenticator…), avec codes de secours. À activer sur chaque compte admin.
- Un compte **désactivé** est refusé partout et déconnecté à sa page suivante.

---

## 3. Hébergement et serveur

### Correction du 09/12/2026 : le planificateur
- **Problème :** du **04/12 au 09/12/2026**, le planificateur (cron `schedule:run`) échouait toutes les minutes (7 516 erreurs) : Hostinger avait désactivé la fonction PHP **`proc_open`**.
- **Conséquence :** les e-mails en file d'attente et les alertes de 7:00 ne partaient pas. Sans conséquence réelle : le site de test ne contient que des données fictives.
- **Correction :** `proc_open` activée dans **hPanel → Configuration PHP**. Les e-mails en attente sont partis, aucun envoi en échec.
- ⚠️ **`proc_open` doit rester activée.** Si un jour on change d'hébergement ou de version de PHP, c'est la première chose à vérifier :
  ```
  php -r "var_dump(function_exists('proc_open'));"
  ```

### Le domaine
- Le site répond sur **dpo.bj** (`APP_URL=https://dpo.bj`, `SESSION_DOMAIN=null`). L'ancienne adresse `dpo.houedonou.com` marche encore.
- Toutes les adresses déclarées ailleurs (FedaPay, e-mails) utilisent **dpo.bj**.

### Les tâches planifiées (`routes/console.php`, heure de Porto-Novo)
| Tâche | Quand |
|---|---|
| File d'attente des e-mails (`queue:work --stop-when-empty`) | chaque minute |
| Délais des formalités (`formalites:delais`) | chaque jour à 7:00 |
| Échéances des procédures APDP (`procedures-apdp:echeances`) | chaque jour à 7:00 |
| Rappels de fin d'essai, nettoyage des invitations expirées, suppression des contacts de plus de 3 ans | selon `schedule:list` |

---

## 4. Règles techniques à retenir

**Avant chaque envoi sur GitHub**
- **Toujours `npm run build` avant `git add .`** : le dossier `public/build` est envoyé sur GitHub.
- Avant chaque commit, `git status` : **ni `.env`, ni pdf, ni xlsx**.

**Code**
- Régénérer les routes du front avec **`php artisan wayfinder:generate --with-form`** (sans `--with-form`, les `.form()` cassent).
- Dans les contrôleurs, l'organisation s'appelle **`Team $current_team`** (le paramètre `{current_team}` des routes). Avec un autre nom, Laravel donne une organisation vide → 403 partout.
- Pages React : pas d'`<AppLayout>`, mais un fragment `<>…</>` et `Page.layout = …` pour le fil d'Ariane.
- Ne **jamais** définir un composant (nom en majuscule) **à l'intérieur** d'un autre composant : les champs perdent le focus.
- **Les dates sont immuables** (`CarbonImmutable`) : type de retour **`CarbonInterface`**, jamais `Illuminate\Support\Carbon`.
- Les champs sensibles (`role_plateforme`, `email_verified_at`, le suivi des paiements et des demandes) ne sont **jamais** dans `$fillable` : on utilise `forceFill`.

**Back-office (Filament)**
- Chaque ressource réservée à l'admin a **`$shouldSkipAuthorization = true`** et `canAccess()` = **`User::connecteA(AccesAdmin::…)`** (l'accès de la page). Sans `$shouldSkipAuthorization`, Filament applique les Policies des clients → 403.
- Une nouvelle page du back-office = **un accès** dans `AccesAdmin` (ou un accès existant), sinon les co-administrateurs ne la verront jamais.
- Les blocs (widgets) placés dans `app/Filament/Widgets` apparaissent **tous** sur le tableau de bord. Un bloc propre à une page va dans `app/Filament/Pages/Widgets`.
- Les vues des pages Filament vont dans **`resources/views/filament/pages/`** (pas dans `widgets/`).
- Pas de **recherche globale** sur les données des personnes (pas de `$recordTitleAttribute`).
- Le style se fait dans **`public/css/admin.css`** (pas de thème Tailwind à compiler).

**Tests**
- Chaque fichier de tests a ses **propres fonctions d'aide**, avec un préfixe (`pf…`, `ob…`, `bp…`, `dc…`, `cp…`, `rg…`, `aa…`, `ap…`). Celles d'un autre fichier ne sont pas chargées avec `--filter`.
- Un admin de test se crée avec `forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])`. Sans `admin_principal`, c'est un co-administrateur **sans aucun accès**.
- **Après une nouvelle migration, lancer `php artisan migrate` aussi en local.** Les tests utilisent leur propre base, ils ne le font pas pour toi.

**Sur le PC (Windows, PowerShell)**
- `grep` n'existe pas : utiliser **`Select-String -Path fichier -Pattern "texte"`**.
- Afficher un fichier : `Get-Content fichier` (ou `-TotalCount 80` pour le début).
- **`php artisan optimize` : jamais sur le PC** (`php artisan optimize:clear` si besoin).
- Le serveur local s'arrête quand on ferme la fenêtre : le relancer avec `php artisan serve` (laisser la fenêtre ouverte). Si PostgreSQL est arrêté : Services → postgresql → Démarrer.
- **Envoyer le code en zip** (sans secret ni base) : vérifier `bootstrap\cache\config.php` absent et aucune clé `sk_…` dans le code, puis copier avec `robocopy` en excluant `vendor node_modules storage .git public cache` et `.env* *.sqlite *.pdf *.xlsx *.log`, et zipper la copie **hors du projet**. `database\database.sqlite` ne part **jamais**.

**Sur le serveur**
- Après chaque déploiement :
  ```
  git pull
  php artisan migrate --force
  php artisan optimize
  grep "ERROR" storage/logs/laravel.log | tail -1 | cut -c1-300
  ```
- **Après toute modification du `.env`** : `php artisan config:clear` puis `php artisan optimize`. Sinon l'ancien réglage reste en mémoire.
- `LOG_LEVEL=warning` en production. On ne partage jamais tout le `.env`, seulement une ligne (`grep "LOG_LEVEL" .env`).
- Les changements d'offre par tinker se font **en local uniquement**, jamais sur le serveur.

**Partager une erreur**
- **En une seule ligne** : le message, le fichier et la ligne, ou le titre et les 10 premières lignes du Stack Trace.
- **Jamais** les parties « Headers » ni « Body » d'une page d'erreur : elles contiennent les **cookies de connexion**. Si c'est arrivé : se déconnecter puis se reconnecter.
- Ne jamais montrer dans une capture le nom, l'e-mail ou le téléphone d'une vraie personne.

---

## 5. Questions pour le boss

### Offres et page Tarifs
1. **« Registre » dans l'offre Pro** : toutes les offres ont déjà la cartographie et le registre de base. Que veut dire « Registre » réservé au Pro ?
2. **Violations réservées au Pro** : la loi oblige **toute** organisation à notifier une violation dans les 72 h. Faut-il ouvrir au moins la déclaration à toutes les offres ?
3. **« Formulaires APDP » ou « Formalités APDP »** : quel nom garder dans Sitael ? (La page Tarifs dit « formulaires ».)
4. **L'essai gratuit** suit-il les limites de l'offre **Basic** (1 formulaire, aucun module) ?
5. **Un dossier refusé par l'APDP ne compte pas** dans la limite de formulaires : d'accord ?
6. **Nom du module Formation** : « Formation protection données » dans le menu, « Formation à la protection des données personnelles » en titre. D'accord ?
7. **Changement d'offre en cours d'année** (nouveau). Proposition :
   - même offre = **renouvellement** (la nouvelle année commence le lendemain de la fin) : **déjà en place** ;
   - offre **supérieure** = active tout de suite, les jours restants de l'ancienne offre sont convertis en jours en plus ;
   - offre **inférieure** = commence à la fin de l'offre en cours.
   D'accord, ou une autre règle ?

### Délais et règles (à faire valider par un juriste)
8. **Délais de l'APDP** : jours **calendaires** ou jours **ouvrés** ?
9. **Formalités** : faut-il une **2e alerte** après la prorogation ?
10. **Régime de la fiche** (autorisation, déclaration, norme simplifiée) : la règle de choix est-elle la bonne ?
11. **Qui gère les dossiers de formalités** : le DPO et le responsable seulement ?
12. **Rapport annuel** : l'échéance du **31 mars** est-elle la bonne ? Quel format l'APDP attend-elle ?
13. **Modèles de notification** (violation à l'APDP, information des personnes) et **modèles d'AIPD** : à faire relire par un juriste avant d'enlever « MODÈLE PROVISOIRE ».
14. **Listes de l'APDP** des traitements soumis (ou non) à une AIPD : existent-elles ? Où les trouver ?

### Formation
15. **Liste des thèmes** de formation proposés : à valider.
16. **Validité de 12 mois** d'une formation pour le pourcentage : d'accord ?
17. **Ressources de l'APDP** : quels liens **officiels** afficher ?
18. **Vidéos tutorielles par module** : qui les tourne, et où sont-elles hébergées ?
19. **Durée de conservation** des données de formation : **3 ans après la formation**, puis suppression (proposition).
20. **Mode formation** (cahier §5.2, priorité P2) : « une organisation fictive, utilisée par l'Académie dpo.bj pour les travaux pratiques ». Pour l'instant affiché « bientôt ». Que doit-elle contenir (secteur, fiches, violation d'exemple…) ? Remise à zéro après chaque session ?

### Site, cookies et données
21. **Pays des serveurs** Hostinger : à confirmer dans hPanel (France ?).
22. **Cookies** : « se souvenir de moi » 13 mois et « apparence » 6 mois : d'accord ?
23. **Facebook, LinkedIn, YouTube** : publicités ou vidéos intégrées ? Si oui, il faudra un bandeau de consentement et compléter la politique de cookies.
24. **Adresse contact@dpo.bj** : à créer ? En attendant, tout passe par `dpo@houedonou.com`.
25. **Matomo** (mesure d'audience) : toujours en attente d'installation.
26. **Ancienne adresse `dpo.houedonou.com`** : la rediriger définitivement vers **dpo.bj** ?

### Paiement et facturation
27. **FedaPay dans la politique de confidentialité** : faut-il le citer ? Sitael ne lui envoie aucune donnée personnelle (seulement le montant, l'offre et une référence) ; le client saisit lui-même son numéro sur la page FedaPay. Pour l'instant, la politique n'a **pas** été changée.
28. **Facture normalisée (e-MECeF)** : la société est-elle enregistrée sur e-MECeF ? Qui émet les factures normalisées des abonnements : le comptable à la main, ou Sitael automatiquement (API e-MECeF, éventuellement par FedaPay) ? En attendant, Sitael fournit un **« Reçu de paiement »**, pas une facture.
29. **Passage en paiement réel** (FedaPay « live ») : à quelle date ? Il faut un **compte FedaPay Business** au nom de **HOUEDONOU & FILS**.
30. **Frais FedaPay** : qui les paie, la société ou le client ? (Aujourd'hui le montant envoyé est le prix TTC, sans les frais.)
31. **IFU du client sur le reçu** : faut-il le demander et l'afficher ?
32. **Remboursements** : se font dans le tableau de bord FedaPay. Dans quels cas rembourse-t-on ?
33. **Export du comptable** : les colonnes actuelles (n° de reçu, date, organisation, offre, période, HT, TVA, TTC, moyen, référence FedaPay, statut) lui conviennent-elles ? Faut-il l'IFU ?

### Back-office
34. **Objectifs du tableau de bord** (`config/objectifs.php`) : les chiffres et leur définition (ex. « organisation active » = abonnement payé encore valable) sont-ils les bons ?
35. **Accès du support aux comptes clients** : aujourd'hui l'admin ne voit que des chiffres. Le support a-t-il besoin, un jour, d'entrer dans un compte client (avec l'accord du client) ?
36. **Demande d'effacement avant 3 ans** : si une personne qui a écrit par le formulaire de contact demande la suppression de sa demande, comment fait-on ? (Aujourd'hui pas de bouton « Supprimer ».)
37. **Bouton « Retirer la prospection »** dans le back-office (quand la personne retire son accord) : d'accord ?
38. **Suppression d'un compte client et de ses données** (droit à l'effacement) : qui la fait, et que garde-t-on ? Les reçus de paiement doivent probablement être conservés pour la comptabilité. Aujourd'hui, le back-office ne supprime qu'un compte « vide » ; un client peut supprimer son propre compte dans Sitael.

### Décisions prises (11/12/2026)
- **Une adresse = un seul compte** : l'équipe dpo.bj (admin et formateurs) n'utilise jamais Sitael avec la même adresse.
- **Un seul administrateur principal**, qui peut transmettre ce rôle.
- **Accès de départ d'un co-administrateur** : Tableau de bord, Organisations, Demandes de contact (les règles du prototype sont gardées pour le moment).
- La page **Réglages** reste telle que dans le prototype.

---

## 6. Ce qui reste à faire

**Back-office, Paramètres**
- ✅ Comptes, ✅ Réglages, ✅ Accès des administrateurs, ✅ séparation des comptes et double authentification.

**Back-office, étape 2 : Support**
- ✅ Demandes de contact.
- **Veille des formulaires APDP** : les 13 formulaires de la bibliothèque, avec la date de dernière vérification.
- **Journal d'audit** : qui a fait quoi et quand (actions et numéros seulement, jamais le contenu des clients). Nouvelle table.

**Back-office, étape 3**
- Packs de règles, corpus juridique.

**Sitael**
- **Module « Demandes de droits »** (cahier §3.5) : pas encore construit ; le rapport annuel utilise une saisie à la main en attendant.
- **Mode formation** (P2) : en attente des réponses du boss.
- **Règle de changement d'offre** : en attente de la décision.

**Autres**
- **Tests ensemble dans le navigateur** de chaque fonctionnalité (c'est toi qui saisis les mots de passe).
- **Matomo** : en attente.
- **FedaPay live** : en attente du compte Business et de l'accord du boss.
- **Activer la double authentification** sur chaque compte administrateur, et prévenir les formateurs qu'ils se connectent sur `dpo.bj/admin`.
- Petit correctif possible : rendre le `slug` de `TeamFactory` unique (un test, `VersionsFicheTest`, échoue très rarement à cause d'un doublon ; aucun effet en production).
