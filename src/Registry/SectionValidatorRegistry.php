<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Registry;

use Dmstr\AppSettings\Contract\SectionValidatorInterface;
use Dmstr\AppSettings\Exception\UnknownSectionException;

/**
 * Collects the section validators of the application and other bundles,
 * grouped by section key. The validators are instantiated on the first
 * lookup, not when the registry is built, so reading settings never loads
 * them.
 */
final class SectionValidatorRegistry
{
    /** @var array<string, list<SectionValidatorInterface>>|null */
    private ?array $validators = null;

    /**
     * @param iterable<SectionValidatorInterface> $sectionValidators
     */
    public function __construct(
        private readonly SectionRegistry $sections,
        private readonly iterable $sectionValidators,
    ) {
    }

    /**
     * @return list<SectionValidatorInterface>
     *
     * @throws UnknownSectionException when any validator names a section no contributor declares
     */
    public function for(string $sectionKey): array
    {
        return $this->load()[$sectionKey] ?? [];
    }

    /**
     * @return array<string, list<SectionValidatorInterface>>
     */
    private function load(): array
    {
        if (null !== $this->validators) {
            return $this->validators;
        }

        $validators = [];
        foreach ($this->sectionValidators as $validator) {
            $key = $validator->getSectionKey();
            if (!$this->sections->has($key)) {
                throw new UnknownSectionException(\sprintf('The section validator %s names the settings section "%s", which no contributor declares.', $validator::class, $key));
            }
            $validators[$key][] = $validator;
        }

        return $this->validators = $validators;
    }
}
