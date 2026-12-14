<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Tests\Fixtures;

use Dmstr\AppSettings\Contract\SectionValidatorInterface;
use Dmstr\AppSettings\Contract\SectionViolation;

/**
 * Test validator of the retention section with two rules a JSON schema
 * would not carry in a real application (think "the record exists"): the
 * owner {@see self::UNKNOWN_OWNER} is rejected, and so is the tag
 * {@see self::UNKNOWN_TAG}. It records the values it was called with.
 */
final class RetentionRulesValidator implements SectionValidatorInterface
{
    public const string UNKNOWN_OWNER = 'nobody';
    public const string UNKNOWN_TAG = 'missing';

    /** @var list<array<string, mixed>> */
    public array $seen = [];

    public function getSectionKey(): string
    {
        return RetentionSection::KEY;
    }

    public function validate(array $values): iterable
    {
        $this->seen[] = $values;

        if (self::UNKNOWN_OWNER === ($values['owner'] ?? null)) {
            yield new SectionViolation('/owner', 'The owner "nobody" does not exist.');
        }

        foreach ($values['tags'] ?? [] as $index => $tag) {
            if (self::UNKNOWN_TAG === $tag) {
                yield new SectionViolation('/tags/'.$index, 'The tag "missing" does not exist.');
            }
        }
    }
}
