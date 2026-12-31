# Conception — Learning Analytics et détection du risque de décrochage

Groupe 5 : Fatima Es-sabry, Aya El Hatab

## 1. Analyse du cahier des charges

| Exigence officielle (fichier Excel) | Réponse dans l'application |
|---|---|
| Rôles : responsable pédagogique, enseignant | Enum `UserRole`, policies, périmètre de données par enseignant |
| Import CSV des notes, absences et connexions | Pipeline unique : contrôle ligne par ligne, simulation, journal d'erreurs |
| Moyenne, taux d'assiduité, régularité des connexions | `IndicatorCalculator` |
| Score de risque par règles paramétrables, code couleur | `RiskScorer`, page « Règles de risque » |
| Graphiques par classe et par étudiant, filtres module et période | Tableau de bord, fiche étudiant |
| Liste des étudiants à risque exportable | Page « Étudiants à risque », export Excel et CSV |
| Historique des alertes | Tables `risk_assessments` et `risk_alerts` |
| Laravel 12, Filament 3, MySQL, ApexCharts, Laravel Excel | Stack respectée sans substitution |

Ajouts au-delà du minimum : simulation d'impact des règles, tendances, recommandations
par facteur, suivi des alertes, indice de fiabilité quand des données manquent.

### Droits

| Action | Responsable | Enseignant |
|---|---|---|
| Tableau de bord, étudiants à risque, fiches, alertes | Toutes les classes | Ses classes |
| Import notes et absences | Oui | Ses couples classe/module |
| Import étudiants et connexions | Oui | Non |
| Gestion étudiants, classes, modules, utilisateurs | Oui | Non |
| Règles de risque, recalcul | Oui | Non |
| Traiter une alerte, exporter | Oui | Ses classes |

## 2. Architecture

```
app/
  Enums/                 rôles, niveaux, facteurs, statuts
  Models/                Eloquent, relations, scope visibleTo()
  Policies/              autorisations par rôle
  Services/
    Analytics/           AnalysisContext, IndicatorCalculator, Statistics, AnalyticsService
    Risk/                RiskConfiguration, RiskScorer, RiskEvaluationService
    Import/              CsvImportService et un importateur par type
  Imports/ Exports/      classes Laravel Excel
  Filament/              pages, resources, widgets ApexCharts
```

Principe : Filament affiche, les services calculent. `RiskScorer` ne lit pas la base, il est
donc testable seul, et le même code sert au tableau de bord, à l'historique et à la simulation.

Flux : CSV → validation → MySQL → indicateurs → score → photographie datée → alerte.

## 3. Base de données

```mermaid
erDiagram
  users ||--o{ teachings : enseigne
  school_classes ||--o{ teachings : contient
  modules ||--o{ teachings : "est enseigné"
  school_classes ||--o{ students : regroupe
  students ||--o{ grades : obtient
  modules ||--o{ grades : concerne
  students ||--o{ absences : cumule
  modules ||--o{ absences : concerne
  students ||--o{ platform_logins : effectue
  students ||--o{ risk_assessments : historise
  students ||--o{ risk_alerts : declenche
  risk_assessments ||--o| risk_alerts : justifie
  users ||--o{ risk_alerts : traite
  users ||--o{ import_batches : lance
  import_batches ||--o{ import_errors : signale
  import_batches ||--o{ grades : trace
  import_batches ||--o{ absences : trace
  import_batches ||--o{ platform_logins : trace
```

| Table | Colonnes principales | Contrainte d'unicité |
|---|---|---|
| `users` | name, email, password, role, is_active | email |
| `school_classes` | code, name, level, academic_year, starts_on, ends_on | code |
| `modules` | code, name, coefficient | code |
| `teachings` | school_class_id, module_id, teacher_id, planned_hours | (classe, module) |
| `students` | student_number, first_name, last_name, email, school_class_id | student_number |
| `grades` | student_id, module_id, label, score /20, coefficient, graded_on | (étudiant, module, évaluation) |
| `absences` | student_id, module_id, absent_on, hours, is_justified | (étudiant, module, date) |
| `platform_logins` | student_id, logged_in_at, duration_minutes | (étudiant, date-heure) |
| `risk_rules` | factor, weight, start_threshold, critical_threshold, is_active, recommandations | factor |
| `risk_settings` | seuils des niveaux, fenêtre d'analyse, options | une ligne |
| `risk_assessments` | student_id, assessed_on, score, level, coverage, indicators, factors | (étudiant, date) |
| `risk_alerts` | student_id, risk_assessment_id, type, niveaux, status, suivi | risk_assessment_id |
| `import_batches`, `import_errors` | fichier, statut, compteurs ; ligne, colonne, message | — |

Les contraintes d'unicité rendent les imports rejouables : réimporter un fichier met à jour,
sans doublon.

## 4. Règles mathématiques

### 4.1 Période

Période étudiée = intersection de la fenêtre demandée (90 jours par défaut) et des dates de la
classe. Un étudiant n'est donc pas pénalisé avant la rentrée ni après la fin des cours.

### 4.2 Indicateurs

- **Moyenne** : moyenne de module `M_m = Σ(note × coef) / Σ coef`, puis
  moyenne générale `Σ(M_m × coef_m) / Σ coef_m`.
- **Assiduité (%)** : `100 × (1 − heures d'absence / heures prévues écoulées)`, avec
  `heures prévues écoulées = volume horaire × jours étudiés / jours de la période de la classe`.
- **Régularité (%)** : `100 × semaines actives / semaines étudiées`. Une semaine est active si
  l'étudiant s'est connecté au moins N jours distincts (2 par défaut).
- **Tendance des notes (points/30 jours)** : pente des moindres carrés, multipliée par 30.
  Chaque module est centré sur sa propre moyenne : `Σ(x − x̄_m)(y − ȳ_m) / Σ(x − x̄_m)²`. On évite
  ainsi de confondre « module plus difficile » et « baisse ». Il faut au moins 3 notes étalées sur
  21 jours, dans des modules notés plusieurs fois.
- **Évolution des connexions (%)** : L derniers jours comparés aux L jours précédents, avec
  `L = min(28, jours / 2)`.
- **Inactivité (jours)** : jours écoulés depuis la dernière connexion.

### 4.3 Gravité d'un facteur

Chaque facteur `i` a deux seuils : début du risque `d` et critique `c`.

```
g_i = 100 × clamp( (x − d) / (c − d), 0, 1 )
```

La même formule convient quand la valeur basse est mauvaise (moyenne : d = 12, c = 8) et quand la
valeur haute est mauvaise (inactivité : d = 7, c = 21).

| Facteur | Poids | Début | Critique |
|---|---|---|---|
| Moyenne générale | 30 | 12 /20 | 8 /20 |
| Assiduité | 25 | 90 % | 65 % |
| Régularité des connexions | 15 | 75 % | 25 % |
| Tendance des notes | 10 | −0,5 pt | −3 pts |
| Évolution des connexions | 10 | −20 % | −80 % |
| Inactivité | 10 | 7 j | 21 j |

Ces valeurs sont des choix pédagogiques de départ, pas des constantes scientifiques : le
responsable les modifie dans l'application.

### 4.4 Score

```
Score = Σ (poids_i × g_i) / Σ poids_i        sur les facteurs actifs et mesurables
```

- **Contribution** d'un facteur : `poids_i × g_i / Σ poids` ; leur somme redonne le score.
- **Fiabilité** : poids mesurables / poids actifs. Sous 50 %, l'étudiant est « Non évalué ».
  Une donnée absente n'est jamais remplacée par une valeur inventée.
- **Niveaux** : faible < 30 ≤ moyen < 60 ≤ élevé.
- **Règle de vigilance** (désactivable) : un facteur à 100 de gravité impose au moins le niveau
  moyen, pour qu'un signal critique ne soit pas masqué par de bonnes valeurs ailleurs.

Exemple : moyenne 9 (g = 75), assiduité 80 % (40), régularité 50 % (50), tendance −1 (20),
connexions −50 % (50), inactivité 7 j (0) →
`(30×75 + 25×40 + 15×50 + 10×20 + 10×50 + 0) / 100 = 47` → risque moyen.

### 4.5 Alertes

Comparaison avec l'évaluation précédente : passage à un niveau supérieur, hausse rapide
(+15 points sans changement de niveau) ou amélioration. Recalculer la même date met à jour
l'évaluation, sans dupliquer l'alerte.

## 5. Pages

1. **Tableau de bord** : filtres classe, module, étudiant, période ; indicateurs clés ; répartition
   du risque ; risque par classe ; facteurs dominants ; cartographie moyenne/assiduité ; évolution
   des moyennes, de l'assiduité, des connexions et du risque ; étudiants prioritaires.
2. **Étudiants à risque** : liste filtrable, facteurs expliqués, exports.
3. **Fiche étudiant** : décomposition du score, recommandations, évolution, modules, alertes.
4. **Alertes** : historique et suivi (nouvelle → en cours → clôturée).
5. **Imports** : dépôt, simulation, modèles CSV, journal d'erreurs.
6. **Règles de risque** : poids, seuils, simulation d'impact avant enregistrement.
7. **Méthodologie** : formules avec les paramètres en vigueur.
8. **Administration** : classes, modules, étudiants, utilisateurs.

## 6. Difficultés identifiées

| Difficulté | Solution |
|---|---|
| Le CSV d'absences ne donne pas le total des heures | Volume prévu par enseignement, proratisé |
| « Aucune ligne » : zéro absence ou fichier non importé ? | Mesurable seulement si la classe a des données de ce type |
| CSV d'Excel français : `;`, virgule décimale, Windows-1252 | Détection du séparateur et de l'encodage |
| Laravel Excel convertit les matricules en nombres | Lecture en texte, puis conversion contrôlée |
| Le plugin ApexCharts ignore les filtres de page | Widget parent qui émet `updateOptions` |
| Requêtes N+1 sur les indicateurs | Agrégations SQL par lot |
| Les connexions n'ont pas de module | Le filtre module ne s'applique qu'aux notes et absences |
| Modifier les règles réécrirait l'historique | Chaque évaluation conserve ses facteurs et ses seuils |
| Données de démonstration confondues avec le réel | Seeder séparé, bandeau et mention dans les exports |

## 7. Étapes

1. Socle, rôles, base · 2. Moteur d'indicateurs et de score · 3. Imports · 4. Données de
démonstration · 5. Administration · 6. Tableau de bord et fiche · 7. Alertes, règles, exports ·
8. Tests de bout en bout.
