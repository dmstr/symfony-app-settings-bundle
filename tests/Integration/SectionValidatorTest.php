<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Tests\Integration;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use Dmstr\AppSettings\Exception\InvalidSettingsException;
use Dmstr\AppSettings\Tests\Fixtures\RetentionRulesValidator;
use Dmstr\AppSettings\Validator\MatchesSectionSchema;
use Dmstr\AppSettings\Writer\SettingsWriter;
use PHPUnit\Framework\Attributes\Group;

/**
 * Section validators ({@see RetentionRulesValidator} in the test kernel)
 * decide on every write, through the API and through SettingsWriter alike.
 * Needs the PostgreSQL database from `DATABASE_URL`.
 */
#[Group('database')]
final class SectionValidatorTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    protected function setUp(): void
    {
        ApplicationSettingResourceTest::cleanUp();
    }

    protected function tearDown(): void
    {
        ApplicationSettingResourceTest::cleanUp();
        parent::tearDown();
    }

    public function testTheApiRejectsWhatASectionValidatorRejects(): void
    {
        $response = ApplicationSettingResourceTest::patch(static::createClient(), 'retention', ['owner' => RetentionRulesValidator::UNKNOWN_OWNER]);

        self::assertResponseStatusCodeSame(422);
        $violations = $response->toArray(false)['violations'];
        self::assertSame(['values/owner'], array_column($violations, 'propertyPath'));
        self::assertStringContainsString('does not exist', $violations[0]['message']);
        self::assertSame(MatchesSectionSchema::SECTION_RULE_ERROR, $violations[0]['code']);
        self::assertSame(0, ApplicationSettingResourceTest::rowCount());
    }

    public function testTheApiReportsAListItemAtItsOwnPath(): void
    {
        $response = ApplicationSettingResourceTest::patch(static::createClient(), 'retention', ['tags' => ['a', RetentionRulesValidator::UNKNOWN_TAG]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['values/tags/1'], ApplicationSettingResourceTest::violationPaths($response));
    }

    public function testTheApiAcceptsWhatTheSectionValidatorAccepts(): void
    {
        ApplicationSettingResourceTest::patch(static::createClient(), 'retention', ['owner' => 'alice', 'tags' => ['a']]);

        self::assertResponseStatusCodeSame(200);
        // JSONB does not keep the key order
        self::assertEquals(['owner' => 'alice', 'tags' => ['a']], ApplicationSettingResourceTest::storedValues('retention'));
    }

    public function testARejectedChangeKeepsTheStoredValues(): void
    {
        $client = static::createClient();
        ApplicationSettingResourceTest::patch($client, 'retention', ['owner' => 'alice']);
        self::assertResponseStatusCodeSame(200);

        ApplicationSettingResourceTest::patch($client, 'retention', ['owner' => RetentionRulesValidator::UNKNOWN_OWNER]);
        self::assertResponseStatusCodeSame(422);

        self::assertSame(['owner' => 'alice'], ApplicationSettingResourceTest::storedValues('retention'));
    }

    public function testASectionWithoutValidatorsIsNotAffected(): void
    {
        ApplicationSettingResourceTest::patch(static::createClient(), 'general', ['name' => RetentionRulesValidator::UNKNOWN_OWNER]);

        self::assertResponseStatusCodeSame(200);
    }

    public function testTheWriterStoresAValidPatch(): void
    {
        self::bootKernel();
        $setting = self::writer()->patch('retention', ['owner' => 'alice', 'retention_days' => 45]);

        self::assertSame(45, $setting->getValues()['retention_days']);
        self::assertSame(20, $setting->getValues()['batch_size']);
        self::assertEquals(['owner' => 'alice', 'retention_days' => 45], ApplicationSettingResourceTest::storedValues('retention'));
    }

    public function testTheWriterRejectsWhatASectionValidatorRejects(): void
    {
        self::bootKernel();

        try {
            self::writer()->patch('retention', ['owner' => RetentionRulesValidator::UNKNOWN_OWNER]);
            self::fail('Expected an InvalidSettingsException.');
        } catch (InvalidSettingsException $exception) {
            self::assertSame('retention', $exception->sectionKey);
            self::assertCount(1, $exception->violations);
            self::assertSame('values/owner', $exception->violations->get(0)->getPropertyPath());
            self::assertStringContainsString('values/owner: ', $exception->getMessage());
        }

        self::assertSame(0, ApplicationSettingResourceTest::rowCount());
    }

    public function testTheWriterRejectsASchemaMismatch(): void
    {
        self::bootKernel();

        $this->expectException(InvalidSettingsException::class);
        self::writer()->patch('retention', ['retention_days' => 0]);
    }

    public function testARejectedWriterPatchDoesNotLeakIntoALaterFlush(): void
    {
        self::bootKernel();
        $writer = self::writer();
        $writer->patch('retention', ['owner' => 'alice']);

        try {
            $writer->patch('retention', ['owner' => RetentionRulesValidator::UNKNOWN_OWNER]);
            self::fail('Expected an InvalidSettingsException.');
        } catch (InvalidSettingsException) {
        }

        // Same entity manager, the row is still managed
        self::getContainer()->get('doctrine.orm.entity_manager')->flush();

        self::assertSame(['owner' => 'alice'], ApplicationSettingResourceTest::storedValues('retention'));
    }

    private static function writer(): SettingsWriter
    {
        return self::getContainer()->get(SettingsWriter::class);
    }
}
