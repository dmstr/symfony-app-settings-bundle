<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Documentation

[Package README](../README.md)

| File | Content |
|---|---|
| [sections.md](sections.md) | Contributing a section: key rules, schema completion, defaults, section validators |
| [resources.md](resources.md) | The `ApplicationSetting` resource: routes, ids, fields, JSON Merge Patch, validation errors |
| [admin-panel.md](admin-panel.md) | How an admin panel discovers the sections in the OpenAPI and Hydra documentation |
| [reading-and-writing.md](reading-and-writing.md) | `SettingsReader` (typed reads, casting rules) and `SettingsWriter` (validated writes from code) |
| [console-commands.md](console-commands.md) | `app-settings` and `app-settings:set` |
| [permissions.md](permissions.md) | The permission attribute, the container tag, writing a voter |
| [audit-log.md](audit-log.md) | Recording every write with a Gedmo loggable listener |
| [configuration.md](configuration.md) | Prepended configuration, the migration, services, tags and public constants |
| [upgrading.md](upgrading.md) | Upgrade steps for releases that need action |
| [development.md](development.md) | Running the tests |

Where to start: [sections.md](sections.md) for the first section, then [permissions.md](permissions.md), because without a voter every API request is denied.
