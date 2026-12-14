<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Contract;

/**
 * Checks the values of one settings section beyond what its JSON schema can
 * express, for example that a referenced record exists. Implementations are
 * tagged automatically (autoconfiguration) and collected by the
 * SectionValidatorRegistry.
 *
 * A validator runs on every write of its section, whatever the way in: the
 * `PATCH` operation of the API, the console command `app-settings:set` and
 * {@see \Dmstr\AppSettings\Writer\SettingsWriter} all validate the same
 * entity constraint. It runs only after the values matched the section
 * schema, so it can rely on their shape.
 *
 * A validator that names a section no contributor declares fails as soon as
 * the validators are collected: a misspelled key must not skip the check
 * silently.
 */
interface SectionValidatorInterface
{
    /**
     * Key of the section this validator checks.
     */
    public function getSectionKey(): string;

    /**
     * @param array<string, mixed> $values effective values of the section: the values to be stored, merged over the section defaults
     *
     * @return iterable<SectionViolation> empty when the values are acceptable
     */
    public function validate(array $values): iterable;
}
