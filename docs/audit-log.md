<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Audit log

[Documentation index](README.md) · [Package README](../README.md)

The entity `ApplicationSetting` is `#[Gedmo\Loggable]`, and its stored values (property `storedValues`) are `#[Gedmo\Versioned]`. The bundle registers no listener: without a Gedmo loggable listener the attributes have no effect.

When the application registers one, every write adds a log entry with

- the action: `create` on the first write of a section, `update` afterwards;
- the new stored values;
- the acting user, if the listener has one.

A rejected write (`422`, or `InvalidSettingsException` from `SettingsWriter`) adds no entry. A write from the console or from `SettingsWriter` outside a request is logged the same way, without a user.

## Setting it up

[dmstr/doctrine-audit-log-bundle](https://github.com/dmstr/doctrine-audit-log-bundle) provides such a listener (`gedmo.listener.loggable`) and a log entry entity. The acting user comes from the application: it gives the listener a `Gedmo\Tool\ActorProviderInterface` implementation, typically one that returns the identifier of the user in the security token, for example with a compiler pass that adds a `setActorProvider` call to `gedmo.listener.loggable`. The test kernel of this bundle does exactly that (`tests/Kernel/TestKernel.php`, `tests/Kernel/TestActorProvider.php`).

See also: [resources.md](resources.md), [console-commands.md](console-commands.md)
