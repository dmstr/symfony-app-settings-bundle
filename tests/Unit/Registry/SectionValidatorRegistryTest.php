<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Tests\Unit\Registry;

use Dmstr\AppSettings\Contract\SectionValidatorInterface;
use Dmstr\AppSettings\Exception\UnknownSectionException;
use Dmstr\AppSettings\Registry\SectionRegistry;
use Dmstr\AppSettings\Registry\SectionValidatorRegistry;
use Dmstr\AppSettings\Tests\Fixtures\GeneralSection;
use Dmstr\AppSettings\Tests\Fixtures\RetentionRulesValidator;
use Dmstr\AppSettings\Tests\Fixtures\RetentionSection;
use PHPUnit\Framework\TestCase;

final class SectionValidatorRegistryTest extends TestCase
{
    public function testValidatorsAreGroupedBySection(): void
    {
        $first = new RetentionRulesValidator();
        $second = new RetentionRulesValidator();
        $registry = new SectionValidatorRegistry(self::sections(), [$first, $second]);

        self::assertSame([$first, $second], $registry->for(RetentionSection::KEY));
        self::assertSame([], $registry->for(GeneralSection::KEY));
    }

    public function testNoValidatorsIsValid(): void
    {
        self::assertSame([], (new SectionValidatorRegistry(self::sections(), []))->for(RetentionSection::KEY));
    }

    public function testAValidatorOfAnUndeclaredSectionFailsOnTheFirstLookup(): void
    {
        $registry = new SectionValidatorRegistry(self::sections(), [self::validatorFor('retentoin')]);

        $this->expectException(UnknownSectionException::class);
        $this->expectExceptionMessage('"retentoin"');

        // Whatever section is asked for: a misspelled key must not go unnoticed.
        $registry->for(GeneralSection::KEY);
    }

    public function testTheValidatorsAreNotLoadedBeforeTheFirstLookup(): void
    {
        $loaded = false;
        $validators = (static function () use (&$loaded): \Generator {
            $loaded = true;
            yield new RetentionRulesValidator();
        })();

        $registry = new SectionValidatorRegistry(self::sections(), $validators);
        self::assertFalse($loaded);

        $registry->for(RetentionSection::KEY);
        self::assertTrue($loaded);
        // A generator cannot be iterated twice: the second lookup must reuse the result.
        self::assertCount(1, $registry->for(RetentionSection::KEY));
    }

    private static function sections(): SectionRegistry
    {
        return new SectionRegistry([new RetentionSection(), new GeneralSection()]);
    }

    private static function validatorFor(string $sectionKey): SectionValidatorInterface
    {
        return new class($sectionKey) implements SectionValidatorInterface {
            public function __construct(private readonly string $sectionKey)
            {
            }

            public function getSectionKey(): string
            {
                return $this->sectionKey;
            }

            public function validate(array $values): iterable
            {
                return [];
            }
        };
    }
}
