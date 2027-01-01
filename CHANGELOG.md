# Changelog

All notable changes to Mercator are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Mercator uses calendar versioning: each release is named after its date
(`YYYY.MM.DD`).

Entries from 2024-12 to 2026-12 were reconstructed from the commit and pull
request history; references such as `(#2803)` point to pull requests of
[sourcentis/mercator](https://github.com/sourcentis/mercator/pulls) (formerly
`dbarzin/mercator`). Dependency bumps, asset rebuilds and Helm chart version
bumps are not listed.

## [Unreleased]

## [2027.01.01] - 2027-01-01

### Security

- Audit log: password hashes and session tokens are always removed from the
  recorded properties, and login, logout and SSO entries no longer record the URL
  query string (which contained the Keycloak authorization code). This is
  hardening: no password hash was recorded before.

### Fixed

- Helm repository: older chart versions can be installed again, and digests match
  the published charts. Versions that were never published as a release are no
  longer listed.
- Content Security Policy: the rich text editor (CKEditor) no longer logs an
  `eval` violation on every page. The violation had no functional effect
  (reported in issue #2827).

## [2026.12.30] - 2026-12-30

### Security

- Queries: a user who is only cartographer of some objects no longer gets all the
  objects of the same type, in results, relations and filters, on the web and
  through the API. With perimeters enabled, results are also limited to the
  perimeters where the user holds the `_show` permission. Reported by Peter
  Wilfahrt (@p-w).
- Signed CSV export links run with the current rights and perimeters of the user
  who created them, and stop working when the query is modified.

### Upgrade

- **Breaking**: signed CSV export links created before this release are refused.
  Generate them again with the *Copy URL* button of the query.

## [2026.12.29] - 2026-12-29

### Fixed

- Physical infrastructure view: filtering by site no longer hides the servers
  attached directly to the site, without building or bay.
- Physical inventory export: workstations, phones and Wi-Fi terminals are no
  longer repeated for each bay of their building, and the *Type* column of
  storage devices contains their type instead of their name.
- Physical inventory export: the equipment of the bays attached directly to a
  site, without building, is no longer missing.

## [2026.12.28] - 2026-12-28

### Added

- `TRUSTED_PROXIES` setting: addresses of the reverse proxies allowed to give
  the IP address of the client.

### Fixed

- Password reset: a new link can be requested again 15 minutes after the
  previous one; an unused link used to block all later requests.
- Behind a reverse proxy, the login and audit logs and the rate limits can use
  the IP address of the client instead of the address of the proxy.

### Security

- Password reset links are only sent to the address stored for the user
  (GHSA-7wc8-3q5c-365f).
- Password reset links expire after 60 minutes, and password reset requests are
  rate limited.
- Keycloak login: a local account is only matched when its login or email is
  the same, accents included, and never through an empty email
  (GHSA-8qfw-78cx-qmcc).
- LDAP login: accents are significant when matching the typed identifier with
  the directory entry and the local account (GHSA-8qfw-78cx-qmcc).
- Password reset links always use the address set in `APP_URL`.

### Upgrade

- This release was published twice on 2026-12-28. If you installed it before the
  `TRUSTED_PROXIES` setting was added, install it again
  (`docker pull ghcr.io/sourcentis/mercator:2026.12.28`).
- With Keycloak or LDAP, users whose login (or email, for Keycloak) differs from
  their Mercator account by an accent are no longer matched: login is refused,
  or a new account is created when auto-provisioning is enabled. Align both
  values before upgrading.
- Password reset links older than 60 minutes stop working; request a new one.
- Check that `APP_URL` is the public address of Mercator: it is now used for
  password reset links. With the Helm chart, it is the `reverse_proxy` value
  (`http://localhost` by default).
- Behind a reverse proxy, set `TRUSTED_PROXIES` to the address of the proxy.
  Without it, the address of the proxy is still used, as before.

## [2026.12.18] - 2026-12-18

### Added

- Cairn diagrams: the *parents/children* option also adds the application flows
  of the selected objects together with the object at their other end (#2811).
- Cairn editor: adding a flow also adds its source and destination (#2812).

### Changed

- Cairn diagrams only draw the selected objects.

### Fixed

- Query engine: empty string filters behave the same on every execution path,
  and the query editor preserves `NOT` and quotes (#2818).

### Removed

- Leftover `license:check` scheduled task, `LicenseWarning` middleware and
  `license` config key (#2816).

## [2026.12.13] - 2026-12-13

### Added

- Cairn 1.0.0: Cairn diagrams are saved as graphs, with their own graph
  permissions, parents/children selection and system blocks.
- Cairn documentation with screenshots.

### Fixed

- Map and BPMN deletion is restricted to their own diagram class.
- English validation messages: broken placeholders restored (including
  `exceeds_maximum_number`), wording aligned with Laravel's stock messages,
  `before_or_equal` and `between` corrected, missing `date_equals`,
  `ends_with`, `starts_with` and `uuid` messages added (#2807).

## [2026.12.10] - 2026-12-10

### Changed

- Object name maximum length raised from 32 to 64 characters on the remaining
  objects.

### Fixed

- Demo data SQL uses the renamed owner/responsible columns.

## [2026.12.09] - 2026-12-09

### Added

- Owner and responsible entities (`owner_id`, `responsible_id`, references to
  `entities.id`) on sites, buildings, bays, physical servers, switches,
  routers, security devices, storage devices, WiFi terminals, peripherals,
  phones, workstations, physical links, clusters, logical servers, subnetworks,
  VLANs, networks, WANs, MANs, LANs, applications, databases and application
  blocks (#2803). The owner is the entity the object belongs to or is
  dedicated to (NetBox *tenant*), the responsible is the entity administering
  it (NetBox *owner*). Forms offer the entities visible in the user's
  perimeters, show pages and cartography views link them, the entity page
  lists its owned and administered objects grouped by type. The physical and
  logical infrastructure, application and database lists offer *Owner* and
  *Responsible* columns, hidden by default (column visibility button). Changes
  are audited.
- `php artisan mercator:check-responsible-migration` lists the remaining
  `responsible` text values and the entities created automatically by their
  migration, for review.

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
- Container name maximum length extended from 32 to 64 characters (#2797).
- The database *type* label is renamed to *Type*.

### Fixed

- Docker: the entrypoint rejects at startup an `APP_KEY` that is not a 32-byte
  key.

### Security

- `phpmailer/phpmailer` raised to `^7.4` (6.x is blocked by security
  advisories) (#2800).

### Upgrade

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

## [2026.12.02] - 2026-12-02

### Fixed

- PostgreSQL: the `rename_m_applications` migration uses
  `Schema::getForeignKeys` (#2792), and id sequences are reset after seeding
  (#2791).
- `Router::clusters()` uses the `cluster_router` pivot table.

## [2026.11.30] - 2026-11-30

### Fixed

- Bay maturity is computed without requiring a building.
- The close button of the query link dialog is moved to the top-right corner.

### Security

- Docker: the hardcoded `APP_KEY` is removed from the image; each instance must
  provide its own key.

## [2026.11.26] - 2026-11-26

### Added

- Lifecycle fields on assets (commissioning date, warranty end, end of life,
  serial number), shown in a dedicated *Lifecycle* section on asset pages; the
  physical server install date moves to that section (#2788).
- `query_export` permission, audit logs and expiry display for signed query
  export links.
- Markdown links are supported in the URL fields of applications (#2780).
- Cairn diagram documentation.

### Changed

- Documentation: Keycloak guide rewritten (configuration, fallback, role sync,
  troubleshooting); LDAP guide fixed (group DN, role case, TLS,
  troubleshooting); Red Hat install guide fixed (PHP 8.4 via Remi, Passport key
  permissions, PHP-FPM socket, SELinux, scheduler user, Pest tests).

### Fixed

- API `_like` and `search` filters failed on PostgreSQL (invalid `ESCAPE`
  clause) (#2782).
- CPE sync is throttled and resumes on NVD errors (#2777), and falls back to
  anonymous access when NVD rejects the API key; `.env.example` uses
  `NVD_API_URL`.
- Keycloak SSO button hidden with `KEYCLOAK_ENABLED`, and SSO error messages
  not displayed.
- Error 403 when changing the password from the profile page (#2774).
- Audit log history crashed on null or escaped properties.
- Orphan security need columns dropped from relations (#2784).
- Leaked `rand_*` functions removed from schema dumps (#2773).
- CSP allows `blob:` images for upload previews (#2779).

## [2026.11.15] - 2026-11-15

### Changed

- Cairn diagrams are re-enabled in the menu, role pages and build;
  `cairn_access` is granted to the explore roles.

## [2026.11.12] - 2026-11-12

### Added

- Retention section on information (#2727): retention period
  (`retention_period`), final disposition (`final_disposition`) and notes
  (`retention_notes`). Available in the forms, the information page, the list
  (hidden columns), the API and the cartography report.
- Nightly database cleanup (`mercator:db-cleanup`) of audit logs and deleted
  objects, with configurable retention (Configuration → Cleanup tab).
- Trash mode, from the Cleanup tab, to browse and restore deleted objects,
  including maps and BPMN diagrams; in trash mode the dashboard counts only
  deleted objects, global search is disabled and the explore and clone buttons
  are hidden.
- Content Security Policy, enforced by default, with a per-request nonce on
  every inline script; inline event handlers are replaced by data attributes,
  heatmap chart libraries are bundled and external fonts dropped. The CSP mode
  is shown on the information page.
- Documentation: a screenshot of each configuration tab; perimeters,
  reminders, notifications and Monarc tabs documented.

### Changed

- The unused `retention` column of `information` is renamed to
  `retention_period` (API field name changes accordingly).

### Fixed

- Concurrent Word exports could mix their content: PhpWord temporary files are
  now isolated per export.
- CSP allows `data:` fonts for the BPMN editor glyph font.

### Removed

- Unused Sass sources.

## [2026.11.10] - 2026-11-10

### Added

- A free query DSL can be executed through the API without saving it.

### Fixed

- SMTP settings are shared by all mails, which always use STARTTLS with
  certificate verification and honor `MAIL_SMTP_SECURE` and
  `MAIL_SMTP_AUTO_TLS` (#2767); the test mail shows a readable error (#2766).
- Saved queries: `is_public` is kept when omitted on update, the `query` array
  is accepted on API update and the DSL is validated on update and mass writes.

### Security

- Saved queries enforce ownership, visibility and read-only access;
  `query_show` can execute queries, and object rights are checked on `FIELDS`
  and `WHERE` relations (#2760).

## [2026.11.07] - 2026-11-07

### Added

- Author tracking on every audited object: new `created_by`, `updated_by` and
  `deleted_by` columns (references to `users.id`, set to `NULL` when the user is
  purged). They are filled automatically on creation, update and soft delete.
  A `NULL` value means the change was made by the system (console command,
  synchronisation, job).
- The object footer shows who created and who last modified the object, for
  users holding the `audit_log_access` permission.
- First name and last name of application administrators.
- Enterprise guide.

### Changed

- Bulk relation updates (children buildings, application blocks, gateways,
  VLANs, etc.) now set `updated_by`.
- API `mass-destroy` endpoints now delete objects one by one: the deletions are
  audited and `deleted_by` is recorded.
- The Excel export no longer includes the `created_by`, `updated_by` and
  `deleted_by` columns.

### Fixed

- API lists returned nothing for non-admin users when the session cookie was
  kept (#2754).
- Keycloak role sync reads the roles from the raw userinfo.

### Security

- Document and icon uploads are restricted to editors, with size and type
  validation (GHSA-f6g2-8x59-5xjq).

### Upgrade

The migration fills the author columns of existing objects from the audit
history (first creator, last editor, author of the deletion). Objects without
audit history keep empty author columns until their next modification.

## [2026.11.03] - 2026-11-03

### Added

- Search logical servers and other objects by attributes and type (#2750).
- Icon on information.

### Changed

- Docker images are tagged with an immutable version tag (#2740).
- CSRF protection extends `PreventRequestForgery` instead of the deprecated
  `VerifyCsrfToken`.

### Fixed

- Custom icons were hidden for users without the configure permission (#2748).
- Application clone failed (error 500) on string multi-valued fields (#2741).
- Helm: invalid `secret-env` Secret (#2739).

### Security

- Stored XSS in application events escaped; the `XSRF-TOKEN` cookie is
  `HttpOnly`.
- `symfony/mime` updated to 8.1.10 (CVE-2026-45070) (#2745).

## [2026.10.22] - 2026-10-22

### Changed

- Sidebar toggle button moved to the left and aligned with the sidebar icons;
  query index buttons hidden when not allowed.
- Docker: `version` removed from `docker-compose`.

### Fixed

- Multi-select lists lost values in several forms (#2724).
- GDPR (data processing) editor (#2723).
- TLS connection to MariaDB.

## [2026.10.11] - 2026-10-11

### Added

- Filter on logical flows in the map editor.
- Administrators in the application model (#2718).

### Fixed

- Graph filters.
- Missing `GLOB_BRACE` on Alpine (#2721).

### Security

- Access control on documents.
- XSS sanitization.

## [2026.10.10] - 2026-10-10

### Added

- Role assignment screen.

### Security

- Privilege escalation through role management fixed.

## [2026.10.09] - 2026-10-09

### Added

- REST API for graphs (maps).
- `GROUP BY` in queries (#2693); query pagination reworked (#2701).
- Icon on processes (#2704).
- Documentation for perimeters, BPMN and maps (#2689).

### Changed

- Query performance improved.

### Fixed

- CKEditor fields were stripped by input sanitization.
- `icon_id` missing from fillable attributes.

## [2026.10.05] - 2026-10-05

### Fixed

- Documents in ODT and PDF formats (#2684).
- Perimeters.

### Security

- Neutralization of input during web page generation (XSS) (#2685).

## [2026.10.03] - 2026-10-03

### Added

- Comments field on application services and modules (#2660).
- Security measures linked to a processing shown in the processing register
  (#2670).
- Application type column visibility (#2664), VLAN id search in subnetworks
  (#2652), zones on the role page (#2653).
- URL list fields accept `file://` links and are normalized (#2663, #2667).
- Filter on the administration view; ecosystem filter reworked.
- Maximum number of nodes per graph: objects are not drawn when the graph is
  too large.

### Changed

- Graph size computation improved; Graphviz engine changed in the views.
- LDAP documentation updated.

### Fixed

- Relation document API (#2679).
- SQLite migrations; schema dump files restored (#2651).
- Demo data: Faker is only used in development.

## [2026.09.21] - 2026-09-21

### Added

- Perimeter API and permissions.
- Comments on applications (#2641).
- Hidden columns on bays and physical links (#2629).
- Scenario test data file.

### Changed

- Map editor: new edit menu and contextual menu (#2630, #2634), improved
  rectangle sizing (#2632).

### Fixed

- Rectangle resize (#2633, #2642), missing buttons (#2639), roles filter.

### Removed

- Group/ungroup in the map editor.

## [2026.09.17] - 2026-09-17

### Added

- Perimeters: objects and users are scoped to perimeters, with a perimeter
  seeder and perimeters on admin users.
- Type and attributes on all objects.
- Common footer on object pages.
- *Status* column in the applications list (#2609); applications shown in the
  application service details (#2618).
- Application documentation field turned into a validated list of URLs (#2619).
- Map editor: rectangles inside rectangles (#2582), configurable flow labels
  (#2585).
- CC recipients on reminders; icon on storage devices (#2593).
- Some permissions marked as deprecated.

### Changed

- Role editor improved (#2605).
- Pagination: server-side on the cartographers index (#2608), preserved in the
  session (#2602), default page size changed.
- Performance: eager loading on views (#2614), graph size limit (#2616), at
  most 500 nodes in the report.
- Access denied returns 403 instead of 404.
- Application type is unique.

### Fixed

- Audit log missing on mass delete.
- Model binding (#2603), cache clearing (#2613).

## [2026.08.28] - 2026-08-28

### Added

- Cairn application diagrams (controller, service, views, tests), hidden from
  the menu for now.
- Sort order on relation importance.

### Changed

- Inactive logical servers are shown in another color and excluded from the
  maturity computation.

### Fixed

- Logical server install/update dates and install date format.
- Report generation, query `exists` (#2564), class names in imports (#2569),
  workstation edit.

## [2026.08.18] - 2026-08-18

### Fixed

- Application flows view and flow details.
- BPMN download icon and translations.

## [2026.08.16] - 2026-08-16

### Fixed

- BPMN editor build and file import.

## [2026.08.14] - 2026-08-14

### Added

- BPMN export; the BPMN editor moves to the `@sourcentis/bpmn-editor` package
  (#2545).
- Monarc integration: MOSP service, Monarc view and selection state (#2496).
- Custom cartography report with report templates and settings; physical
  infrastructure report improved (#2488).
- Cascading Site / Building / Bay selects in physical location forms; the
  building site is auto-selected from its parent building.
- Map editor: undo on style changes, arc edge type (#2473), zoom in Graphviz
  and dependency views (#2525), network view resized to the window (#2520).
- Link between directories and applications.
- `UrlList` validation rule (#2514).
- French user guide pages (#2466) and documentation translations (#2467).

### Changed

- Maturity: buildings require a site at level 1; bay maturity updated.
- Application name maximum length increased.
- Frontend sources reorganised (`resources/graphs`, `resources/charts`,
  `resources/BPMN`), dead JavaScript removed.

### Fixed

- HTTP 500 on PostgreSQL.
- SVG export, graph height in the explorer and dependency views (#2526).
- Physical links import, attributes on physical links, deleting objects inside
  rectangles (#2465).
- PhpWord zip handling in reports (#2490).
- Typo *Mervator* in reports (#2536).

## [2026.06.28] - 2026-06-28

### Added

- Settings stored in the database: `config/mercator.php` moves to the database
  (#2440).
- Attributes and types on more objects (#2451).
- Copy URL button (#2446); application–process link (#2443).
- Map editor: center button.

### Fixed

- Error 500 on a logical server with a soft-deleted domain (#2436).
- API `_like` filter (#2448), case-insensitive search, bay–site link (#2449),
  objects linked to a site (#2437).
- Map editor panning and focus; double image generation.
- Migration from SQLite; backup table.

### Removed

- Patching from roles.

## [2026.06.19] - 2026-06-19

### Added

- External reference on all models (#2425).

### Fixed

- Mass store and mass update API endpoints dropped fields.
- Entity exploration, missing links, default entity icon, missing permissions.
- Performance issue (#2421).

## [2026.06.11] - 2026-06-11

### Added

- Search on source and destination of links.
- VLAN on subnetworks and VLAN id.
- Soft delete on cartographers; empty permissions for cartographers.
- Notifications sent in BCC.

### Changed

- Repository moved from `dbarzin/mercator` to `sourcentis/mercator`.
- Map edges limited to 1000 and restricted to logical flows; flow count
  limited to avoid loops.
- Helm: sensitive information passed through a Secret (#2392).

### Fixed

- Maturity level 3 report variable (#2399).
- Bay not shown; empty password (#2380).

## [2026.06.05] - 2026-06-05

### Added

- Notifications on objects.
- Cartographer job; cartographers can access audit logs.
- Database anonymisation script.

### Changed

- Upgraded to Laravel 13.
- Maturity count simplified.

### Fixed

- Helm deployment template and chart-releaser workflow (#2369, #2370, #2371).
- Gauge labels (#2367).

## [2026.05.30] - 2026-05-30

### Added

- Pagination on logical flows and other lists.
- Show attributes; zone description in the zone index (#2352).

### Changed

- Memory consumption and attribute fetching optimised (#2355, #2356, #2357).
- Default color is blue.

### Fixed

- Missing physical links in views; unique names with soft-deleted objects;
  storing physical switches (#2347).
- Helm chart index, workflow and documentation URLs after the
  `dbarzin` → `sourcentis` migration (#2362, #2363).

## [2026.05.25] - 2026-05-25

### Added

- Explorer and dependency views distinguish flows (blue) from links (black
  dashed) (#2339).
- Security zones documentation (#2334); new backup plan.

### Fixed

- Application event deletion.
- Zone API, domain update, CVE.

## [2026.05.19] - 2026-05-19

### Added

- Security zones: zone management in roles, zones on the home page, layout and
  explorer.
- Mass actions and mass destroy on saved queries.

### Fixed

- Missing timestamps in backups.

### Security

- Missing access control in queries.
- Server-side request forgery.

## [2026.05.12] - 2026-05-12

### Added

- API endpoint to execute a query.
- `format=csv` on reports.
- Parameter for CPE sync.

### Changed

- **Breaking**: `m_application` renamed to `application`, and `domaines` to
  `domains` (classes, fields, routes).
- Unique constraint removed on directories.
- Documentation built with MkDocs Material (#2291).

### Fixed

- Maturity levels, audit log URL and null subject, SQL parser, event rights.
- SVG export improved.

## [2026.04.27] - 2026-04-27

### Added

- Queries: hidden queries and hidden levels, `has` operator.
- Users, roles and permissions in the API and data model documentation
  (#2277).

### Fixed

- Login controller, application event rights.

## [2026.04.23] - 2026-04-23

### Added

- Query engine with saved queries and `/api/queries`.
- BPMN editor and BPMN fonts.
- Startup banner.
- CVE documentation.

### Changed

- Mercator is fully open source again: the `mercator-core` package is
  reintegrated in the application.
- Graphviz rendering moves from `d3-graphviz` to WebAssembly Graphviz.
- Deleted applications are filtered out.

### Fixed

- Logical infrastructure view, reports, LDAP enabled flag.

### Security

- DOM text reinterpreted as HTML (code scanning alert 24) (#2257).

## [2026.04.15] - 2026-04-15

### Added

- Link between application modules and entities (#2244).

### Fixed

- Access right error, patching.

### Removed

- SweetAlert2.

## [2026.04.10] - 2026-04-10

### Added

- Backups: model, API, explorer and report.
- Subnetworks on external connected entities and in the API.
- New fields on LANs, WANs, containers and physical routers (VLANs, routers).
- Hidden description column.

## [2026.04.02] - 2026-04-02

### Added

- Documents API and document permissions.
- Custom icons (#2164).
- Applications on workstations, in the forms and the API (#2185).
- Show/hide ports in maps.

### Changed

- Information form (#2178) and data processing (#2158) reworked.
- Documentation: dependency graph and exploration (#2195, #2199), CIDT in
  maturity (#2197), data model updates.

### Fixed

- Certificate API, activity API, login controller (#2163), SQLite migration,
  icons on physical security devices.

## [2026.03.19] - 2026-03-19

### Added

- Security devices in exploration, with dedicated icons (#2145).
- Network explore button and more exploration options.
- Link between certificates and applications.

### Fixed

- Application flows, missing links with routers and external connected
  entities in the explorer.

## [2026.03.12] - 2026-03-12

### Added

- Dependency graph.
- Engine selection in the explorer.
- Clusters in logical flows; information links (#2116).
- Link between domains and logical servers (#2128).
- Distinct and overridable HTML page titles (#2107).

### Changed

- Styles moved to Bootstrap 5.
- Node.js 24.

## [2026.03.10] - 2026-03-10

### Fixed

- Docker image version (#2108), PHPStan.

## [2026.03.08] - 2026-03-08

### Added

- Icon on physical switches (#2094).

### Changed

- New view layout (#2095); global search results improved (#2099).

### Fixed

- Clone building (#2097); Docker HTML Purifier cache.

## [2026.03.04] - 2026-03-04

### Added

- Parent MAN (#2088).

### Fixed

- API access: JSON responses forced, `client_id` type.

## [2026.03.03] - 2026-03-03

### Added

- MySQL `SSL_VERIFY_SERVER_CERT` parameter (#2085).

### Fixed

- Passport 12 → 13 migration (#2082, #2084).

## [2026.03.02] - 2026-03-02

### Fixed

- Passport 13 migration moved out of the Docker entrypoint.

## [2026.03.01] - 2026-03-01

### Added

- Attribute filter in the explorer, for every object with attributes (#2063,
  #2070).
- Description of maturity levels; documentation in the menu.

### Changed

- Save buttons are green (#2072).
- Documentation pages link their FR/EN versions (#2064).

## [2026.02.25] - 2026-02-25

### Added

- Security guide.

### Fixed

- API access from the web UI (#2047), password change, duplicate links with
  subnetworks, SQLite schema for Passport 13 (#2051).

## [2026.02.24] - 2026-02-24

### Added

- Flows on the show pages of application objects.
- Exploration documentation (#2037).

### Changed

- Migrated to Laravel Passport 13 (#2040); old OAuth tables removed.
- Multiple links between the same objects are spread out (#2034).

### Fixed

- Duplicated physical links and physical link creation; missing links in the
  explorer (#2032).

## [2026.02.22] - 2026-02-22

### Added

- Color and type on physical links (#2023).

### Security

- Security headers (#2030), XSS protection (entities and other inputs)
  (#2029).

## [2026.02.17] - 2026-02-17

### Added

- Clusters in global search (#2017); IP addresses shown and updated on change
  (#2016).

## [2026.02.15] - 2026-02-15

### Added

- New explorer.

## [2026.02.13] - 2026-02-13

### Added

- CPE on application modules.

### Fixed

- CPE sync (#1998), search, Docker compose (#1996), SSO tests.

### Security

- CSRF on the API; vulnerabilities fixed (#1988).

## [2026.02.09] - 2026-02-09

### Added

- Keycloak fallback to local login (#1984).

### Security

- API vulnerability fixed.

## [2026.02.08] - 2026-02-08

### Added

- `mass-store`, `mass-update` and filters on every API controller (#1779).

## [2026.02.06] - 2026-02-06

### Added

- Containers in the API.
- Module check.

### Changed

- Data model and API documentation updated (FR/EN) (#1967, #1969, #1974).

## [2026.02.04] - 2026-02-04

### Added

- Trusted proxies.
- Missing containers and links in the API (#1961, #1962).

### Changed

- PHP 8.4 required.

### Fixed

- Access rights (#1933, #1934), null rendering engine (#1936).

## [2026.01.26] - 2026-01-26

### Added

- Applications in the API; flows ↔ information link (#1923).
- Password reset email (#1920); CPE can be cleared (#1919).
- Building loop detection (#1904).
- Rate limiting documentation.

### Changed

- Application structure migrated to Laravel 11; `php-intl` required.
- `p` keyboard shortcut disabled (#1922).

### Fixed

- Rate limiter, logical flow subnetwork links (#1906).

## [2026.01.19] - 2026-01-19

### Added

- Link between modules and services; container field on applications and
  databases.
- Login/logout logs (#1888).
- Database icon in the explorer.
- Auto-hide sidebar (#1897).
- Priority check on logical flows (#1901).

### Fixed

- Subnet inside a subnet; multi-select.

## [2026.01.16] - 2026-01-16

### Fixed

- Group permissions for OpenShift (#1875); labels and layout.

## [2026.01.15] - 2026-01-15

### Added

- Graphs in views; operations shown in tasks (#1867).
- Details in information system models (#1863).
- Print CSS rules.
- Full CPE sync (#1854) and CPE check script (#1852).

### Fixed

- Missing delete report.

## [2026.01.09] - 2026-01-09

### Added

- Clone application (#1848).
- BPMN link.

### Fixed

- INSTALL files location (#1841).

## [2026.01.02] - 2026-01-02

### Added

- Security device in logical flows (#1794).
- Role to manage modules; auto-provisioning role.
- Handles on map edges.
- Network view import.
- MariaDB schema.
- Audit log pagination.

### Changed

- Search improved; Docker image build optimised.

### Fixed

- Docker healthcheck (#1804), `FORCE_HTTPS`, logical flow chain, graph with
  room in room (loop protection).

### Removed

- Licence from the database; old commands.

## [2025.12.01] - 2025-12-01

### Added

- Modules management: module discovery, registry, menu registry and cache
  (#1757).
- Domain models moved to the `mercator-core` package (#1772).
- `mass-store`, `mass-update` and filters on the activities API endpoint
  (#1771).
- Roles in the users API; clusters in the logical servers API (#1785).
- LDAP: nested groups and logging (#1778).
- Interface and class on logical flows (#1754).
- BPMN graphs.
- PostgreSQL schema (#1742).

### Fixed

- PostgreSQL migrations and ids (#1740, #1748), audit log (#1786), import of
  logical flows.

## [2025.11.12] - 2025-11-12

### Fixed

- Minor fixes after the 2025.11.10 release.

## [2025.11.10] - 2025-11-10

### Added

- Link between network switches and VLANs (#1708).
- Reports in the API.
- Clusters linked to routers; multiple clusters on servers (#1632, #1634).
- Date and time in SVG export (#1630).
- Pest test suite and Larastan (PHPStan).

### Changed

- Maturity levels reviewed (#1706).
- Flow name renamed to *nature* in schemas (#1629).
- Application service name length extended.
- `env()` calls replaced by `config()`.

### Fixed

- PostgreSQL migrations (#1663), SQLite migrations.
- Results display with containers (#1685).
- Flow edit with databases.

## [2025.10.12] - 2025-10-12

### Added

- Sub-buildings.
- Attributes on application flows.

### Changed

- Docker image moves to Alpine 3.22 (#1609); Helm deployment uses the official
  PostgreSQL image (#1608).

## [2025.10.03] - 2025-10-03

### Added

- Import and export (including n–m relations), with visual feedback.
- CVE: CVE page with score, `cpe:sync` command, CPE on WiFi terminals, version
  in CPE requests, improved `cve-search` command.
- Crisis directory and BIA, RPO and MTDL in reports; import report page.
- Multiple legal bases in GDPR processing.
- Containers linked to databases (#1384, #1385).
- Logical routers in clusters; security devices linked to physical security
  devices.
- External reference id on entities; application administrators (#1422).
- Map editor: layout button, SVG export, rendering engine selection.
- Icons on logical and physical servers (#1321) and on the sidebar.
- Logical servers associated in the PhysicalServer API (#1529); filter on the
  applications API (#1378).
- Helm chart published with chart-releaser and Artifact Hub metadata.
- Autofocus and keyboard shortcuts; clear button on Select2 fields.

### Changed

- Name maximum length extended to 64 characters on many objects (entities,
  macro-processes, logical flows, logical servers, application blocks,
  physical switches).
- Admin users merged into users (#1407).
- *Bridge* renamed to *Gateway*; *baie* renamed to *rack* (#1283).
- Passwords are hashed through a model mutator.
- Report image quality improved.

### Fixed

- PostgreSQL sequences (#1350) and SQL compatibility (#1320, #1386).
- Memory issues (#1247), password reset (#1248), CPE guesser (#1270),
  security control assignment (#1309).
- Physical link explorer (#1428), logical flow destination IP range (#1436),
  document upload (#1462).

## [2025.03.21] - 2025-03-21

### Added

- Keycloak authentication and auto-provisioning (#1176).
- Containers in the cartography and container views (#1069).
- External connected entities in maps (#1048); icons on processes (#1059).
- Links between operations and processes, applications and activities.
- Configuration and test pages; insights.
- Docker and Kubernetes/OpenShift support improvements (ports, probes,
  `USE_DEMO_DATA`) (#1077, #1084, #1090); LDAP user class can be overridden
  (#1064).

### Changed

- Performance of index pages improved (#1124, #1151, #1158).
- Larger explore screen (#1193); process and operation names up to 64
  characters.

### Fixed

- CVE search and CVE mails (#1112), access rights (#1139), application install
  date (#1131), physical server creation (#1169), missing gateway (#1171).

## [2025.01.11] - 2025-01-11

### Added

- Parameter page.
- Delete key in the map editor.
- Documentation of the conformity calculation.

### Changed

- Login page improved; DataTables and libraries updated.
- Building name max length.

### Fixed

- Patching rights, invalid permission, date parsing.

## [2024.12.1] - 2024-12-01

### Added

- Authenticity security parameter (#989).
- Type on logical servers (#959).
- SQLite schema (#972).

### Fixed

- CVE search (#977), notifications (#978), Keycloak provider name (#979),
  application modules in the explorer (#974), mail subject (#954).

[Unreleased]: https://github.com/sourcentis/mercator/compare/2027.01.01...HEAD
[2027.01.01]: https://github.com/sourcentis/mercator/compare/2026.12.30...2027.01.01
[2026.12.30]: https://github.com/sourcentis/mercator/compare/2026.12.29...2026.12.30
[2026.12.29]: https://github.com/sourcentis/mercator/compare/2026.12.28...2026.12.29
[2026.12.28]: https://github.com/sourcentis/mercator/compare/2026.12.18...2026.12.28
[2026.12.18]: https://github.com/sourcentis/mercator/compare/2026.12.13...2026.12.18
[2026.12.13]: https://github.com/sourcentis/mercator/compare/2026.12.10...2026.12.13
[2026.12.10]: https://github.com/sourcentis/mercator/compare/2026.12.09...2026.12.10
[2026.12.09]: https://github.com/sourcentis/mercator/compare/2026.12.02...2026.12.09
[2026.12.02]: https://github.com/sourcentis/mercator/compare/2026.11.30...2026.12.02
[2026.11.30]: https://github.com/sourcentis/mercator/compare/2026.11.26...2026.11.30
[2026.11.26]: https://github.com/sourcentis/mercator/compare/2026.11.15...2026.11.26
[2026.11.15]: https://github.com/sourcentis/mercator/compare/2026.11.12...2026.11.15
[2026.11.12]: https://github.com/sourcentis/mercator/compare/2026.11.10...2026.11.12
[2026.11.10]: https://github.com/sourcentis/mercator/compare/2026.11.07...2026.11.10
[2026.11.07]: https://github.com/sourcentis/mercator/compare/2026.11.03...2026.11.07
[2026.11.03]: https://github.com/sourcentis/mercator/compare/2026.10.22...2026.11.03
[2026.10.22]: https://github.com/sourcentis/mercator/compare/2026.10.11...2026.10.22
[2026.10.11]: https://github.com/sourcentis/mercator/compare/2026.10.10...2026.10.11
[2026.10.10]: https://github.com/sourcentis/mercator/compare/2026.10.09...2026.10.10
[2026.10.09]: https://github.com/sourcentis/mercator/compare/2026.10.05...2026.10.09
[2026.10.05]: https://github.com/sourcentis/mercator/compare/2026.10.03...2026.10.05
[2026.10.03]: https://github.com/sourcentis/mercator/compare/2026.09.21...2026.10.03
[2026.09.21]: https://github.com/sourcentis/mercator/compare/2026.09.17...2026.09.21
[2026.09.17]: https://github.com/sourcentis/mercator/compare/2026.08.28...2026.09.17
[2026.08.28]: https://github.com/sourcentis/mercator/compare/2026.08.18...2026.08.28
[2026.08.18]: https://github.com/sourcentis/mercator/compare/2026.08.16...2026.08.18
[2026.08.16]: https://github.com/sourcentis/mercator/compare/2026.08.14...2026.08.16
[2026.08.14]: https://github.com/sourcentis/mercator/compare/2026.06.28...2026.08.14
[2026.06.28]: https://github.com/sourcentis/mercator/compare/2026.06.19...2026.06.28
[2026.06.19]: https://github.com/sourcentis/mercator/compare/2026.06.11...2026.06.19
[2026.06.11]: https://github.com/sourcentis/mercator/compare/2026.06.05...2026.06.11
[2026.06.05]: https://github.com/sourcentis/mercator/compare/2026.05.30...2026.06.05
[2026.05.30]: https://github.com/sourcentis/mercator/compare/2026.05.25...2026.05.30
[2026.05.25]: https://github.com/sourcentis/mercator/compare/2026.05.19...2026.05.25
[2026.05.19]: https://github.com/sourcentis/mercator/compare/2026.05.12...2026.05.19
[2026.05.12]: https://github.com/sourcentis/mercator/compare/2026.04.27...2026.05.12
[2026.04.27]: https://github.com/sourcentis/mercator/compare/2026.04.23...2026.04.27
[2026.04.23]: https://github.com/sourcentis/mercator/compare/2026.04.15...2026.04.23
[2026.04.15]: https://github.com/sourcentis/mercator/compare/2026.04.10...2026.04.15
[2026.04.10]: https://github.com/sourcentis/mercator/compare/2026.04.02...2026.04.10
[2026.04.02]: https://github.com/sourcentis/mercator/compare/2026.03.19...2026.04.02
[2026.03.19]: https://github.com/sourcentis/mercator/compare/2026.03.12...2026.03.19
[2026.03.12]: https://github.com/sourcentis/mercator/compare/2026.03.10...2026.03.12
[2026.03.10]: https://github.com/sourcentis/mercator/compare/2026.03.08...2026.03.10
[2026.03.08]: https://github.com/sourcentis/mercator/compare/2026.03.04...2026.03.08
[2026.03.04]: https://github.com/sourcentis/mercator/compare/2026.03.03...2026.03.04
[2026.03.03]: https://github.com/sourcentis/mercator/compare/2026.03.02...2026.03.03
[2026.03.02]: https://github.com/sourcentis/mercator/compare/2026.03.01...2026.03.02
[2026.03.01]: https://github.com/sourcentis/mercator/compare/2026.02.25...2026.03.01
[2026.02.25]: https://github.com/sourcentis/mercator/compare/2026.02.24...2026.02.25
[2026.02.24]: https://github.com/sourcentis/mercator/compare/2026.02.22...2026.02.24
[2026.02.22]: https://github.com/sourcentis/mercator/compare/2026.02.17...2026.02.22
[2026.02.17]: https://github.com/sourcentis/mercator/compare/2026.02.15...2026.02.17
[2026.02.15]: https://github.com/sourcentis/mercator/compare/2026.02.13...2026.02.15
[2026.02.13]: https://github.com/sourcentis/mercator/compare/2026.02.09...2026.02.13
[2026.02.09]: https://github.com/sourcentis/mercator/compare/2026.02.08...2026.02.09
[2026.02.08]: https://github.com/sourcentis/mercator/compare/2026.02.06...2026.02.08
[2026.02.06]: https://github.com/sourcentis/mercator/compare/2026.02.04...2026.02.06
[2026.02.04]: https://github.com/sourcentis/mercator/compare/2026.01.26...2026.02.04
[2026.01.26]: https://github.com/sourcentis/mercator/compare/2026.01.19...2026.01.26
[2026.01.19]: https://github.com/sourcentis/mercator/compare/2026.01.16...2026.01.19
[2026.01.16]: https://github.com/sourcentis/mercator/compare/2026.01.15...2026.01.16
[2026.01.15]: https://github.com/sourcentis/mercator/compare/2026.01.09...2026.01.15
[2026.01.09]: https://github.com/sourcentis/mercator/compare/2026.01.02...2026.01.09
[2026.01.02]: https://github.com/sourcentis/mercator/compare/2025.12.01...2026.01.02
[2025.12.01]: https://github.com/sourcentis/mercator/compare/2025.11.12...2025.12.01
[2025.11.12]: https://github.com/sourcentis/mercator/compare/2025.11.10...2025.11.12
[2025.11.10]: https://github.com/sourcentis/mercator/compare/2025.10.12...2025.11.10
[2025.10.12]: https://github.com/sourcentis/mercator/compare/2025.10.03...2025.10.12
[2025.10.03]: https://github.com/sourcentis/mercator/compare/2025.03.21...2025.10.03
[2025.03.21]: https://github.com/sourcentis/mercator/compare/2025.01.11...2025.03.21
[2025.01.11]: https://github.com/sourcentis/mercator/compare/2024.12.1...2025.01.11
[2024.12.1]: https://github.com/sourcentis/mercator/compare/2024.11.R1...2024.12.1
