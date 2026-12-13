# Diagramme Cairn

Le **diagramme Cairn** génère automatiquement une vue applicative à partir d'une sélection d'objets de la cartographie : entités, applications, services applicatifs, modules, bases de données et flux.

Contrairement aux [cartes](maps.fr.md), qui se composent à la main, le diagramme Cairn est **calculé** : on choisit les objets à représenter, Mercator trace les flux et les liens d'usage qui les relient, puis le diagramme est dessiné selon la notation [Cairn](https://github.com/R0kshan/cairn/).

Les diagrammes sont **enregistrés** : chacun porte un nom et une catégorie, et se retrouve dans une liste, comme les [cartes](maps.fr.md) et les [diagrammes BPMN](bpmn.fr.md). Seule la **sélection** d'objets est enregistrée : le dessin est recalculé à chaque affichage, il reflète donc toujours l'état actuel de la cartographie.

Ce mode est idéal pour :

- obtenir rapidement le schéma d'architecture d'une application ;
- visualiser les échanges entre plusieurs applications ;
- documenter un périmètre applicatif sans dessiner chaque boîte ;
- vérifier la cohérence des flux renseignés dans la cartographie.

🔍 Voir aussi l'outil [Exploration et Dépendances](features.fr.md)

## Accès

L'outil est accessible via *Outils ➡️ Diagramme Cairn*. Le menu **Outils** n'est visible qu'avec la permission `tools_access`.

Les diagrammes Cairn utilisent les mêmes permissions que les cartes et les diagrammes BPMN (`graph_*`), qui se cochent sur la page de [gestion des rôles](roles.fr.md) :

| Action                                     | Permission nécessaire |
|--------------------------------------------|-----------------------|
| Voir la liste, un diagramme, son aperçu    | `graph_access`        |
| Créer ou copier un diagramme               | `graph_create`        |
| Modifier un diagramme                      | `graph_edit`          |
| Supprimer un diagramme                     | `graph_delete`        |

L'ancienne permission `cairn_access` n'existe plus : elle est supprimée lors de la mise à jour.

Comme pour les cartes, il n'y a pas de propriétaire : tout utilisateur autorisé voit et modifie tous les diagrammes Cairn.

---

## Liste des diagrammes

La liste occupe la partie gauche de l'écran ; un clic sur une ligne affiche l'**aperçu** du diagramme dans la partie droite.

[<img src="/mercator/fr/images/cairn-list.png" width="700">](images/cairn-list.fr.png)

| Élément de l'interface | Rôle                                                                 |
|------------------------|----------------------------------------------------------------------|
| **Ajouter**            | Crée un nouveau diagramme                                            |
| **Nom**                | Ouvre la fiche du diagramme                                          |
| **Type**               | Catégorie libre du diagramme                                         |
| **Modifier**           | Ouvre l'éditeur du diagramme                                         |
| **Supprimer**          | Supprime le diagramme (après confirmation)                           |
| **Copier**             | Ouvre l'éditeur avec une copie du diagramme sélectionné              |
| <i class="bi bi-download"></i> | Télécharge le diagramme sélectionné au format SVG            |

Plusieurs diagrammes peuvent être supprimés en une fois en les cochant dans la liste.

---

## Créer ou modifier un diagramme

[<img src="/mercator/fr/images/cairn-edit.png" width="700">](images/cairn-edit.fr.png)

| Élément de l'interface  | Type                 | Rôle                                                                     |
|-------------------------|----------------------|--------------------------------------------------------------------------|
| **Nom**                 | Texte (64 caractères) | Nom du diagramme, aussi utilisé comme titre du dessin                   |
| **Type**                | Liste libre          | Catégorie du diagramme : choisir une catégorie existante ou en saisir une nouvelle |
| **Type d'objet**        | Liste déroulante     | Type d'objet à rechercher (entité, application, service, module, base de données, flux) |
| **Objet**               | Liste avec recherche | Sélectionne l'objet à ajouter (recherche sur le nom, 50 résultats maximum) |
| **Parents/enfants**     | Case à cocher        | Avec **Ajouter**, ajoute aussi les parents et les enfants directs de l'objet (voir ci-dessous) |
| **Ajouter**             | Bouton bleu          | Ajoute l'objet à la sélection                                            |
| **Effacer**             | Bouton rouge         | Vide toute la sélection                                                  |
| **Objets sélectionnés** | Étiquettes           | Objets dessinés dans le diagramme ; la croix d'une étiquette retire l'objet |
| **Diagramme**           | Zone de dessin       | Aperçu du diagramme, avec défilement s'il dépasse la largeur de la page  |
| **Enregistrer**         | Bouton               | Enregistre le nom, la catégorie et la sélection                          |

Le diagramme est **recalculé à chaque modification** de la sélection : il n'y a pas de bouton de génération.

Une sélection contient au moins **un** objet et au plus **50** : le diagramme est calculé dans le navigateur, et une sélection plus grande le rendrait trop lent. Au-delà, l'éditeur refuse les nouveaux objets et affiche un message ; un diagramme enregistré avant cette limite n'a pas d'aperçu tant qu'il n'a pas été réduit à 50 objets.

Quand la case **Parents/enfants** est cochée, **Ajouter** place aussi dans la sélection, comme objets distincts, les parents et les enfants directs de l'objet (un seul niveau) :

| Objet ajouté        | Parents ajoutés                        | Enfants ajoutés                 |
|---------------------|----------------------------------------|---------------------------------|
| Entité              | Entité parente                         | Entités rattachées              |
| Application         | —                                      | Services et bases de données    |
| Service applicatif  | Applications                           | Modules                         |
| Module applicatif   | Services applicatifs                   | —                               |
| Base de données     | Applications                           | —                               |
| Flux                | Source et destination du flux          | —                               |

Une application, un service, un module ou une base de données ajoute aussi ses **flux applicatifs** : chaque flux dont l'objet est la source ou la destination, suivi de l'objet à son autre extrémité, pour que le flux soit dessiné.

Les objets déjà sélectionnés ne sont pas ajoutés une deuxième fois, et ceux hors de votre périmètre sont ignorés. Chaque objet ajouté peut ensuite être retiré individuellement.

Si la notation Cairn détecte une incohérence, un message d'erreur (rouge) ou d'avertissement (orange) s'affiche au-dessus du diagramme.

### Copier un diagramme

Le bouton **Copier** ouvre l'éditeur avec le nom, la catégorie et la sélection du diagramme d'origine. Le nouveau diagramme n'est créé qu'à l'enregistrement.

---

## Fiche d'un diagramme

La fiche affiche le diagramme en grand, avec les boutons **Modifier**, **Copier**, **Supprimer** et <i class="bi bi-download"></i> (téléchargement SVG).

[<img src="/mercator/fr/images/cairn-show.png" width="700">](images/cairn-show.fr.png)

Sous le diagramme, la carte **Objets du diagramme** liste les objets sélectionnés, chacun avec un lien vers sa fiche.

---

## Construction du diagramme

Exemple de diagramme généré (diagramme « Chaîne de paie » des captures ci-dessus) :

[<img src="/mercator/fr/images/cairn-diagram.svg" width="800">](images/cairn-diagram.fr.svg)

### Seuls les objets sélectionnés sont dessinés

Le diagramme ne contient **que les objets de la liste** : aucun objet voisin n'est ajouté. Sélectionner une application ne dessine ni ses services ni ses modules, sélectionner une entité ne dessine pas ses applications.

| Élément du diagramme        | Quand il est dessiné                                                         |
|-----------------------------|------------------------------------------------------------------------------|
| Objet (entité, application, service, module, base de données) | Lorsqu'il est dans la liste                   |
| **Flux applicatif**         | Lorsque sa source **et** sa destination sont dans la liste, que le flux y soit lui-même ou non |
| **Lien d'usage** « utilise » | Lorsque les deux objets qu'il relie sont dans la liste                      |

Ajouter un flux ajoute toujours sa source et sa destination à la liste, même sans cocher **Parents/enfants**. Si l'une d'elles est ensuite retirée, le flux n'est plus dessiné. Pour compléter rapidement une sélection, cocher **Parents/enfants** avant **Ajouter** : les parents et enfants directs de l'objet sont ajoutés à la liste, par exemple les services, bases de données et flux d'une application.

### Imbrication des services et des modules

Un service ou un module est dessiné **à l'intérieur** de son application lorsque cette application est elle-même présente dans le diagramme. Les services sont en **vert**, les modules en blanc ; une note de légende l'indique.

S'il n'a aucune application propriétaire dans le diagramme, ou s'il en a plusieurs, il est dessiné comme une **boîte grise** indépendante. Une note de légende l'indique.

### Groupes applicatifs

Les applications qui appartiennent à un **bloc applicatif** sont regroupées dans un cadre **système** de Cairn (fond beige, bordure orange) portant le nom du bloc. La légende le nomme « Système », et une note précise que les systèmes représentent les blocs applicatifs.

### Entités

Les entités sont dessinées comme des **acteurs**, regroupés dans un cadre « Entités ». La **hiérarchie des entités** est reproduite entre entités sélectionnées : une entité apparaît dans le cadre de son ancêtre sélectionné le plus proche (entité parente, ou plus haut si l'entité parente n'est pas dans la liste). Les entités parentes qui ne sont pas dans la liste ne sont jamais dessinées.

Lorsqu'une entité sélectionnée est aussi la parente d'une autre entité sélectionnée, elle apparaît deux fois : comme acteur, et comme cadre regroupant ses sous-entités.

### Liens d'usage

En plus des flux, des **flèches en pointillés « utilise »** (trait fait de points) reproduisent les relations de la cartographie entre objets dessinés. La légende les décrit comme une « Dépendance — sans appel direct » :

| De           | Vers              | Relation dans Mercator                         |
|--------------|-------------------|------------------------------------------------|
| Entité       | Application       | Entités utilisatrices de l'application         |
| Application  | Base de données   | Bases de données de l'application              |
| Entité       | Base de données   | Entités utilisatrices de la base de données    |
| Entité       | Module applicatif | Entités du module                              |

Un lien d'usage n'ajoute jamais d'objet au diagramme : il ne relie que des objets déjà dessinés. Il n'est pas tracé lorsqu'un flux relie déjà les deux objets.

---

## Représentation

La planche ci-dessous montre chaque composant tel que Mercator le dessine :

[<img src="/mercator/fr/images/cairn-components.svg" width="700">](images/cairn-components.fr.svg)

| Objet Mercator              | Représentation dans le diagramme                                     |
|-----------------------------|----------------------------------------------------------------------|
| Bloc applicatif             | Cadre « Système » (beige, bordure orange) contenant ses applications |
| Application                 | Boîte contenant ses services et modules                              |
| Application externe         | Nœud externe (si elle ne contient aucun service ni module dessiné)   |
| Service applicatif          | Boîte verte imbriquée dans son application, ou boîte grise s'il est orphelin |
| Module applicatif           | Boîte blanche imbriquée dans son application, ou boîte grise s'il est orphelin |
| Base de données             | Stockage de données                                                  |
| Base de données externe     | Nœud externe                                                         |
| Entité                      | Acteur, dans le cadre de son ancêtre sélectionné le plus proche      |
| Flux applicatif             | Flèche de la source vers la destination (voir ci-dessous)            |
| Flux bidirectionnel         | Deux flèches, une dans chaque sens                                   |

Une application ou une base de données est considérée comme **externe** lorsque son attribut *Externe* contient le mot « extern » (sans tenir compte des majuscules), par exemple « Externe » ou « External ».

### Libellé des flux

Le libellé d'un flux se compose de :

1. son **nom** (à défaut, sa nature) ;
2. sur une seconde ligne, les **informations échangées**, triées par nom ; au-delà de trois, seul leur nombre est indiqué, par exemple `Client, Commande, Facture (+2)` ;
3. entre parenthèses sous le libellé, sa **nature** (par exemple « API ») et la mention **chiffré** si le flux est chiffré.

Un flux dont l'une des extrémités n'est pas dessinée (objet hors périmètre ou supprimé) n'est pas affiché.

### Titre et langue

Le titre du diagramme est son **nom**. Les textes ajoutés par Mercator (titre par défaut, cadre « Entités », « utilise », « chiffré », légende) et ceux de la notation Cairn suivent la langue de l'utilisateur (français ou anglais).

---

## Visibilité et objets masqués

Les objets proposés, dessinés et listés respectent le [périmètre](perimeters.fr.md) et les droits de [cartographe](cartographers.fr.md) de l'utilisateur : un objet hors périmètre n'apparaît ni dans la recherche, ni dans le diagramme, ni dans la liste des objets, et son nom n'est jamais affiché. Il en va de même pour les entités parentes et les informations échangées.

Deux utilisateurs aux périmètres différents peuvent donc voir le même diagramme différemment.

Lorsqu'un objet sélectionné a été supprimé ou n'est plus visible, il est ignoré. Un bandeau indique alors combien d'objets ne sont plus visibles, sans les nommer. Enregistrer le diagramme depuis l'éditeur retire ces objets de la sélection.

---

## Corbeille

En mode [corbeille](admin.fr.md#corbeille), la liste des diagrammes Cairn n'affiche que les diagrammes supprimés, qui peuvent être consultés, prévisualisés et restaurés. La vue d'ensemble de la corbeille leur consacre une ligne distincte de celles des cartes et des diagrammes BPMN.

---

## Exemples

### Architecture d'une application

> *« Quels sont les composants de RH-Solution ? »*

1. **Ajouter** un diagramme, nommé par exemple `RH-Solution - architecture`
2. Type d'objet : **Applications**, objet : `RH-Solution`
3. Cocher **Parents/enfants** ➡️ **Ajouter**
4. Ajouter de la même façon les modules de chaque service, puis **Enregistrer**

Le diagramme montre RH-Solution avec ses services, leurs modules et ses bases de données, ainsi que les flux qui les relient.

### Échanges entre deux applications

> *« Comment RH-Solution et Paie communiquent-elles ? »*

1. Ajouter l'application `RH-Solution`
2. Ajouter l'application `Paie`

Seuls les flux directs entre les deux applications sont tracés. Pour voir les échanges entre leurs services et modules, ajouter aussi ces services et modules.

### Applications utilisées par une entité

> *« Quelles applications utilise la Direction financière ? »*

1. Type d'objet : **Entités**, objet : `Direction financière` ➡️ **Ajouter**
2. Ajouter les applications de l'entité

L'entité est reliée par une flèche en pointillés à chacune des applications ajoutées.

### Un flux précis

> *« Entre quels composants passe le flux Export-Salaires ? »*

1. Type d'objet : **Flux applicatifs**, objet : `Export-Salaires` ➡️ **Ajouter**

La source et la destination du flux sont ajoutées à la liste : le diagramme montre les deux objets et la flèche qui les relie.

---

## Bonnes pratiques

- **Commencer petit** : quelques objets suffisent souvent ; utiliser **Parents/enfants** pour compléter la sélection, puis retirer ce qui n'est pas utile.
- **Nommer et classer les diagrammes** : le nom sert de titre au dessin, la catégorie (*Type*) permet de regrouper les diagrammes dans la liste.
- **Renseigner les liens application ↔ service ↔ module** : sans eux, les services et modules apparaissent en gris, hors de leur application.
- **Nommer les flux et renseigner leur nature, leur chiffrement et les informations échangées** : ils forment le libellé de la flèche.
- **Renseigner les liens d'usage** (entités utilisatrices, bases de données des applications) pour qu'ils apparaissent en pointillés.
- **Renseigner l'entité parente** des entités pour que leur organisation apparaisse dans le diagramme.
- **Utiliser les blocs applicatifs** pour regrouper visuellement les applications d'un même domaine.
- **Renseigner l'attribut *Externe*** des applications et bases de données hébergées hors de l'organisation pour les distinguer dans le diagramme.

---

## Pour aller plus loin

La notation et le moteur de rendu sont ceux du projet open source [Cairn](https://github.com/R0kshan/cairn/).

La vue applicative de Cairn propose d'autres composants que Mercator n'utilise pas encore (file de messages, logos…), comme dans cet exemple tiré de la documentation du projet :

[<img src="/mercator/images/cairn-example.svg" width="700">](images/cairn-example.svg)

*Exemple issu du projet [Cairn](https://github.com/R0kshan/cairn/blob/main/examples/application-small.cairn), sous licence [Apache 2.0](https://github.com/R0kshan/cairn/blob/main/LICENSE).*
