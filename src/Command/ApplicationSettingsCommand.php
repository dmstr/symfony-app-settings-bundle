<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Command;

use Dmstr\AppSettings\Reader\SettingsReader;
use Dmstr\AppSettings\Registry\SectionRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Console counterpart of the two read operations of the API: without an
 * argument it lists every registered section, with a section key it prints
 * that section as JSON.
 */
#[AsCommand(name: 'app-settings', description: 'List the settings sections, or show one section as JSON')]
final class ApplicationSettingsCommand extends Command
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly SettingsReader $reader,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('section', InputArgument::OPTIONAL, 'Section key; omit it to list all sections')
            ->setHelp(<<<'HELP'
                <info>%command.full_name%</info> lists every registered section with its key, id, title and whether values are stored for it.

                <info>%command.full_name% <section></info> prints one section as JSON: <comment>values</comment> are the effective values (stored values merged over the section defaults), <comment>storedValues</comment> only what was stored.
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $section = $input->getArgument('section');

        if (null === $section) {
            $rows = [];
            foreach ($this->registry->all() as $definition) {
                $rows[] = [
                    $definition->key,
                    $definition->id->toRfc4122(),
                    $definition->title,
                    [] === $this->reader->getStoredValues($definition->key) ? 'no' : 'yes',
                ];
            }
            $io->table(['Section', 'Id', 'Title', 'Stored values'], $rows);

            return Command::SUCCESS;
        }

        if (!\is_string($section) || !$this->registry->has($section)) {
            $io->error(\sprintf('Unknown settings section "%s". Known sections: %s.', \is_string($section) ? $section : '', implode(', ', array_keys($this->registry->all()))));

            return Command::FAILURE;
        }

        $definition = $this->registry->get($section);
        $stored = $this->reader->getStoredValues($section);
        $output->writeln(json_encode([
            'sectionKey' => $definition->key,
            'id' => $definition->id->toRfc4122(),
            'values' => $this->reader->getSection($section),
            // An empty PHP array would print as a JSON list
            'storedValues' => [] === $stored ? new \stdClass() : $stored,
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR));

        return Command::SUCCESS;
    }
}
