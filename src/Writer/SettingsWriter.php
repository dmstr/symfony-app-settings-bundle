<?php

// file generated with AI assistance: Claude Code - 2026-12-14 21:28:40 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Writer;

use Dmstr\AppSettings\Entity\ApplicationSetting;
use Dmstr\AppSettings\Exception\InvalidSettingsException;
use Dmstr\AppSettings\Exception\UnknownSectionException;
use Dmstr\AppSettings\Registry\SectionRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Writes settings values from code, for example from a console command or a
 * seed: the counterpart of the `PATCH` operation of the API, with the same
 * merge semantics and the same validation (section schema, then the section
 * validators). It checks no permission; the caller decides who may write.
 */
final class SettingsWriter
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * Applies $patch to the stored values of $section with JSON Merge Patch
     * semantics (objects merge recursively, lists and scalars replace,
     * `null` removes the stored value), validates the result and stores it.
     * The row is created on the first write. Flushes the entity manager.
     *
     * @param array<string, mixed> $patch
     *
     * @throws UnknownSectionException
     * @throws InvalidSettingsException when the result is invalid; nothing is stored then
     */
    public function patch(string $section, array $patch): ApplicationSetting
    {
        $definition = $this->registry->get($section);

        $setting = $this->entityManager->getRepository(ApplicationSetting::class)
            ->findOneBy(['sectionKey' => $section])
            ?? new ApplicationSetting($definition->key, $definition->id);
        $setting->attachDefaults($definition->defaults);

        $previous = $setting->getStoredValues();
        $setting->setValues($patch);

        $violations = $this->validator->validate($setting);
        if (\count($violations) > 0) {
            // A managed row must not carry the rejected values into a later
            // flush of the same entity manager.
            $setting->setStoredValues($previous);

            throw new InvalidSettingsException($section, $violations);
        }

        $this->entityManager->persist($setting);
        $this->entityManager->flush();

        return $setting;
    }
}
