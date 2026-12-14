<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Sections

[Documentation index](README.md) · [Package README](../README.md)

A section groups the settings of one area of the application. It is a service implementing `Dmstr\AppSettings\Contract\SettingsContributorInterface`; autoconfiguration tags it with `dmstr_app_settings.contributor` (`DmstrAppSettingsBundle::CONTRIBUTOR_TAG`), and `SectionRegistry` collects all tagged services.

```php
use Dmstr\AppSettings\Contract\SettingsContributorInterface;

final class MailSettingsContributor implements SettingsContributorInterface
{
    public function getSectionKey(): string
    {
        return 'mail';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'title' => 'Mail',
            'properties' => [
                'sender' => ['type' => 'string', 'format' => 'email', 'default' => 'noreply@example.com'],
                'daily_limit' => ['type' => 'integer', 'minimum' => 0, 'default' => 500],
                'retry' => [
                    'type' => 'object',
                    'properties' => [
                        'attempts' => ['type' => 'integer', 'minimum' => 0, 'default' => 3],
                    ],
                ],
            ],
        ];
    }
}
```

## Section keys

- snake_case matching `^[a-z][a-z0-9_]*$` (`SectionRegistry::KEY_PATTERN`), at most 100 characters (`SectionRegistry::KEY_MAX_LENGTH`);
- unique across the application.

The registry checks the keys when it is built, that is on the first request or command that uses it. An invalid key throws `InvalidSectionException`, a key contributed twice throws `DuplicateSectionKeyException` naming both contributor classes.

## Schema completion

The registry completes every schema before it is used for validation and documentation:

- `type` is set to `object`;
- `additionalProperties` becomes `false` unless the contributor sets it;
- `title` becomes the section key unless the contributor sets it;
- the property `section_key` (`SectionRegistry::DISCRIMINATOR`) is added with `type: string` and `const` and `default` equal to the key. It discriminates the section schemas in the OpenAPI document, see [admin-panel.md](admin-panel.md). The property name is reserved: a `section_key` property in the contributor's schema is replaced.

## Defaults

The defaults of a section are the property-level `default` keywords of its schema. There is no separate defaults method: the schema is the single source, so the values an admin panel prefills and the defaults the server applies always agree.

- A property with a `default` contributes it as is, including `null` and objects.
- A property of `type: object` without its own `default` is searched recursively; its nested defaults are included only when there are any. In the example above the defaults are `{"sender": "noreply@example.com", "daily_limit": 500, "retry": {"attempts": 3}, "section_key": "mail"}`.
- A property without `default` has no default; reading it returns `null` until a value is stored.

Only stored values are persisted. The effective values are the stored values deep-merged over the defaults (objects merge, lists and scalars replace), so a changed default takes effect wherever the value was not set explicitly.

## Section validators

A JSON schema checks the shape of a value, not whether it makes sense in the application: that a referenced record exists, that two values fit together. For such rules a service implements `Dmstr\AppSettings\Contract\SectionValidatorInterface`; autoconfiguration tags it with `dmstr_app_settings.section_validator` (`DmstrAppSettingsBundle::SECTION_VALIDATOR_TAG`) and `SectionValidatorRegistry` collects it.

```php
use Dmstr\AppSettings\Contract\SectionValidatorInterface;
use Dmstr\AppSettings\Contract\SectionViolation;

final class MailSenderValidator implements SectionValidatorInterface
{
    public function __construct(private readonly MailboxRepository $mailboxes)
    {
    }

    public function getSectionKey(): string
    {
        return 'mail';
    }

    public function validate(array $values): iterable
    {
        if (!$this->mailboxes->exists($values['sender'])) {
            yield new SectionViolation('/sender', sprintf('The mailbox "%s" does not exist.', $values['sender']));
        }
    }
}
```

- A validator runs on every write of its section: the `PATCH` operation, `app-settings:set` and `SettingsWriter` all validate the same class constraint `MatchesSectionSchema` on the entity.
- It runs only after the stored values matched the section schema, so it can rely on their shape. It receives the effective values: the values to be stored, merged over the defaults.
- Each `SectionViolation` names the offending value with a JSON pointer within the section values (`/sender`, `/recipients/0`, or the empty string for the section as a whole) and becomes one violation at `values/<pointer>` with the code `MatchesSectionSchema::SECTION_RULE_ERROR`.
- Several validators may check the same section. The validators are instantiated on the first write that reaches the section validators (one whose values pass the schema check), not when settings are read. A validator naming a section no contributor declares throws `UnknownSectionException` on the first write of any section that passes its schema check, so a misspelled key does not skip the check silently.
- A validator is consulted when a value is written, not when it is read. If a referenced record disappears later, the stored value stays; code that reads it has to cope with a reference that no longer resolves.

See also: [resources.md](resources.md), [reading-and-writing.md](reading-and-writing.md), [admin-panel.md](admin-panel.md)
