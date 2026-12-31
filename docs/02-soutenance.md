# Scénario de soutenance (environ 10 minutes)

## Avant de commencer

Recréer les données de démonstration **le jour même** : les dates sont calculées à partir d'aujourd'hui. Attention, la première commande efface la base.

```bash
php artisan migrate:fresh --seed
```

```bash
php artisan db:seed --class=DemoSeeder
```

```bash
php artisan serve
```

## Démonstration

1. **Tableau de bord** (`responsable@demo.test`). Présenter le bandeau des indicateurs, puis filtrer par classe : les chiffres, les anneaux et les graphiques changent.
2. **Étudiants à risque.** Montrer les facteurs affichés pour chaque étudiant, puis exporter la liste.
3. **Fiche du premier étudiant de la liste.** Lire l'explication du score : mesure, seuils, gravité, points. La somme des points donne le score. Montrer ensuite l'évolution du risque et les recommandations.
4. **Imports CSV.** Importer `storage/app/demo/notes_avec_erreurs.csv` en simulation : 1 ligne correcte, 6 rejetées, chacune avec sa raison. Importer ensuite `notes_valides.csv`, puis le réimporter : les lignes sont mises à jour, sans doublon.
5. **Règles de risque.** Changer un seuil et lancer la simulation : l'effet est visible avant d'enregistrer.
6. **Alertes.** Prendre une alerte en charge, puis la clôturer.
7. **Droits.** Se connecter avec `enseignant@demo.test` : seules ses classes sont visibles, et l'adresse `/regles-de-risque` est refusée (403).

## Questions probables

**Pourquoi des règles et pas de l'intelligence artificielle ?**
Le cahier des charges demande des règles configurables. Un modèle prédictif aurait besoin d'un historique réel d'abandons, que nous n'avons pas. Avec des règles, chaque point du score se justifie.

**D'où viennent les poids et les seuils ?**
Ce sont des valeurs de départ choisies pour le projet. Le responsable peut les modifier. Il faudrait les ajuster avec les données réelles de l'établissement.

**Que se passe-t-il s'il manque des données ?**
Le facteur non mesurable est retiré du calcul et la fiabilité baisse. Sous 50 % du poids total, l'étudiant est « non évalué » et non « sans risque ».

**Pourquoi un étudiant au score bas peut-il être en risque moyen ?**
Un facteur arrivé au seuil critique impose au moins le niveau moyen. Sinon, de bonnes notes pourraient cacher une disparition de la plateforme.

**Comment est calculée la tendance des notes ?**
C'est la pente des notes sur 30 jours. Chaque module est comparé à lui-même, pour ne pas confondre une baisse avec un module plus difficile.

**Si les règles changent, l'historique change-t-il ?**
Non. Chaque évaluation est enregistrée avec sa date et les règles appliquées ce jour-là.

**Comment sont faites les animations ?**
En CSS et avec un petit fichier JavaScript (`public/js/animations.js`), sans Node.js ni bibliothèque ajoutée. Les graphiques utilisent les animations d'ApexCharts. Aucun calcul n'est fait dans le navigateur.

**Comment les données sont-elles protégées ?**
Les droits sont vérifiés côté serveur et les requêtes sont limitées aux classes de l'enseignant. Des tests automatiques le contrôlent.
