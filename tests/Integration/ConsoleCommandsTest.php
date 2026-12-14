<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Tests\Integration;

use Dmstr\AppSettings\Entity\ApplicationSetting;
use Dmstr\AppSettings\Tests\Fixtures\RetentionRulesValidator;
use Dmstr\AppSettings\Tests\Kernel\TestDatabase;
use Dmstr\DoctrineAuditLog\Entity\LogEntry;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The console counterparts of the API operations: `app-settings` (list and
 * show) and `app-settings:set`, which writes through the same validation
 * as the API. Needs the PostgreSQL database from `DATABASE_URL`.
 */
#[Group('database')]
final class ConsoleCommandsTest extends KernelTestCase
{
    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        TestDatabase::migrate($kernel);
        self::truncate();
    }

    protected function tearDown(): void
    {
        self::truncate();
        parent::tearDown();
    }

    public function testListShowsEverySection(): void
    {
        self::console('app-settings:set', ['section' => 'retention', 'path' => 'retention_days', 'value' => '45']);

        $tester = self::console('app-settings');

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $display = $tester->getDisplay();
        foreach (['general', 'limits', 'retention'] as $section) {
            self::assertStringContainsString(ApplicationSettingResourceTest::sectionId($section)->toRfc4122(), $display);
        }
        self::assertMatchesRegularExpression('/general\\s.*\\sno\\s/', $display);
        self::assertMatchesRegularExpression('/retention\\s.*\\syes\\s/', $display);
    }

    public function testShowPrintsEffectiveAndStoredValuesAsJson(): void
    {
        self::console('app-settings:set', ['section' => 'retention', 'path' => 'retention_days', 'value' => '45']);

        $tester = self::console('app-settings', ['section' => 'retention']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $data = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('retention', $data['sectionKey']);
        self::assertSame(ApplicationSettingResourceTest::sectionId('retention')->toRfc4122(), $data['id']);
        self::assertSame(45, $data['values']['retention_days']);
        self::assertSame(20, $data['values']['batch_size']);
        self::assertSame(['retention_days' => 45], $data['storedValues']);
    }

    public function testShowOfAnUnsavedSectionPrintsAnEmptyObject(): void
    {
        $tester = self::console('app-settings', ['section' => 'general']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('"storedValues": {}', $tester->getDisplay());
    }

    public function testShowOfAnUnknownSectionFails(): void
    {
        $tester = self::console('app-settings', ['section' => 'nope']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('Unknown settings section "nope"', self::flat($tester));
    }

    public function testSetStoresOneValue(): void
    {
        $tester = self::console('app-settings:set', ['section' => 'retention', 'path' => 'owner', 'value' => '"alice"']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame(['owner' => 'alice'], ApplicationSettingResourceTest::storedValues('retention'));
    }

    public function testSetReplacesAList(): void
    {
        self::console('app-settings:set', ['section' => 'retention', 'path' => 'tags', 'value' => '["a","b"]']);
        self::console('app-settings:set', ['section' => 'retention', 'path' => 'tags', 'value' => '["c"]']);

        self::assertSame(['tags' => ['c']], ApplicationSettingResourceTest::storedValues('retention'));
    }

    public function testSetStoresAnEmptyListAsAValueOfItsOwn(): void
    {
        self::console('app-settings:set', ['section' => 'retention', 'path' => 'tags', 'value' => '["a"]']);
        $tester = self::console('app-settings:set', ['section' => 'retention', 'path' => 'tags', 'value' => '[]']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame(['tags' => []], ApplicationSettingResourceTest::storedValues('retention'));
    }

    public function testSetNullRemovesTheStoredValue(): void
    {
        self::console('app-settings:set', ['section' => 'retention', 'path' => 'retention_days', 'value' => '45']);
        $tester = self::console('app-settings:set', ['section' => 'retention', 'path' => 'retention_days', 'value' => 'null']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame([], ApplicationSettingResourceTest::storedValues('retention'));
    }

    public function testSetRejectsASchemaMismatch(): void
    {
        $tester = self::console('app-settings:set', ['section' => 'retention', 'path' => 'retention_days', 'value' => '0']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('values/retention_days', self::flat($tester));
        self::assertSame(0, ApplicationSettingResourceTest::rowCount());
    }

    public function testSetRejectsWhatASectionValidatorRejects(): void
    {
        self::console('app-settings:set', ['section' => 'retention', 'path' => 'owner', 'value' => '"alice"']);

        $tester = self::console('app-settings:set', ['section' => 'retention', 'path' => 'owner', 'value' => '"'.RetentionRulesValidator::UNKNOWN_OWNER.'"']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('values/owner: ', self::flat($tester));
        self::assertStringContainsString('does not exist', self::flat($tester));
        self::assertSame(['owner' => 'alice'], ApplicationSettingResourceTest::storedValues('retention'));
    }

    public function testSetRejectsAnUnknownProperty(): void
    {
        $tester = self::console('app-settings:set', ['section' => 'retention', 'path' => 'foo', 'value' => '1']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame(0, ApplicationSettingResourceTest::rowCount());
    }

    public function testSetOfAnUnknownSectionFails(): void
    {
        $tester = self::console('app-settings:set', ['section' => 'nope', 'path' => 'x', 'value' => '1']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('Unknown settings section "nope"', self::flat($tester));
    }

    public function testSetRefusesAValueThatIsNotJson(): void
    {
        $tester = self::console('app-settings:set', ['section' => 'retention', 'path' => 'owner', 'value' => 'alice']);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
        self::assertStringContainsString('not valid JSON', self::flat($tester));
        self::assertSame(0, ApplicationSettingResourceTest::rowCount());
    }

    public function testSetRefusesAnEmptyPathSegment(): void
    {
        $tester = self::console('app-settings:set', ['section' => 'retention', 'path' => 'owner..x', 'value' => '1']);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
    }

    public function testAWriteFromTheConsoleIsLoggedWithoutAUser(): void
    {
        self::console('app-settings:set', ['section' => 'retention', 'path' => 'retention_days', 'value' => '45']);

        $entityManager = self::getContainer()->get('doctrine.orm.entity_manager');
        $entityManager->clear();
        $entries = $entityManager->getRepository(LogEntry::class)->findBy(['objectClass' => ApplicationSetting::class]);

        self::assertCount(1, $entries);
        self::assertSame('create', $entries[0]->getAction());
        self::assertNull($entries[0]->getUsername());
        self::assertSame(['storedValues' => ['retention_days' => 45]], $entries[0]->getData());
    }

    /**
     * @param array<string, string> $arguments
     */
    private static function console(string $command, array $arguments = []): CommandTester
    {
        $tester = new CommandTester((new Application(self::$kernel))->find($command));
        $tester->execute($arguments);

        return $tester;
    }

    /** The output with the line wrapping of SymfonyStyle blocks removed. */
    private static function flat(CommandTester $tester): string
    {
        return (string) preg_replace('/\\s+/', ' ', $tester->getDisplay());
    }

    private static function truncate(): void
    {
        /** @var Connection $connection */
        $connection = self::getContainer()->get('doctrine.dbal.default_connection');
        $connection->executeStatement('TRUNCATE dmstr_app_setting');
        $connection->executeStatement('DELETE FROM dmstr_log_entries WHERE object_class = :class', ['class' => ApplicationSetting::class]);
    }
}
