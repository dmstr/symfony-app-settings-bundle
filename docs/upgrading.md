<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Upgrading

[Documentation index](README.md) · [Package README](../README.md)

Steps for the releases that need action. All other changes are listed in the [CHANGELOG](../CHANGELOG.md).

## 0.2.0 to 0.2.1

The bundle requires `dmstr/openapi-json-schema-bundle` `^0.7.0`. An application that requires `^0.5` or `^0.6` of that bundle itself has to raise its constraint to `^0.7.0`; code that calls its `InputSchemaValidator` has to follow the exception classes that changed in 0.7.0. The bundle's own code is unchanged.

## 0.1.x to 0.2.0

Only code that constructs `Dmstr\AppSettings\Validator\MatchesSectionSchemaValidator` itself has to change: the constructor takes the `SectionValidatorRegistry` as its second argument. The service definition of the bundle passes it, so applications that use the bundle's services need no change. `symfony/console` is a requirement now and is installed with the bundle.

See also: [permissions.md](permissions.md), [sections.md](sections.md)
