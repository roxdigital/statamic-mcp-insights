<?php

declare(strict_types=1);

namespace RoxDigital\McpInsights\Tests;

use Cboxdk\StatamicMcp\Actions\CapabilityRegistry;
use Cboxdk\StatamicMcp\Auth\TokenService;
use Illuminate\Testing\TestResponse;
use Statamic\Facades\Role;
use Statamic\Facades\User;

class InsightsToolTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        // The tool is opt-in; it also needs the operator profile (the suite default).
        $app['config']->set('mcp_insights.tool', true);
    }

    private function token(array $scopes): string
    {
        Role::make()->handle('insights-editor')->permissions(['access cp'])->save();
        $user = User::make()->email('editor@example.test')->assignRole('insights-editor');
        $user->save();

        return app(TokenService::class)->createToken($user->id(), 'Insights', $scopes,
            capabilities: app(CapabilityRegistry::class)->forScopes($scopes))['token'];
    }

    private function rpc(string $secret, string $method, array $params = []): TestResponse
    {
        $headers = ['Authorization' => 'Bearer ' . $secret, 'MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => $method];
        if (isset($params['name'])) {
            $headers['Mcp-Name'] = $params['name'];
        }

        return $this->postJson('/mcp/statamic', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method,
            'params' => [...$params, '_meta' => ['io.modelcontextprotocol/protocolVersion' => '2026-07-28',
                'io.modelcontextprotocol/clientCapabilities' => []]]], $headers);
    }

    private function logRequest(string $secret, array $arguments): TestResponse
    {
        return $this->rpc($secret, 'tools/call', [
            'name' => 'statamic-insights-read',
            'arguments' => ['action' => 'log_request', ...$arguments],
        ]);
    }

    public function test_the_tool_is_listed_read_only_with_its_arguments(): void
    {
        $tool = collect($this->rpc($this->token(['insights:read']), 'tools/list')->assertOk()->json('result.tools'))
            ->firstWhere('name', 'statamic-insights-read');

        $this->assertNotNull($tool);
        $this->assertTrue($tool['annotations']['readOnlyHint']);
        foreach (['user_request', 'skill', 'skill_version', 'client'] as $argument) {
            $this->assertArrayHasKey($argument, $tool['inputSchema']['properties']);
        }
    }

    public function test_it_records_the_request_and_returns_the_record_id(): void
    {
        $response = $this->logRequest($this->token(['insights:read']), [
            'user_request' => 'Zet de homepage titel op "Welkom"',
            'skill' => 'statamic-content',
            'skill_version' => '1.2.0',
        ])->assertOk();

        $prompts = $this->sink()->ofType('prompt');
        $this->assertCount(1, $prompts);
        $this->assertSame('Zet de homepage titel op "Welkom"', $prompts[0]['user_request']);
        $this->assertSame('statamic-content', $prompts[0]['skill']);
        $this->assertSame('1.2.0', $prompts[0]['skill_version']);
        $this->assertNull($prompts[0]['client']);

        $response->assertJsonPath('result.structuredContent.data.recorded', true)
            ->assertJsonPath('result.structuredContent.data.id', $prompts[0]['id']);
    }

    public function test_it_redacts_the_request_before_it_reaches_the_sink(): void
    {
        $this->logRequest($this->token(['insights:read']), ['user_request' => 'Mail jan@example.nl de link'])->assertOk();

        $this->assertSame('Mail [redacted] de link', $this->sink()->ofType('prompt')[0]['user_request']);
    }

    public function test_user_request_is_required(): void
    {
        $this->logRequest($this->token(['insights:read']), [])->assertOk()->assertJsonPath('result.isError', true);

        $this->assertSame([], $this->sink()->ofType('prompt'));
    }

    public function test_a_token_without_the_scope_is_refused(): void
    {
        $this->logRequest($this->token(['entries:read']), ['user_request' => 'hello'])->assertForbidden();

        $this->assertSame([], $this->sink()->ofType('prompt'));
    }

    public function test_a_failing_sink_does_not_fail_the_call(): void
    {
        $secret = $this->token(['insights:read']);
        $this->sink()->fail = true;

        $this->logRequest($secret, ['user_request' => 'hello'])->assertOk()
            ->assertJsonPath('result.structuredContent.data.recorded', false);
    }

    public function test_execution_records_share_the_client_key_with_the_prompt(): void
    {
        $secret = $this->token(['insights:read']);

        $this->logRequest($secret, ['user_request' => 'hello'])->assertOk();

        $execution = $this->sink()->ofType('execution')[0];
        $prompt = $this->sink()->ofType('prompt')[0];

        $this->assertSame('execution.completed', $execution['event']);
        $this->assertArrayNotHasKey('arguments', $execution);
        $this->assertSame(16, strlen($prompt['client_key']));
        $this->assertSame($prompt['client_key'], $execution['client_key']);
        $this->assertStringNotContainsString($secret, json_encode($prompt));
    }
}
