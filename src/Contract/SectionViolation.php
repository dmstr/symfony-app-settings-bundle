<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Contract;

/**
 * One finding of a {@see SectionValidatorInterface}.
 */
final readonly class SectionViolation
{
    /**
     * @param string $path    JSON pointer of the offending value within the section values, e.g. `/owner` or `/tags/0`; the empty string for the section as a whole
     * @param string $message what is wrong, readable for the person who made the change
     */
    public function __construct(
        public string $path,
        public string $message,
    ) {
    }
}
