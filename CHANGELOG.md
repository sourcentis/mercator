# Changelog

All notable changes to Mercator are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Owner and responsible entities (`owner_id`, `responsible_id`, references to
  `entities.id`) on sites, buildings, bays, physical servers, switches,
  routers, security devices, storage devices, WiFi terminals, peripherals,
  phones, workstations, physical links, clusters, logical servers, subnetworks,
  VLANs, networks, WANs, MANs, LANs, applications, databases and application
  blocks. The owner is the entity the object belongs to or is dedicated to
  (NetBox *tenant*), the responsible is the entity administering it (NetBox
  *owner*). Forms offer the entities visible in the user's perimeters, show
  pages and cartography views link them, the entity page lists its owned and
  administered objects grouped by type. The physical and logical infrastructure,
  application and database lists offer *Owner* and *Responsible* columns, hidden by default (column
  visibility button). Changes are audited.
- `php artisan mercator:check-responsible-migration` lists the remaining
  `responsible` text values and the entities created automatically by their
  migration, for review.
- Author tracking on every audited object: new `created_by`, `updated_by` and
  `deleted_by` columns (references to `users.id`, set to `NULL` when the user is
  purged). They are filled automatically on creation, update and soft delete.
  A `NULL` value means the change was made by the system (console command,
  synchronisation, job).
- The object footer shows who created and who last modified the object, for
  users holding the `audit_log_access` permission.
- Retention section on information (#2727): retention period
  (`retention_period`), final disposition (`final_disposition`) and notes
  (`retention_notes`). Available in the forms, the information page, the list
  (hidden columns), the API and the cartography report.

### Changed

- **Breaking (API and UI)**: the free-text responsible fields are replaced by
  entity references, and the columns that already pointed to an entity are
  renamed. The old names are no longer accepted by the API (they are ignored):

  | Object | Old field | New field |
  |---|---|---|
  | workstations | `entity_id` | `owner_id` |
  | applications | `entity_resp_id` | `responsible_id` |
  | applications | `responsible` (text) | `responsible_id` |
  | databases | `entity_resp_id` | `responsible_id` |
  | databases | `responsible` (text) | `responsible_id` |
  | physical-servers | `responsible` (text) | `responsible_id` |
  | peripherals | `responsible` (text) | `responsible_id` |
  | application-blocks | `responsible` (text) | `responsible_id` |
  | subnetworks | `responsible_exp` (text) | `responsible_id` |
  | networks | `responsible` (text) | `owner_id` |
  | networks | `responsible_sec` (text) | `responsible_id` |

  Eloquent relations (API `include`): `Workstation::entity` becomes `owner`,
  `Application::entityResp` and `Database::entityResp` become
  `responsibleEntity`, `Entity::respApplications` and `Entity::databases`
  become `responsibleApplications` and `responsibleDatabases`. Saved queries
  using these names must be updated. The `responsible` fields of activities,
  data processing and relations are unchanged.
- Maturity levels now check `responsible_id` / `owner_id` instead of the text
  fields.
- `mercator-glpi` must be adapted: it sends `responsible` as text on
  peripherals and applications (`PeripheralMapper`, `ApplicationMapper`,
  `ApplianceMapper` in applications mode), which is now ignored.
- Bulk relation updates (children buildings, application blocks, gateways,
  VLANs, etc.) now set `updated_by`.
- API `mass-destroy` endpoints now delete objects one by one: the deletions are
  audited and `deleted_by` is recorded.
- The Excel export no longer includes the `created_by`, `updated_by` and
  `deleted_by` columns.
- The unused `retention` column of `information` is renamed to
  `retention_period` (API field name changes accordingly).

### Upgrade

The migration fills the author columns of existing objects from the audit
history (first creator, last editor, author of the deletion). Objects without
audit history keep empty author columns until their next modification.

Back up the database before upgrading. The migration
`2026_12_08_000001_migrate_responsible_text_to_entities` converts the free-text
responsible fields into entity references: the value is split on `,` and `;`,
the first value is looked up by name (case and edge spaces ignored, deleted
entities excluded) among the entities of the object's perimeter and created
when missing (description *Créée automatiquement lors de la migration du champ
responsable*, one entity per name and perimeter); the other values are appended
to the object's description (*Responsables d'origine : …*). Applications and
databases keep their existing responsible entity: their text values that
differ from it are appended to the description. A summary is written to
`storage/logs/responsible-migration.log`.

After the upgrade, run `php artisan mercator:check-responsible-migration` and
review the created entities, especially those created from
`applications.responsible`, which often held person names. The text columns are
kept read-only in this release and will be dropped in the next one.
