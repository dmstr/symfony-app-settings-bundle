<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Admin panel discovery

[Documentation index](README.md) · [Package README](../README.md)

An admin panel can build one form per section from the API documentation alone, without knowing the sections in advance.

## OpenAPI

In the OpenAPI document (`/api/docs.jsonopenapi`), the `values` property of every `ApplicationSetting` schema is an `anyOf` with one branch per registered section. Each branch is the complete section schema as the registry built it (see [sections.md](sections.md#schema-completion)): `additionalProperties: false` unless the contributor allowed more, the property `default` keywords and the `section_key` property with `const` equal to the key. A client picks the branch for a resource by its `sectionKey` (or `values.section_key`) and prefills the form from the `default` keywords. Other resources' schemas contain no section schema.

The OpenAPI document lists only `get` on the collection and `get` and `patch` on the item.

## Hydra

The Hydra entrypoint (`GET /api` with `Accept: application/ld+json`) lists the collection as `applicationSetting`.

## How the schema gets there

[dmstr/openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle) replaces the generated schema of `values` (marked `#[JsonSchema(schemaName: 'values')]`) with the result of the static method `ApplicationSetting::getJsonSchema('values')`. A static method has no access to services, so the bundle decorates `api_platform.json_schema.schema_factory` with `SectionSchemaFactoryDecorator` (decoration priority 20, inside the openapi-json-schema-bundle's `JsonFieldSchemaDecorator` at priority 10). Constructing the decorator hands the `SectionRegistry` to `SectionSchemaHolder`, where `getJsonSchema()` reads it; the decorator itself only delegates.

## Caching

Production caches the OpenAPI and Hydra documentation. A newly contributed section appears in the documentation after `bin/console cache:clear`; the API itself lists it immediately after deployment.

See also: [resources.md](resources.md), [sections.md](sections.md)
