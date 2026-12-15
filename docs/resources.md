<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Resources

[Documentation index](README.md) · [Package README](../README.md)

The bundle has one API resource, `ApplicationSetting` (entity `Dmstr\AppSettings\Entity\ApplicationSetting`, table `dmstr_app_setting`). It lives under the route prefix `/admin` and appears under the OpenAPI tag `System`; with API Platform's usual `/api` prefix the routes are `/api/admin/...`.

| | |
|---|---|
| Routes | `GET /admin/application_settings`, `GET /admin/application_settings/{id}`, `PATCH /admin/application_settings/{id}` |
| Permission | `appsettings:setting:manage` on all three, see [permissions.md](permissions.md) |
| Pagination | none: the collection always holds every registered section, sorted by key |
| Not offered | `POST`, `PUT`, `DELETE` (405): the set of sections is defined by the contributors, not by API clients |

## Identifiers

The id of a section is the UUID v5 of the section key in the namespace `SectionRegistry::NAMESPACE` (`b7f3c2a1-5e4d-4c6b-9a8f-1e2d3c4b5a69`). A section therefore has the same id on every installation and before and after its first write. `bin/console app-settings` lists the ids; in PHP:

```php
use Dmstr\AppSettings\Registry\SectionRegistry;
use Symfony\Component\Uid\Uuid;

$id = Uuid::v5(Uuid::fromString(SectionRegistry::NAMESPACE), 'mail');
```

An id that is not a UUID or belongs to no registered section answers 404.

## Fields

| Field | Writable | Content |
|---|---|---|
| `id` | no | the deterministic section id |
| `sectionKey` | no | the section key |
| `values` | yes | the effective values: stored values deep-merged over the section defaults |
| `createdAt` | no | time of the first write; for a section that was never written, the time of the request |
| `updatedAt` | no | time of the last write that changed the stored values; for a section that was never written, the time of the request |

The stored values alone are not exposed by the API; `app-settings <section>` and `SettingsReader::getStoredValues()` show them.

Every registered section is listed and readable, even if nothing has been stored for it yet; `values` then holds the defaults. The row is created on the first `PATCH`, an empty one included. Rows of sections that are no longer registered are ignored.

## PATCH

`PATCH` takes `Content-Type: application/merge-patch+json` (JSON Merge Patch, RFC 7396) and applies `values` to the **stored** values:

- objects merge recursively, lists and scalars replace the stored value;
- `null` removes the stored value, so the default applies again;
- PHP cannot tell `{}` from `[]` once decoded, so an empty array in the patch leaves a stored object unchanged and otherwise stores `[]`.

```http
PATCH /api/admin/application_settings/{id}
Content-Type: application/merge-patch+json

{"values": {"daily_limit": 1000, "sender": null}}
```

## Validation errors

After the patch, the stored values are validated against the section schema (opis/json-schema), and values that match are then checked by the [section validators](sections.md#section-validators). An empty set of stored values is valid. A rejected write answers `422` and stores nothing; each error is one violation:

| Source | `propertyPath` | Code |
|---|---|---|
| schema error | `values` followed by the JSON pointer of the value, e.g. `values/daily_limit` | `MatchesSectionSchema::SCHEMA_MISMATCH_ERROR` |
| undeclared property | `values/<name>`, the property itself rather than the containing object | `MatchesSectionSchema::SCHEMA_MISMATCH_ERROR` |
| section validator | `values` followed by the pointer the validator names | `MatchesSectionSchema::SECTION_RULE_ERROR` |

At most 50 schema errors are collected per write. The message has the form `The value at "<pointer>" is invalid: <error>`.

See also: [sections.md](sections.md), [admin-panel.md](admin-panel.md), [permissions.md](permissions.md)
