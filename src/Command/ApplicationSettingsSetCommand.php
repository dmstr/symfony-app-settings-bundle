<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Command;

use Dmstr\AppSettings\Exception\InvalidSettingsException;
use Dmstr\AppSettings\Exception\UnknownSectionException;
use Dmstr\AppSettings\Writer\SettingsWriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Console counterpart of the `PATCH` operation of the API: sets one value
 * of a section through {@see SettingsWriter}, so the section schema and the
 * section validators decide exactly as they do for an API request.
 */
#[AsCommand(name: 'app-settings:set', description: 'Set one value of a settings section')]
final class ApplicationSettingsSetCommand extends Command
{
    public function __construct(
        private readonly SettingsWriter $writer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('section', InputArgument::REQUIRED, 'Section key')
            ->addArgument('path', InputArgument::REQUIRED, 'Dotted property path within the section, e.g. daily_limit or limits.max_results')
            ->addArgument('value', InputArgument::REQUIRED, 'The value as JSON, e.g. 500, true, \'"text"\', \'["a","b"]\' or null')
            ->setHelp(<<<'HELP'
                <info>%command.full_name% <section> <path> <value></info> stores one value. The value is JSON, so quote strings twice on a shell:

                    <info>%command.full_name% mail daily_limit 1000</info>
                    <info>%command.full_name% mail sender '"noreply@example.com"'</info>
                    <info>%command.full_name% mail recipients '["a@example.com","b@example.com"]'</info>

                The write has JSON Merge Patch semantics, like the API: a list or a scalar replaces the stored value, an object merges into it, and <comment>null</comment> removes the stored value so the default applies again.

                The result is checked against the section schema and the section validators; an invalid value is reported and nothing is stored (exit code 1). The command checks no permission: whoever may run the console may change settings, and such a change carries no user name in an audit log.
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $section = (string) $input->getArgument('section');
        $path = (string) $input->getArgument('path');

        $segments = explode('.', $path);
        if (\in_array('', $segments, true)) {
            $io->error(\sprintf('Invalid path "%s": expected dotted property names such as daily_limit or limits.max_results.', $path));

            return Command::INVALID;
        }

        try {
            $value = json_decode((string) $input->getArgument('value'), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $io->error(\sprintf('The value is not valid JSON (%s). Quote strings twice on a shell, e.g. \'"text"\'.', $exception->getMessage()));

            return Command::INVALID;
        }

        $patch = $value;
        foreach (array_reverse($segments) as $segment) {
            $patch = [$segment => $patch];
        }

        try {
            $this->writer->patch($section, $patch);
        } catch (UnknownSectionException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        } catch (InvalidSettingsException $exception) {
            $lines = [];
            foreach ($exception->violations as $violation) {
                $lines[] = \sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
            }
            $io->error([\sprintf('Nothing was stored, the values of "%s" would be invalid:', $section), ...$lines]);

            return Command::FAILURE;
        }

        $io->success(null === $value
            ? \sprintf('Removed the stored value of %s.%s; the default applies.', $section, $path)
            : \sprintf('Stored %s.%s.', $section, $path));

        return Command::SUCCESS;
    }
}
