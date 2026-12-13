# Cairn Diagram

The **Cairn diagram** automatically generates an application view from a selection of mapped objects: entities, applications, application services, modules, databases and flows.

Unlike [maps](maps.md), which you compose by hand, the Cairn diagram is **computed**: you pick the objects to show, Mercator draws the flows and usage links between them, and the diagram is drawn using the [Cairn](https://github.com/R0kshan/cairn/) notation.

Diagrams are **saved**: each one has a name and a category, and is listed like [maps](maps.md) and [BPMN diagrams](bpmn.md). Only the **selection** of objects is saved: the drawing is computed again every time it is displayed, so it always reflects the current state of the map.

This mode is ideal for:

- quickly getting the architecture diagram of an application;
- visualising exchanges between several applications;
- documenting an application scope without drawing every box;
- checking the consistency of the flows recorded in the map.

🔍 See also the [Exploration and Dependencies](features.md) tool

## Access

The tool is available from *Tools ➡️ Cairn diagram*. The **Tools** menu is only visible with the `tools_access` permission.

Cairn diagrams use the same permissions as maps and BPMN diagrams (`graph_*`), which are set on the [role management](roles.md) page:

| Action                                   | Required permission |
|------------------------------------------|---------------------|
| See the list, a diagram, its preview     | `graph_access`      |
| Create or copy a diagram                 | `graph_create`      |
| Edit a diagram                           | `graph_edit`        |
| Delete a diagram                         | `graph_delete`      |

The former `cairn_access` permission no longer exists: it is removed during the upgrade.

As for maps, diagrams have no owner: every authorised user sees and edits every Cairn diagram.

---

## Diagram list

The list takes up the left part of the screen; clicking a row shows a **preview** of the diagram on the right.

[<img src="/mercator/images/cairn-list.png" width="700">](images/cairn-list.png)

| Interface element | Purpose                                                        |
|-------------------|----------------------------------------------------------------|
| **Add**           | Creates a new diagram                                          |
| **Name**          | Opens the diagram page                                         |
| **Type**          | Free category of the diagram                                   |
| **Edit**          | Opens the diagram editor                                       |
| **Delete**        | Deletes the diagram (after confirmation)                       |
| **Copy**          | Opens the editor with a copy of the selected diagram           |
| <i class="bi bi-download"></i> | Downloads the selected diagram as SVG             |

Several diagrams can be deleted at once by ticking them in the list.

---

## Creating or editing a diagram

[<img src="/mercator/images/cairn-edit.png" width="700">](images/cairn-edit.png)

| Interface element    | Type                 | Purpose                                                                  |
|----------------------|----------------------|--------------------------------------------------------------------------|
| **Name**             | Text (64 characters) | Name of the diagram, also used as the title of the drawing               |
| **Type**             | Free list            | Category of the diagram: pick an existing category or type a new one     |
| **Object type**      | Drop-down list       | Type of object to search for (entity, application, service, module, database, flow) |
| **Object**           | Searchable list      | Selects the object to add (search on the name, 50 results at most)       |
| **Parents/children** | Checkbox             | With **Add**, also adds the direct parents and children of the object (see below) |
| **Add**              | Blue button          | Adds the object to the selection                                         |
| **Clear**            | Red button           | Empties the whole selection                                              |
| **Selected objects** | Tags                 | Objects drawn in the diagram; the cross of a tag removes the object      |
| **Diagram**          | Drawing area         | Preview of the diagram, scrolling when wider than the page               |
| **Save**             | Button               | Saves the name, the category and the selection                           |

The diagram is **recomputed on every change** to the selection: there is no generate button.

A selection holds at least **one** object and at most **50**: the diagram is computed in the browser, and a larger selection would make it too slow. Beyond that, the editor refuses new objects and shows a message; a diagram saved before this limit has no preview until it is brought down to 50 objects.

When the **Parents/children** box is ticked, **Add** also puts the direct parents and children of the object (one level) in the selection, as separate objects:

| Added object         | Parents added                     | Children added               |
|----------------------|-----------------------------------|------------------------------|
| Entity               | Parent entity                     | Attached entities            |
| Application          | —                                 | Services and databases       |
| Application service  | Applications                      | Modules                      |
| Application module   | Application services              | —                            |
| Database             | Applications                      | —                            |
| Flow                 | Source and destination of the flow | —                           |

An application, a service, a module or a database also adds its **application flows**: each flow the object is the source or the destination of, followed by the object at its other end, so that the flow is drawn.

Objects already selected are not added twice, and those outside your perimeter are ignored. Each added object can then be removed on its own.

When the Cairn notation detects an inconsistency, an error (red) or warning (orange) message is shown above the diagram.

### Copying a diagram

The **Copy** button opens the editor with the name, category and selection of the original diagram. The new diagram is only created when it is saved.

---

## Diagram page

The diagram page shows the diagram in full size, with the **Edit**, **Copy**, **Delete** and <i class="bi bi-download"></i> (SVG download) buttons.

[<img src="/mercator/images/cairn-show.png" width="700">](images/cairn-show.png)

Below the diagram, the **Objects of the diagram** card lists the selected objects, each with a link to its page.

---

## How the diagram is built

Example of a generated diagram (the "Payroll chain" diagram of the screenshots above):

[<img src="/mercator/images/cairn-diagram.svg" width="800">](images/cairn-diagram.svg)

### Only the selected objects are drawn

The diagram holds **only the objects of the list**: no neighbouring object is added. Selecting an application draws neither its services nor its modules, selecting an entity does not draw its applications.

| Diagram element              | When it is drawn                                                             |
|------------------------------|------------------------------------------------------------------------------|
| Object (entity, application, service, module, database) | When it is in the list                            |
| **Application flow**         | When its source **and** its destination are in the list, whether the flow itself is or not |
| **"uses" usage link**        | When both objects it links are in the list                                   |

Adding a flow always adds its source and its destination to the list, even without ticking **Parents/children**. If one of them is removed afterwards, the flow is no longer drawn. To complete a selection quickly, tick **Parents/children** before **Add**: the direct parents and children of the object are added to the list, for instance the services, databases and flows of an application.

### Nesting of services and modules

A service or module is drawn **inside** its application when that application is itself present in the diagram. Services are **green**, modules are white; a legend note says so.

When it has no owning application in the diagram, or several, it is drawn as a standalone **grey box**. A legend note says so.

### Application groups

Applications that belong to an **application block** are grouped in a Cairn **system** frame (beige fill, orange border) bearing the name of the block. The legend calls it "System", and a note states that systems represent application blocks.

### Entities

Entities are drawn as **actors**, grouped in an "Entities" frame. The **entity hierarchy** is reproduced between selected entities: an entity appears in the frame of its closest selected ancestor (its parent entity, or higher up when the parent entity is not in the list). Parent entities that are not in the list are never drawn.

When a selected entity is also the parent of another selected entity, it appears twice: as an actor, and as the frame grouping its sub-entities.

### Usage links

On top of flows, **dotted "uses" arrows** reproduce the relations recorded in the map between drawn objects. The legend describes them as "Dependency — no direct call":

| From         | To                 | Relation in Mercator                     |
|--------------|--------------------|------------------------------------------|
| Entity       | Application        | Entities using the application           |
| Application  | Database           | Databases of the application             |
| Entity       | Database           | Entities using the database              |
| Entity       | Application module | Entities of the module                   |

A usage link never adds an object to the diagram: it only links objects that are already drawn. It is not drawn when a flow already links the two objects.

---

## Representation

The sheet below shows each component as Mercator draws it:

[<img src="/mercator/images/cairn-components.svg" width="700">](images/cairn-components.svg)

| Mercator object             | Representation in the diagram                                        |
|-----------------------------|----------------------------------------------------------------------|
| Application block           | "System" frame (beige, orange border) containing its applications  |
| Application                 | Box containing its services and modules                              |
| External application        | External node (when it contains no drawn service or module)          |
| Application service         | Green box nested in its application, or grey box when orphaned       |
| Application module          | White box nested in its application, or grey box when orphaned       |
| Database                    | Datastore                                                            |
| External database           | External node                                                        |
| Entity                      | Actor, in the frame of its closest selected ancestor entity          |
| Application flow            | Arrow from the source to the destination (see below)                 |
| Bidirectional flow          | Two arrows, one in each direction                                    |

An application or a database is considered **external** when its *External* attribute contains the word "extern" (case-insensitive), for instance "External" or "Externe".

### Flow labels

The label of a flow is made of:

1. its **name** (or, failing that, its nature);
2. on a second line, the **exchanged information**, sorted by name; beyond three, only their number is shown, for instance `Customer, Invoice, Order (+2)`;
3. in parentheses below the label, its **nature** (for instance "API") and the word **encrypted** when the flow is encrypted.

A flow with one end not drawn (object outside the perimeter or deleted) is not shown.

### Title and language

The title of the diagram is its **name**. The texts added by Mercator (default title, "Entities" frame, "uses", "encrypted", legend) and those of the Cairn notation follow the user's language (English or French).

---

## Visibility and hidden objects

The objects offered, drawn and listed follow the user's [perimeter](perimeters.md) and [cartographer](cartographers.md) rights: an object outside the perimeter appears neither in the search, nor in the diagram, nor in the list of objects, and its name is never shown. The same applies to parent entities and exchanged information.

Two users with different perimeters may therefore see the same diagram differently.

When a selected object has been deleted or is no longer visible, it is ignored. A banner then shows how many objects are no longer visible, without naming them. Saving the diagram from the editor removes those objects from the selection.

---

## Trash

In [trash](admin.md#trash) mode, the Cairn diagram list only shows deleted diagrams, which can be viewed, previewed and restored. The trash overview gives them their own row, separate from maps and BPMN diagrams.

---

## Examples

### Architecture of an application

> *"What are the components of HR-Solution?"*

1. **Add** a diagram, named for instance `HR-Solution - architecture`
2. Object type: **Applications**, object: `HR-Solution`
3. Tick **Parents/children** ➡️ **Add**
4. Add the modules of each service the same way, then **Save**

The diagram shows HR-Solution with its services, their modules and its databases, and the flows between them.

### Exchanges between two applications

> *"How do HR-Solution and Payroll communicate?"*

1. Add the `HR-Solution` application
2. Add the `Payroll` application

Only the direct flows between the two applications are drawn. To see the exchanges between their services and modules, add those services and modules too.

### Applications used by an entity

> *"Which applications does the Finance department use?"*

1. Object type: **Entities**, object: `Finance department` ➡️ **Add**
2. Add the applications of the entity

The entity is linked by a dotted arrow to each of the added applications.

### A specific flow

> *"Between which components does the Payroll-Export flow go?"*

1. Object type: **Application flows**, object: `Payroll-Export` ➡️ **Add**

The source and destination of the flow are added to the list: the diagram shows both objects and the arrow between them.

---

## Good practices

- **Start small**: a few objects are often enough; use **Parents/children** to complete the selection, then remove what is not useful.
- **Name and categorise diagrams**: the name is the title of the drawing, the category (*Type*) groups diagrams in the list.
- **Record application ↔ service ↔ module links**: without them, services and modules appear in grey, outside their application.
- **Name flows and record their nature, encryption and exchanged information**: they make up the label of the arrow.
- **Record usage links** (entities using applications, databases of applications) so that they appear as dotted arrows.
- **Record the parent entity** of entities so that their organisation appears in the diagram.
- **Use application blocks** to visually group the applications of a same domain.
- **Fill in the *External* attribute** of applications and databases hosted outside the organisation to tell them apart in the diagram.

---

## Going further

The notation and the rendering engine come from the open source [Cairn](https://github.com/R0kshan/cairn/) project.

The Cairn application view offers other components that Mercator does not use yet (message queue, logos…), as in this example taken from the project documentation:

[<img src="/mercator/images/cairn-example.svg" width="700">](images/cairn-example.svg)

*Example from the [Cairn](https://github.com/R0kshan/cairn/blob/main/examples/application-small.cairn) project, under the [Apache 2.0](https://github.com/R0kshan/cairn/blob/main/LICENSE) licence.*
