<?php

// file generated with AI assistance: Claude Code - 2026-09-30 16:28:47 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings;

use Dmstr\AppSettings\Contract\SectionValidatorInterface;
use Dmstr\AppSettings\Contract\SettingsContributorInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Runtime application settings: the app and other bundles contribute
 * settings sections (one JSON schema each), the values are stored as JSON
 * per section and read back as typed values with schema defaults.
 */
final class DmstrAppSettingsBundle extends AbstractBundle
{
    public const string CONTRIBUTOR_TAG = 'dmstr_app_settings.contributor';

    public const string SECTION_VALIDATOR_TAG = 'dmstr_app_settings.section_validator';

    protected string $extensionAlias = 'dmstr_app_settings';

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Every service implementing SettingsContributorInterface is tagged
        // automatically and collected by the SectionRegistry.
        $container->registerForAutoconfiguration(SettingsContributorInterface::class)
            ->addTag(self::CONTRIBUTOR_TAG);

        // Likewise for SectionValidatorInterface, collected by the
        // SectionValidatorRegistry.
        $container->registerForAutoconfiguration(SectionValidatorInterface::class)
            ->addTag(self::SECTION_VALIDATOR_TAG);
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        // Empty configuration tree for now: the bundle is config-less.
    }

    /**
     * Registers the bundle's Doctrine mapping and migrations.
     * Prepended config has lower priority than the app's own config.
     *
     * No API Platform mapping path: API Platform finds `src/Entity` of every
     * registered bundle by itself (the bundle path of an AbstractBundle is
     * the package root), and it adds the host application's default
     * resource directories only while `api_platform.mapping.paths` is empty,
     * so a prepended path would drop the host's own resources.
     */
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->prependExtensionConfig('doctrine', [
            'orm' => [
                'mappings' => [
                    'DmstrAppSettings' => [
                        'type' => 'attribute',
                        'is_bundle' => false,
                        'dir' => __DIR__.'/Entity',
                        'prefix' => 'Dmstr\\AppSettings\\Entity',
                        'alias' => 'DmstrAppSettings',
                    ],
                ],
            ],
        ]);

        $builder->prependExtensionConfig('doctrine_migrations', [
            'migrations_paths' => [
                'Dmstr\\AppSettings\\Migrations' => __DIR__.'/../migrations',
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import(__DIR__.'/../config/services.yaml');
    }
}
