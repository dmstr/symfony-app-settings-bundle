<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Exception;

use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * A write was rejected: the values do not match the section schema or a
 * section validator objected. Nothing was stored.
 */
final class InvalidSettingsException extends \InvalidArgumentException
{
    public function __construct(
        public readonly string $sectionKey,
        public readonly ConstraintViolationListInterface $violations,
    ) {
        $lines = [];
        foreach ($violations as $violation) {
            $lines[] = \sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
        }

        parent::__construct(\sprintf('Invalid values for the settings section "%s": %s', $sectionKey, implode('; ', $lines)));
    }
}
