<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Reading and writing from PHP

[Documentation index](README.md) · [Package README](../README.md)

Application code reads settings through `Dmstr\AppSettings\Reader\SettingsReader` and writes them through `Dmstr\AppSettings\Writer\SettingsWriter`. Both are autowirable services and check no permission.

## SettingsReader

```php
use Dmstr\AppSettings\Reader\SettingsReader;

final class MailLimiter
{
    public function __construct(private readonly SettingsReader $settings)
    {
    }

    public function dailyLimit(): int
    {
        // The schema default applies while nothing is stored; the fallback
        // only covers a value that is unset in both.
        return $this->settings->getInt('mail', 'daily_limit') ?? 500;
    }
}
```

Paths are dotted property names within a section, for example `retry.attempts`. Every segment must be declared in the `properties` of the schema.

| Method | Returns |
|---|---|
| `getSection($section)` | all effective values: stored values merged over the defaults |
| `getStoredValues($section)` | only what is stored, without the defaults; tells a value that was never set from one that was set to its default |
| `get($section, $path)` | the effective value, cast to the type the schema declares at the path |
| `getInt()`, `getFloat()`, `getString()`, `getBool()`, `getList()` | the effective value cast to that type, or the optional third argument `$fallback` while the value is `null` |

The bundle caches nothing: each call queries the row of the section.

### Casting rules

`get()` uses the schema's `type`; for a type list such as `["integer", "null"]` the first non-null type counts. `null` stays `null`.

| JSON type | Accepted values | Result |
|---|---|---|
| `integer` | int, a float without fraction, a string holding an integer (trimmed) | int |
| `number` | int, float, a numeric string (trimmed) | float |
| `boolean` | bool, an int or a string PHP's `FILTER_VALIDATE_BOOL` accepts (`1`, `0`, `"true"`, `"off"`, ...) | bool |
| `string` | string, int, float, `Stringable` | string |
| `array` | array | list (`array_values()`) |
| `object` | array | array as is |
| any other or none | anything | the value unchanged |

A value that does not fit throws `\UnexpectedValueException`. Values stored through the bundle already match the schema, so this happens only when a schema changed after the value was stored, or when a typed getter does not match the schema type.

### Exceptions

- `UnknownSectionException` (extends `\InvalidArgumentException`): no contributor declares the section.
- `UnknownSettingException` (extends `\InvalidArgumentException`): the schema declares no property at the path.

## SettingsWriter

`SettingsWriter` is what `app-settings:set` uses, and it is available to the application, for example for a seed:

```php
$writer->patch('mail', ['daily_limit' => 1000, 'retry' => ['attempts' => 5]]);
```

`patch()` applies a JSON Merge Patch to the stored values with the semantics of the `PATCH` operation (see [resources.md](resources.md#patch)), validates the result with the same constraint (schema, then section validators), stores it, creates the row on the first write and flushes the entity manager. It returns the `ApplicationSetting` entity.

- An invalid result throws `InvalidSettingsException` (extends `\InvalidArgumentException`) with the properties `sectionKey` and `violations` (a `ConstraintViolationListInterface`). Nothing is stored, and a managed row gets its previous values back, so a later flush of the same entity manager does not write the rejected values.
- An unknown section throws `UnknownSectionException`.

See also: [sections.md](sections.md), [console-commands.md](console-commands.md), [resources.md](resources.md)
