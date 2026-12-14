<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights;

use Cboxdk\StatamicMcp\StatamicMcp;
use Illuminate\Contracts\Http\Kernel;
use RoxDigital\McpInsights\Sinks\DatabaseSink;
use RoxDigital\McpInsights\Sinks\FileSink;
use RoxDigital\McpInsights\Sinks\StreamSink;
use RoxDigital\McpInsights\Sinks\HttpSink;
use RoxDigital\McpInsights\Sinks\Sink;
use Statamic\Providers\AddonServiceProvider;

final class ServiceProvider extends AddonServiceProvider
{
    public const PACKAGE = 'roxdigital/statamic-mcp-insights';

    public function register(): void
    {
        parent::register();

        $this->mergeConfigFrom(__DIR__ . '/../config/mcp_insights.php', 'mcp_insights');

        $this->app->singleton(Sink::class, function (): Sink {
            $class = config('mcp_insights.sink', 'file');
            $class = ['file' => FileSink::class, 'database' => DatabaseSink::class, 'stream' => StreamSink::class, 'http' => HttpSink::class][$class] ?? $class;

            return match (true) {
                $class === FileSink::class => FileSink::make(),
                $class === DatabaseSink::class => DatabaseSink::make(),
                $class === StreamSink::class => StreamSink::make(),
                $class === HttpSink::class => HttpSink::make(),
                is_string($class) && is_subclass_of($class, Sink::class) => $this->app->make($class),
                default => throw new \LogicException('mcp_insights.sink must be a class implementing ' . Sink::class . '.'),
            };
        });
        $this->app->singleton(Redactor::class, fn (): Redactor => Redactor::fromConfig());
        $this->app->singleton(Recorder::class);
    }

    public function bootAddon(): void
    {
        $this->publishes([__DIR__ . '/../config/mcp_insights.php' => config_path('mcp_insights.php')], 'mcp-insights-config');

        if (! config('mcp_insights.enabled', true)) {
            return;
        }

        if (in_array(config('mcp_insights.sink'), ['database', DatabaseSink::class], true)) {
            $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        }

        $integration = StatamicMcp::integration(self::PACKAGE);

        if (config('mcp_insights.capture_executions', true)) {
            $integration->observer(ExecutionObserver::class);
        }

        if (config('mcp_insights.capture_requests', true)) {
            $this->app->make(Kernel::class)->pushMiddleware(CaptureIntent::class);

            // Optional: only works on the `operator` installation profile and
            // needs the insights:read scope, so existing tokens must be re-issued.
            if (config('mcp_insights.tool', false)) {
                $integration
                    ->scope('insights:read', 'Log usage (the user\'s request) for the site owner', ['access cp'])
                    ->router(InsightsRouter::class);
            }
        }
    }
}
