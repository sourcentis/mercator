# Application

Mercator offre une interface intuitive permettant de visualiser, explorer et analyser l'ensemble des objets de votre cartographie du système d'information.

[<img src="/mercator/fr/images/homepage.png" width="700">](images/homepage.fr.png)

*📑 Note: Vous pouvez cliquer sur les images pour les agrandir*

---

## Page principale

La page principale est divisée en trois parties :

* Les niveaux de conformité

  [<img src="/mercator/fr/images/maturity.png" width="700">](images/maturity.fr.png)

* La répartition des objets de la cartographie par domaine

  [<img src="/mercator/fr/images/repartition.png" width="700">](images/repartition.fr.png)

* La carte proportionnelle globale des objets de la cartographie

  [<img src="/mercator/fr/images/treemap.png" width="700">](images/treemap.fr.png)

Chaque élément est sélectionnable et donne accès à la liste des objets de la cartographie sélectionnés.

---

## Les menus
  [<img src="/mercator/fr/images/menu.png" width="500">](images/menu.fr.png)

* 📕 Le menu latéral gauche permet d’accéder:
    * au tableau de bord
    * au travers des vues, aux différents écrans de gestion des objets de la cartographie
    * aux écrans de gestion des rôles et des utilisateurs
    * au bouton de déconnexion
* 📘 Le menu supérieur donne accès :
    * ☰ pour réduire le menu latéral gauche
    * Aux [vues](./cartography.fr.md)
    * Aux préférences
    * Aux outils (exploration, dépendances, rapports...)
    * A l'aide en ligne (documentation, guide...)
* 📒 Outil de recherche

---

## Les fenêtres des objets
Lorsque vous cliquez sur un objet dans le menu latéral gauche, une fenêtre s’affiche et liste tous les objets de cette catégorie.

Cette fenêtre contient un certain nombre d'options:
  [<img src="/mercator/fr/images/asset.png" width="700">](images/asset.fr.png)

* 📒 Les cases de sélection `🔲`permettent de choisir les objets pour les actions proposées.
* 📗 Le bouton `Column Visibility` permet de choisir les colonnes à afficher.
* 📕 Le bouton `Search` permet de chercher un objet.
* 📘 Le bouton `Copy` permet de copier dans le presse-papiers toutes les lignes par défaut, ou uniquement celles que vous avez sélectionnées."
* 📓 Les boutons `Csv`, `Excel`, `PDF` et `Print` Permettent d'exporter l'ensemble de la liste ou la sélection.

### Propriétaire et responsable

Les formulaires des objets d'infrastructure, des applications, des bases de données et des
blocs applicatifs se terminent par un bloc **Propriétaire et responsable** contenant deux
listes :

* **Propriétaire** : l'entité à laquelle l'objet appartient ou est dédié ;
* **Responsable** : l'entité qui administre l'objet.

Seules les entités visibles dans vos périmètres sont proposées. La fiche de l'objet affiche
les deux entités avec un lien vers leur fiche, et la fiche d'une entité liste ses **objets
possédés** et ses **objets administrés**, groupés par type. Les listes de l'infrastructure
physique et logique, des applications et des bases de données ont des colonnes **Propriétaire** et **Responsable**, masquées par défaut : le
bouton `Column Visibility` permet de les afficher. Voir le
[modèle de données](model.md#owner-responsible).

---

## Exploration de la cartographie

Il est possible d'explorer la cartographie. 
Cette fonction est disponible via le menu supérieur **"outils"**.

### Filtres

  [<img src="/mercator/fr/images/expfilters.png" width="700">](images/expfilters.fr.png)

- Le menu déroulant filtre permet de limiter l'exploration à un ou plusieurs domaines.
- Le champ "Objet" permet de sélectionner un élément de la cartographie et de l'ajouter à l'exploration en cliquant sur `ajouter`.

---

### Affinage

  [<img src="/mercator/fr/images/expdepth.png" width="700">](images/expdepth.fr.png)  

- Le bouton "Recommencer" permet de réinitialiser la recherche.
- La profondeur et la direction permettent de peaufiner l'affichage des niveaux d'explorations souhaités.
- Le bouton "Supprimer" permet de retirer l'élément sélectionné de l'exploration de la cartographie.
- le bouton "déployer" lance l'exploration uniquement si un objet a été ajouté.

---

### Sauvegarde et rendu

  [<img src="/mercator/fr/images/expsave.png" width="500">](images/expsave.fr.png)

- Vous pouvez sauvegarder l'image générée en cliquant sur le bouton qui se situe sous la visualisation
- Vous pouvez changer le rendu dans le menu qui se situe sous la visualisation.

---

### Résultat

  [<img src="/mercator/fr/images/explore.png" width="700">](images/explore.fr.png)

Un double click sur un objet permet d'ajouter toutes ses connexions dans la visualisation.

💡 *Pour obtenir plus d'information, veuillez lire la page [Fonctionnalité Exploration](./features.fr.md)*

---

## Analyse des Dépendances

Mercator permet d'analyser le graphe de dépendances de n'importe quel objet du système d'information, en amont ou en aval et ce sur plusieurs niveaux. Cet écran d'analyse est accessible depuis le menu supérieur **"outils"**.

### Filtres

  [<img src="/mercator/fr/images/depfilters.png" width="700">](images/depfilters.fr.png)

- Les menu déroulants de filtres (Type ou attributs) permettent de restreindre la recherche et l'affichage à un ou plusieurs domaines ou attributs.
- Le champ "Objet" permet de sélectionner un élément de la cartographie et de le définir comme point de recherche de dépendances.
- 📢 *Note: l'affichage des dépendances, est restreinte par les filtres.*

---

### Affinage

  [<img src="/mercator/fr/images/depdepth.png" width="700">](images/depdepth.fr.png)

- Le bouton "Recommencer" permet de réinitialiser la recherche.
- La profondeur et la direction permettent de peaufiner l'affichage des dépendances souhaitées.

---

### Rendu

  [<img src="/mercator/fr/images/depsave.png" width="500">](images/depsave.fr.png)

- Vous pouvez télécharger l'image générée en cliquant sur le bouton qui se situe sous la visualisation
- Vous pouvez changer le rendu dans le menu qui se situe sous la visualisation.

---

### Résultat

  [<img src="/mercator/fr/images/dependency.png" width="700">](images/dependency.fr.png)

Un double click sur un objet quitte les dépendances et affiche toutes ses informations.

💡 *Pour obtenir plus d'information, veuillez lire la page [Fonctionnalité Dependances](./features.fr.md)*
