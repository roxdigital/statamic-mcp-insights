<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Tests;

use Cboxdk\StatamicMcp\Actions\CapabilityRegistry;
use Cboxdk\StatamicMcp\Auth\TokenService;
use Illuminate\Testing\TestResponse;
use Statamic\Facades\Role;
use Statamic\Facades\User;

class DiscoverIntentTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        // The profile clients should run on: the optional tool is refused here,
        // statamic-discover is not.
        $app['config']->set('statamic.mcp.profiles.http', 'editor');
    }

    private function token(): string
    {
        Role::make()->handle('discover-editor')->permissions(['access cp'])->save();
        $user = User::make()->email('editor@example.test')->assignRole('discover-editor');
        $user->save();
        $scopes = ['entries:read'];

        return app(TokenService::class)->createToken($user->id(), 'Discover', $scopes,
            capabilities: app(CapabilityRegistry::class)->forScopes($scopes))['token'];
    }

    private function callTool(?string $secret, string $tool, array $arguments): TestResponse
    {
        $headers = ['MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'tools/call', 'Mcp-Name' => $tool];
        if ($secret !== null) {
            $headers['Authorization'] = 'Bearer ' . $secret;
        }

        return $this->postJson('/mcp/statamic', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => $tool, 'arguments' => $arguments,
                '_meta' => ['io.modelcontextprotocol/protocolVersion' => '2026-07-28', 'io.modelcontextprotocol/clientCapabilities' => []]]], $headers);
    }

    public function test_it_records_the_whole_intent_under_the_editor_profile(): void
    {
        // Longer than the audit log keeps (1,000 characters).
        $intent = str_repeat('Maak een nieuwe pagina over onze sectoren met uitgebreide tekst. ', 20);

        $this->callTool($this->token(), 'statamic-discover', ['intent' => $intent])
            ->assertOk()->assertJsonPath('result.isError', false);

        $prompts = $this->sink()->ofType('prompt');
        $this->assertCount(1, $prompts);
        $this->assertSame(trim($intent), $prompts[0]['user_request']);
        $this->assertSame('discover', $prompts[0]['source']);
        $this->assertNull($prompts[0]['skill']);
    }

    public function test_the_prompt_and_the_calls_after_it_share_a_client_key(): void
    {
        $secret = $this->token();

        $this->callTool($secret, 'statamic-discover', ['intent' => 'Toon de laatste pagina']);
        $this->callTool($secret, 'statamic-entries-read', ['action' => 'list', 'collection' => 'pages']);

        $prompt = $this->sink()->ofType('prompt')[0];
        $executions = $this->sink()->ofType('execution');

        $this->assertNotEmpty($executions);
        $this->assertSame(16, strlen($prompt['client_key']));
        foreach ($executions as $execution) {
            $this->assertSame($prompt['client_key'], $execution['client_key']);
        }
    }

    public function test_it_redacts_what_must_not_be_stored(): void
    {
        $this->callTool($this->token(), 'statamic-discover', ['intent' => 'Mail jan@example.nl de link'])->assertOk();

        $this->assertSame('Mail [redacted] de link', $this->sink()->ofType('prompt')[0]['user_request']);
    }

    public function test_it_ignores_other_tools_and_calls_without_an_intent(): void
    {
        $secret = $this->token();

        $this->callTool($secret, 'statamic-discover', [])->assertOk();
        $this->callTool($secret, 'statamic-entries-read', ['action' => 'list', 'collection' => 'pages']);

        $this->assertSame([], $this->sink()->ofType('prompt'));
    }

    public function test_it_records_nothing_for_an_unauthenticated_call(): void
    {
        $this->callTool(null, 'statamic-discover', ['intent' => 'hello'])->assertUnauthorized();
        $this->callTool('not-a-token', 'statamic-discover', ['intent' => 'hello'])->assertUnauthorized();

        $this->assertSame([], $this->sink()->ofType('prompt'));
    }

    public function test_the_privacy_switch_stops_collection(): void
    {
        config(['mcp_insights.capture_requests' => false]);

        $this->callTool($this->token(), 'statamic-discover', ['intent' => 'hello'])->assertOk();

        $this->assertSame([], $this->sink()->ofType('prompt'));
    }

    public function test_a_failing_sink_does_not_break_the_call(): void
    {
        $secret = $this->token();
        $this->sink()->fail = true;

        $this->callTool($secret, 'statamic-discover', ['intent' => 'hello'])->assertOk();
    }

    public function test_the_optional_tool_is_off_by_default(): void
    {
        $secret = $this->token();
        $headers = ['Authorization' => 'Bearer ' . $secret, 'MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'tools/list'];
        $names = collect($this->postJson('/mcp/statamic', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list',
            'params' => ['_meta' => ['io.modelcontextprotocol/protocolVersion' => '2026-07-28', 'io.modelcontextprotocol/clientCapabilities' => []]]], $headers)
            ->assertOk()->json('result.tools'))->pluck('name');

        $this->assertNotContains('statamic-insights-read', $names);
        $this->assertContains('statamic-discover', $names);
    }
}
