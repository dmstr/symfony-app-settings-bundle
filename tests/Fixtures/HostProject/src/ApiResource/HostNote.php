<?php

// file generated with AI assistance: Claude Code - 2026-12-15 10:31:47 UTC

declare(strict_types=1);

// The namespace follows the PSR-4 path below `tests/` (autoload-dev), so the
// class stays autoloadable although it sits in a project-style `src/` tree.
namespace Dmstr\AppSettings\Tests\Fixtures\HostProject\src\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

/**
 * A resource of the test host application, found only through API
 * Platform's default project directory `<project>/src/ApiResource`
 * ({@see \Dmstr\AppSettings\Tests\Kernel\TestKernel::getProjectDir()}): no
 * mapping path names it. API Platform adds the default directories only
 * while `api_platform.mapping.paths` is empty, so the resource disappears as
 * soon as a bundle fills that list. Never requested, so it needs no provider.
 */
#[ApiResource(operations: [
    new Get(uriTemplate: '/host_notes/{id}', name: HostNote::ROUTE_NAME),
])]
final class HostNote
{
    public const string ROUTE_NAME = 'host_note_get';

    public function __construct(public string $id = '')
    {
    }
}
