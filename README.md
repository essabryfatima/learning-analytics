# Learning Analytics : suivi des étudiants et risque de décrochage

Projet du groupe 5 : Fatima ES-SABRY et Aya EL HATAB.

L'application importe les notes, les absences et les connexions à la plateforme, calcule des indicateurs, puis attribue à chaque étudiant un score de risque de 0 à 100. Ce score vient de règles réglables, et chaque point est expliqué à l'écran.

**Technologies :** Laravel 12, Filament 3, MySQL 8, ApexCharts, Laravel Excel.

## Installation rapide sous Windows

Avec l'archive complète (dossier `vendor` inclus) ou après `composer install` : démarrer MySQL, puis double-cliquer sur `demarrer.bat`. Il prépare `.env`, la base et les données fictives, puis ouvre l'application. `nouvelles-donnees.bat` efface la base et recrée les données à la date du jour.

## Installation

Il faut PHP 8.2 ou plus récent, Composer et MySQL 8. Laragon et XAMPP conviennent. Les extensions PHP `intl`, `zip`, `gd`, `mbstring` et `pdo_mysql` doivent être actives. Avec XAMPP, retirer le `;` devant `extension=intl`, `extension=zip` et `extension=gd` dans `php.ini`. Node.js n'est pas nécessaire.

Récupérer le projet :

```bash
git clone https://github.com/essabryfatima/learning-analytics.git
```

1. Créer la base de données :

```sql
CREATE DATABASE learning_analytics CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Dans le dossier du projet, installer les dépendances :

```bash
composer install
```

3. Copier `.env.example` en `.env`, puis adapter `DB_USERNAME` et `DB_PASSWORD` :

```bash
cp .env.example .env
```

4. Générer la clé et créer les tables, avec les règles de risque par défaut :

```bash
php artisan key:generate
```

```bash
php artisan migrate --seed
```

5. Choisir l'une des deux options.

   Avec des données **fictives** de démonstration :

```bash
php artisan db:seed --class=DemoSeeder
```

   Avec de vraies données, créer le premier compte responsable :

```bash
php artisan app:create-responsable
```

6. Lancer l'application, puis ouvrir <http://localhost:8000> :

```bash
php artisan serve
```

### Autre possibilité : importer la base fournie

Le fichier `database/sql/learning_analytics.sql` contient toutes les tables et les données fictives. Il remplace la commande `php artisan migrate --seed` de l'étape 4 et toute l'étape 5 : dans phpMyAdmin, ouvrir la base vide `learning_analytics`, puis **Importer** ce fichier.

Ses dates s'arrêtent au 31/12/2026. Pour une démonstration plus tard, recréer plutôt les données le jour même avec le `DemoSeeder`.

## Comptes de démonstration

Mot de passe de tous les comptes : `password`.

| Compte | Rôle | Accès |
|---|---|---|
| `responsable@demo.test` | Responsable pédagogique | Toutes les classes, règles, utilisateurs |
| `enseignant@demo.test` | Enseignant | Ses classes et ses modules |
| `enseignant2@demo.test` | Enseignant | Ses classes et ses modules |
| `enseignant3@demo.test` | Enseignant | Ses classes et ses modules |

Pour repartir de zéro (**efface toute la base**) :

```bash
php artisan migrate:fresh --seed
```

```bash
php artisan db:seed --class=DemoSeeder
```

## Lien public temporaire avec Cloudflare

L'application a besoin de PHP et de MySQL : elle tourne sur votre ordinateur, et Cloudflare Tunnel lui donne une adresse `https://….trycloudflare.com`. C'est gratuit et sans compte.

Sous Windows, double-cliquer sur `lien-cloudflare.bat` fait tout : contrôles, installation de `cloudflared`, serveur et tunnel. Sinon, à la main :

1. Installer `cloudflared` une seule fois (Windows) :

```bash
winget install --id Cloudflare.cloudflared
```

2. Dans `.env`, mettre `APP_DEBUG=false`, puis lancer l'application :

```bash
php artisan serve
```

3. Dans un **deuxième** terminal, ouvrir le tunnel en remplaçant l'adresse par celle de la personne invitée :

```bash
cloudflared tunnel --url http://127.0.0.1:8000 --allowed-mail invite@example.com
```

Le lien s'affiche dans ce terminal. La personne invitée reçoit un code par e-mail pour entrer. Sans `--allowed-mail`, toute personne ayant le lien peut se connecter, car les mots de passe de démonstration sont publics.

Le lien marche tant que l'ordinateur et les deux terminaux restent ouverts. Il change à chaque lancement.

## Où se trouve chaque exigence

| Exigence | Page |
|---|---|
| Rôles et droits | Connexion, Utilisateurs |
| Étudiants, classes, modules | Étudiants, Classes, Modules |
| Import CSV, contrôle des lignes, erreurs | Imports CSV |
| Moyenne, assiduité, régularité des connexions | Tableau de bord, fiche étudiant |
| Règles et seuils réglables | Règles de risque |
| Risque faible, moyen ou élevé avec couleur | Partout |
| Graphiques par classe et par étudiant | Tableau de bord, fiche étudiant |
| Filtres classe, module, étudiant, période | Tableau de bord |
| Liste à risque avec explications, export | Étudiants à risque |
| Historique des alertes et évolution du risque | Alertes, fiche étudiant |
| Tendances négatives et recommandations | Étudiants à risque, fiche étudiant |
| Rapports Excel | Tableau de bord, fiche étudiant |
| Formules de calcul | Méthodologie |

## Fichiers CSV

Le séparateur (`;`, `,` ou tabulation) et l'encodage (UTF-8 ou Windows) sont détectés. Un modèle de chaque type se télécharge sur la page Imports CSV. Les colonnes entre crochets sont facultatives.

| Type | Colonnes |
|---|---|
| Étudiants | `matricule;nom;prenom;classe;[email]` |
| Notes | `matricule;module;evaluation;note;[coefficient];date` |
| Absences | `matricule;module;date;heures;[justifiee]` |
| Connexions | `matricule;date_connexion;[duree_minutes]` |

Les lignes correctes sont enregistrées ; les lignes fausses sont listées avec leur numéro et la raison du rejet. Réimporter un fichier met à jour les données sans créer de doublons. Le mode simulation contrôle un fichier sans rien enregistrer.

Le `DemoSeeder` crée quatre fichiers d'essai dans `storage/app/demo/`, dont un avec des erreurs volontaires.

## Calcul du score

```text
gravité = 100 × (valeur − début) / (critique − début), bornée entre 0 et 100
score   = Σ (poids × gravité) / Σ poids
```

Par défaut : risque faible sous 30, moyen de 30 à moins de 60, élevé à partir de 60. Ces seuils sont des valeurs de départ choisies pour le projet, pas des valeurs validées sur de vrais abandons. Le détail et un exemple calculé sont dans [docs/01-conception.md](docs/01-conception.md).

## Réévaluer le risque

Le calcul se relance depuis l'application ou avec :

```bash
php artisan risk:evaluate
```

Il est aussi prévu chaque jour à 5 h 15, si le planificateur de Laravel tourne :

```bash
php artisan schedule:work
```

## Tests

Les tests utilisent une base séparée, à créer une fois :

```sql
CREATE DATABASE learning_analytics_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan test
```

## Organisation du code

| Dossier | Rôle |
|---|---|
| `app/Services/Analytics` | Indicateurs et séries des graphiques |
| `app/Services/Risk` | Score, évaluations datées, alertes |
| `app/Services/Import` | Lecture et contrôle des CSV |
| `app/Exports` | Fichiers Excel et CSV |
| `app/Filament` | Pages, formulaires, graphiques |
| `app/Policies` | Droits par rôle |
| `public/css/analytics.css` | Couleurs, cartes et animations de l'interface |
| `public/js/animations.js` | Comptage des chiffres et fond animé |
| `docs` | Conception et scénario de soutenance |

## Interface

Thème sombre par défaut ; le thème clair se choisit dans le menu du compte, en haut à droite. Les animations concernent seulement l'affichage : les chiffres finissent toujours sur la valeur calculée par le serveur. Elles sont désactivées si le système demande de réduire les animations.

## Limites

- Le score repère des signaux ; il ne prédit pas un abandon et ne remplace pas l'avis de l'équipe pédagogique.
- Les connexions ne sont pas liées à un module : le filtre par module ne les change pas.
- Les rapports sont au format Excel ou CSV, pas PDF.

En ligne, mettre `APP_ENV=production` et `APP_DEBUG=false`, et ne pas charger les données de démonstration.

## Contributions

Projet du groupe 5, réalisé par Fatima ES-SABRY et Aya EL HATAB dans le cadre du Master Systèmes Intelligents pour l'Éducation.

- **Fatima ES-SABRY** : cahier des charges détaillé, exigences du projet, gestion du dépôt GitHub.
- **Claude (assistant IA)** : conception technique, code, tests et documentation, à partir de ces exigences.
