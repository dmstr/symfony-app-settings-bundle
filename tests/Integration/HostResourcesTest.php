<?php

// file generated with AI assistance: Claude Code - 2026-12-15 10:31:47 UTC

declare(strict_types=1);

namespace Dmstr\AppSettings\Tests\Integration;

use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use Dmstr\AppSettings\Entity\ApplicationSetting;
use Dmstr\AppSettings\Tests\Fixtures\HostProject\src\ApiResource\HostNote;
use Dmstr\AppSettings\Tests\Kernel\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;

/**
 * Registering the bundle leaves the host application's own API resources
 * alone: a resource found only through API Platform's default project
 * directories ({@see HostNote}) stays a resource with its route, next to the
 * bundle's own `ApplicationSetting`. The bundle must not fill
 * `api_platform.mapping.paths`, because API Platform drops its default
 * directories as soon as that list is not empty. Boots the kernel but
 * touches no database.
 */
final class HostResourcesTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testHostDefaultDirectoryIsScanned(): void
    {
        $kernel = self::bootKernel();

        $directories = static::getContainer()->getParameter('api_platform.resource_class_directories');
        self::assertIsArray($directories);
        self::assertContains($kernel->getProjectDir().'/src/ApiResource', $directories);
    }

    public function testHostAndBundleResourcesAreBothRegistered(): void
    {
        self::bootKernel();

        /** @var ResourceNameCollectionFactoryInterface $factory */
        $factory = static::getContainer()->get('api_platform.metadata.resource.name_collection_factory');
        $classes = iterator_to_array($factory->create());

        self::assertContains(HostNote::class, $classes);
        self::assertContains(ApplicationSetting::class, $classes);
    }

    public function testHostAndBundleRoutesAreBothRegistered(): void
    {
        self::bootKernel();

        /** @var RouterInterface $router */
        $router = static::getContainer()->get('router');

        $host = $router->match(TestKernel::API_PREFIX.'/host_notes/1');
        self::assertSame(HostNote::ROUTE_NAME, $host['_route']);
        self::assertSame(HostNote::class, $host['_api_resource_class'] ?? null);

        foreach (['/admin/application_settings', '/admin/application_settings/1'] as $path) {
            $match = $router->match(TestKernel::API_PREFIX.$path);
            self::assertSame(ApplicationSetting::class, $match['_api_resource_class'] ?? null, $path);
        }
    }
}
