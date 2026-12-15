<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Permissions

[Documentation index](README.md) · [Package README](../README.md)

Every API operation checks a permission attribute with `is_granted()` and no subject, not a role. Which roles hold the permission is decided by the application, so the bundle ships no default and no voter.

| Permission | Constant on `Dmstr\AppSettings\Security\AppSettingsPermissions` | Operations |
|---|---|---|
| `appsettings:setting:manage` | `SETTING_MANAGE` | `GET /admin/application_settings`, `GET /admin/application_settings/{id}`, `PATCH /admin/application_settings/{id}` |

The console commands and `SettingsWriter` check no permission; the caller decides who may write.

The bundle requires Symfony SecurityBundle. The firewall that authenticates requests to `/api/admin` is the application's.

## The voter contract

The bundle declares its permission string via the container tag `za7_core.permission` (attribute `permission`) on the carrier service `AppSettingsPermissions`. A platform bundle can collect this tag and map the permissions to roles in its configuration; the test kernel of this bundle does so with a compiler pass that collects the tags into the parameter `za7_core.permissions.registered`. The tag is a plain string, so the bundle depends on no such package: without a collector the tag has no effect. The tag name `za7_core.permission` and its attribute `permission` are stable. The map from permissions to roles belongs to the collector, not to this bundle; for example, a voter configured under `za7_core.permissions` takes:

```yaml
za7_core:
    permissions:
        appsettings:setting:manage: [ROLE_ADMIN]
```

Without any voter that supports the attribute, all access is denied: 403 for authenticated requests, administrators included, and 401 or a login redirect for anonymous ones. This is deliberate: a missing voter fails closed. It follows from Symfony's default access decision strategy (`affirmative` with `allow_if_all_abstain: false`); an application that sets `allow_if_all_abstain: true` grants the permission to everyone who passes the firewall.

## A minimal voter

Without such a platform bundle, the smallest voter grants the permission to one role:

```php
<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, mixed> */
final class AppSettingsVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'appsettings:');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return \in_array('ROLE_ADMIN', $token->getRoleNames(), true);
    }
}
```

With autoconfiguration the voter is registered automatically. `getRoleNames()` does not resolve the role hierarchy; inject `RoleHierarchyInterface` if a parent role should grant the permission too.

See also: [resources.md](resources.md), [console-commands.md](console-commands.md)
