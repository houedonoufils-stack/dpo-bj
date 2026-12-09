# dpo.bj / Sitael : mise à jour du 09/12/2026

> À ajouter à la suite de `PROJET-DPO-BJ.md`.
> Rien de ce fichier ne contient de mot de passe, de clé ou d'adresse IP. Ne jamais en ajouter.

---

## 1. Où en est le projet

- **Les 6 fonctionnalités de la page Tarifs sont terminées, testées et déployées.**
- **429 tests passent** (`php artisan test`).
- Le **site de test** reste en mode recette (mot de passe d'accès) jusqu'au feu vert du boss.
- **En cours :** le paiement des abonnements avec **FedaPay** (sandbox), voir la partie 7.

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

---

## 3. Correction sur l'hébergement (09/12/2026)

- **Problème :** du **04/12 au 09/12/2026**, le planificateur (cron `schedule:run`) échouait toutes les minutes (7 516 erreurs) : Hostinger avait désactivé la fonction PHP **`proc_open`**.
- **Conséquence :** les e-mails en file d'attente et les alertes de 7:00 ne partaient pas. Sans conséquence réelle : le site de test ne contient que des données fictives.
- **Correction :** `proc_open` activée dans **hPanel → Configuration PHP**. Les e-mails en attente sont partis, aucun envoi en échec.
- ⚠️ **`proc_open` doit rester activée.** Si un jour on change d'hébergement ou de version de PHP, c'est la première chose à vérifier :
  ```
  php -r "var_dump(function_exists('proc_open'));"
  ```

### Les tâches planifiées (`routes/console.php`, heure de Porto-Novo)
| Tâche | Quand |
|---|---|
| File d'attente des e-mails (`queue:work --stop-when-empty`) | chaque minute |
| Délais des formalités (`formalites:delais`) | chaque jour à 7:00 |
| Échéances des procédures APDP (`procedures-apdp:echeances`) | chaque jour à 7:00 |
| Rappels de fin d'essai, nettoyage des invitations expirées, suppression des contacts de plus de 3 ans | selon `schedule:list` |

---

## 4. Règles techniques à retenir

- **Toujours `npm run build` avant `git add .`** : le dossier `public/build` est envoyé sur GitHub.
- Avant chaque commit, `git status` : **ni `.env`, ni pdf, ni xlsx**.
- Régénérer les routes du front avec **`php artisan wayfinder:generate --with-form`** (sans `--with-form`, les `.form()` cassent).
- Dans les contrôleurs, l'organisation s'appelle **`Team $current_team`** (le paramètre `{current_team}` des routes). Avec un autre nom, Laravel donne une organisation vide → 403 partout.
- **Après une nouvelle migration, lancer `php artisan migrate` aussi en local.** Les tests utilisent leur propre base, ils ne le font pas pour toi.
- Pages React : pas d'`<AppLayout>`, mais un fragment `<>…</>` et `Page.layout = …` pour le fil d'Ariane.
- Ne **jamais** définir un composant (nom en majuscule) **à l'intérieur** d'un autre composant : les champs perdent le focus.
- Les dates sont immuables : `CarbonInterface` et `->copy()->addDays()`.
- **`php artisan optimize` : sur le serveur seulement**, jamais sur le PC.
- Sur le serveur, après chaque déploiement :
  ```
  git pull
  php artisan migrate --force
  php artisan optimize
  grep "ERROR" storage/logs/laravel.log | tail -1 | cut -c1-300
  ```
- Une erreur se partage **en une seule ligne** (le message, le fichier et la ligne). **Jamais** les parties « Headers » ni « Body » d'une page d'erreur : elles contiennent les cookies de connexion.
- Les changements d'offre par tinker se font **en local uniquement**, jamais sur le serveur.

---

## 5. Questions pour le boss

### Offres et page Tarifs
1. **« Registre » dans l'offre Pro** : toutes les offres ont déjà la cartographie et le registre de base. Que veut dire « Registre » réservé au Pro ?
2. **Violations réservées au Pro** : la loi oblige **toute** organisation à notifier une violation dans les 72 h. Faut-il ouvrir au moins la déclaration à toutes les offres ?
3. **« Formulaires APDP » ou « Formalités APDP »** : quel nom garder dans Sitael ? (La page Tarifs dit « formulaires ».)
4. **L'essai gratuit** suit-il les limites de l'offre **Basic** (1 formulaire, aucun module) ?
5. **Un dossier refusé par l'APDP ne compte pas** dans la limite de formulaires : d'accord ?
6. **Nom du module Formation** : « Formation protection données » dans le menu, « Formation à la protection des données personnelles » en titre. D'accord ?

### Délais et règles (à faire valider par un juriste)
7. **Délais de l'APDP** : jours **calendaires** ou jours **ouvrés** ?
8. **Formalités** : faut-il une **2e alerte** après la prorogation ?
9. **Régime de la fiche** (autorisation, déclaration, norme simplifiée) : la règle de choix est-elle la bonne ?
10. **Qui gère les dossiers de formalités** : le DPO et le responsable seulement ?
11. **Rapport annuel** : l'échéance du **31 mars** est-elle la bonne ? Quel format l'APDP attend-elle ?
12. **Modèles de notification** (violation à l'APDP, information des personnes) et **modèles d'AIPD** : à faire relire par un juriste avant d'enlever « MODÈLE PROVISOIRE ».
13. **Listes de l'APDP** des traitements soumis (ou non) à une AIPD : existent-elles ? Où les trouver ?

### Formation
14. **Liste des thèmes** de formation proposés : à valider.
15. **Validité de 12 mois** d'une formation pour le pourcentage : d'accord ?
16. **Ressources de l'APDP** : quels liens **officiels** afficher ?
17. **Vidéos tutorielles par module** : qui les tourne, et où sont-elles hébergées ?
18. **Durée de conservation** des données de formation : **3 ans après la formation**, puis suppression (proposition).

### Site, cookies et données
19. **Pays des serveurs** Hostinger : à confirmer dans hPanel (France ?).
20. **Cookies** : « se souvenir de moi » 13 mois et « apparence » 6 mois : d'accord ?
21. **Facebook, LinkedIn, YouTube** : publicités ou vidéos intégrées ? Si oui, il faudra un bandeau de consentement et compléter la politique de cookies.
22. **Adresse contact@dpo.bj** : à créer ? En attendant, tout passe par `dpo@houedonou.com`.
23. **Matomo** (mesure d'audience) : toujours en attente d'installation.

### Paiement et facturation (nouveau)
24. **FedaPay dans la politique de confidentialité** : faut-il le citer ? Sitael ne lui envoie aucune donnée personnelle (seulement le montant, l'offre et une référence) ; le client saisit lui-même son numéro sur la page FedaPay.
25. **Facture normalisée (e-MECeF)** : la société est-elle enregistrée sur e-MECeF ? Qui émet les factures normalisées des abonnements : le comptable à la main, ou Sitael automatiquement (API e-MECeF) ? En attendant, Sitael fournira un **« Reçu de paiement »**, pas une facture.
26. **Passage en paiement réel** (FedaPay « live ») : à quelle date, et avec quel compte FedaPay de la société ?

---

## 6. Ce qui reste à faire

- **Paiement FedaPay** (en cours, voir partie 7).
- **Tests ensemble dans le navigateur** de chaque fonctionnalité (c'est toi qui saisis les mots de passe).
- **Module « Demandes de droits »** (cahier §3.5) : pas encore construit ; le rapport annuel utilise une saisie à la main en attendant.
- **Matomo** : en attente.
- **Back-office** : afficher les paiements pour l'admin.
- Petit correctif possible : rendre le `slug` de `TeamFactory` unique (un test, `VersionsFicheTest`, échoue très rarement à cause d'un doublon ; aucun effet en production).

---

## 7. Paiement FedaPay : le plan (en cours)

**Principe :**
- pas de nouveau menu, tout se passe dans la page **« Abonnement »** (visible par le titulaire seulement) ;
- Sitael crée la transaction FedaPay au montant TTC calculé par le serveur ;
- le client paie sur la page FedaPay. Sitael ne voit jamais sa carte ni son code Mobile Money ;
- au retour, Sitael **redemande à FedaPay** si la transaction est payée et à quel montant. On ne croit jamais l'adresse de retour ;
- le **webhook** FedaPay (signé, en-tête `X-FEDAPAY-SIGNATURE`) active l'abonnement même si le client ferme son navigateur.

**Sécurité :**
- les clés vont **uniquement dans le `.env`** : `FEDAPAY_ENVIRONNEMENT`, `FEDAPAY_CLE_SECRETE`, `FEDAPAY_SECRET_WEBHOOK` ;
- on reste en **sandbox** jusqu'à l'accord du boss.

**Ce que verra le titulaire dans « Abonnement » :**
- son offre actuelle et sa date de fin ;
- l'**historique des paiements** : nombre de paiements effectués, total payé, et une ligne par paiement (date, offre, période, montant TTC, statut) ;
- le **« Reçu de paiement »** en PDF pour chaque paiement réussi (numéro SIT-AAAA-0001…).

| Fichier | Contenu | État |
|---|---|---|
| 1 | Installer FedaPay et les réglages | ✅ donné |
| 2 | Migration : la table `paiements` | à faire |
| 3 | Modèle `Paiement` | à faire |
| 4 | `app/Support/PaiementFedapay.php` | à faire |
| 5 | Contrôleur : payer, retour, webhook, reçu | à faire |
| 6 | Le PDF « Reçu de paiement » | à faire |
| 7 | La page Abonnement : bouton « Payer » et historique | à faire |
| 8 | Tests (sans appeler FedaPay pour de vrai) | à faire |
| 9 | Plus tard : les paiements dans le back-office | à faire |
