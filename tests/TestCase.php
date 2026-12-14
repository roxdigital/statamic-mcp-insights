<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Tests;

use Cboxdk\StatamicMcp\ServiceProvider as McpServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Laravel\Mcp\Server\McpServiceProvider as LaravelMcpServiceProvider;
use RoxDigital\McpInsights\ServiceProvider;
use RoxDigital\McpInsights\Sinks\Sink;
use RoxDigital\McpInsights\Tests\Support\ArraySink;
use Statamic\Addons\Manifest;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = ServiceProvider::class;

    private string $scratch = '';

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        // Roles, groups and approval records are not covered by the Stache trait.
        $this->scratch = sys_get_temp_dir() . '/mcp-insights-test-' . bin2hex(random_bytes(8));
        mkdir($this->scratch, 0700, true);
        $app['config']->set('statamic.users.repositories.file.paths.roles', $this->scratch . '/roles.yaml');
        $app['config']->set('statamic.users.repositories.file.paths.groups', $this->scratch . '/groups.yaml');
        $app['config']->set('statamic.mcp.storage.operations_path', $this->scratch . '/operations');
        $app['config']->set('statamic.editions.pro', true);
        $app['config']->set('mcp_insights.sink', ArraySink::class);

        // AddonTestCase's manifest lists only this package. The MCP addon must be
        // a known Statamic addon too, or its provider never runs bootAddon().
        $manifest = $app->make(Manifest::class);
        $manifest->manifest = [
            ...$manifest->manifest,
            'cboxdk/statamic-mcp' => [
                'id' => 'cboxdk/statamic-mcp',
                'slug' => null,
                'version' => 'dev-main',
                'namespace' => 'Cboxdk\\StatamicMcp',
                'autoload' => 'src',
                'provider' => McpServiceProvider::class,
            ],
        ];
    }

    protected function getPackageProviders($app)
    {
        return [
            ...parent::getPackageProviders($app),
            LaravelMcpServiceProvider::class,
            McpServiceProvider::class,
        ];
    }

    protected function sink(): ArraySink
    {
        $sink = app(Sink::class);
        assert($sink instanceof ArraySink);

        return $sink;
    }

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            (new Filesystem)->deleteDirectory($this->scratch);
        }
    }
}
