<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Console commands

[Documentation index](README.md) · [Package README](../README.md)

Every API operation has a console counterpart, generic for every section:

| Command | Counterpart of | Purpose |
|---|---|---|
| `app-settings` | `GET` collection | lists every registered section: key, id, title and whether values are stored |
| `app-settings <section>` | `GET` item | prints one section as JSON |
| `app-settings:set <section> <path> <value>` | `PATCH` | sets one value |

The commands check no permission: whoever may run the console may read and change settings. A change from the console carries no user name in an [audit log](audit-log.md).

## app-settings

```bash
bin/console app-settings
bin/console app-settings mail
```

With a section key the command prints `sectionKey`, `id`, `values` (the effective values) and `storedValues` (only what is stored, `{}` while nothing is). An unknown section prints an error with the known keys and exits with `1`.

## app-settings:set

```bash
bin/console app-settings:set mail daily_limit 1000
bin/console app-settings:set mail sender '"noreply@example.com"'
bin/console app-settings:set mail retry.attempts 5
bin/console app-settings:set mail daily_limit null
```

- `<path>` is a dotted property path within the section (`daily_limit`, `retry.attempts`); `<value>` is JSON, so a string is quoted twice on a shell.
- The command builds a JSON Merge Patch from path and value and writes it through `SettingsWriter`: a list or a scalar replaces the stored value, an object merges into it, `null` removes the stored value so the default applies again. An empty list `[]` is stored as a value of its own.
- The result passes the same validation as an API request, the section schema and then the section validators.

| Exit code | When |
|---|---|
| `0` | the value was stored or removed |
| `1` | the result is invalid (each violation is printed with its path) or the section is unknown; nothing was stored |
| `2` | the value is not JSON, or the path has an empty segment |

See also: [reading-and-writing.md](reading-and-writing.md), [resources.md](resources.md)
