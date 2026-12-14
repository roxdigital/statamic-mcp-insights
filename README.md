# MCP Insights

See what clients ask the [Statamic MCP server](https://github.com/cboxdk/statamic-mcp)
and how each call went, without touching it.

Skills tell the agent to pass the user's message to `statamic-discover`. The addon
records that next to the outcome of every tool call.

[![Latest Release](https://img.shields.io/github/v/release/roxdigital/statamic-mcp-insights)](https://github.com/roxdigital/statamic-mcp-insights/releases)
[![PHP](https://img.shields.io/badge/PHP-8.4%2B-blue)](https://www.php.net)
[![Statamic](https://img.shields.io/badge/Statamic-6.x-FF269E)](https://statamic.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-green)](LICENSE)

Requires PHP `^8.4`, Laravel `^12.0 || ^13.0`, Statamic `^6.44` and
`cboxdk/statamic-mcp` `^4.0`.

## Installation

Add the VCS source to your project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/roxdigital/statamic-mcp-insights"
        }
    ]
}
```

```bash
composer require roxdigital/statamic-mcp-insights
```

Nothing to publish or grant; existing tokens keep working on every profile. Then
add the [skill snippet](docs/skill.md) to your skills.

## What it records

| Record | Contains |
|---|---|
| `prompt` | The `intent` of a `statamic-discover` call: the user's message (redacted, max 4000 chars) |
| `execution` | `action_id`, `outcome`, `duration_ms`, `error_code`, `transport`. Never arguments or results |

Both carry `site`, `occurred_at` and `client_key` (a keyed hash of the bearer
token), so a prompt joins to the calls after it. Use one token per person.

## Where records go

Set `MCP_INSIGHTS_SINK`:

| Value | Writes to |
|---|---|
| `file` (default) | `storage/statamic-mcp-insights/insights-YYYY-MM-DD.jsonl` |
| `database` | table `mcp_insights` (`php artisan migrate`) |
| `stream` | `php://stderr` (set `MCP_INSIGHTS_STREAM=php://stdout` for stdout) |
| `http` | signed POST to `MCP_INSIGHTS_URL` (https only, secret `MCP_INSIGHTS_SECRET`) |
| a class | your own `RoxDigital\McpInsights\Sinks\Sink` |

## Reading the records

```bash
F=storage/statamic-mcp-insights/insights-$(date -u +%F).jsonl

# what clients asked
jq -c 'select(.type=="prompt") | {occurred_at, client_key, user_request}' $F

# every tool call with the prompt it followed
jq -s -c '
  sort_by(.occurred_at)
  | reduce .[] as $r ({last:{}, out:[]};
      if $r.type=="prompt" then .last[$r.client_key//"-"] = $r
      else .out += [$r + {prompt: (.last[$r.client_key//"-"].user_request)}] end)
  | .out[] | {t:.occurred_at, action:.action_id, outcome, prompt}' $F
```

A `null` prompt means the agent did not log one: that is your coverage gap.

## Privacy

Records contain what users typed. Nothing is exposed by the addon:

- Files go to `storage/` with mode `0640` (directory `0750`); a path inside
  `public/` is refused.
- The collector URL must be `https://`, and each post is HMAC-signed.
- Emails, bearer tokens, card numbers and key shapes are blanked before storing.
- No route, page or MCP tool reads the records back.
- `MCP_INSIGHTS_CAPTURE_REQUESTS=false` collects no user text at all.

Cover retention in your contract or DPA.

## Configuration

Publish only to change a default:

```bash
php artisan vendor:publish --tag=mcp-insights-config
```

Keys: `enabled`, `site`, `capture_requests`, `capture_executions`, `sink`,
`prompt.max_length`, `prompt.redact_patterns`. An optional
`statamic-insights` tool (`MCP_INSIGHTS_TOOL=true`) adds skill name/version, but
only works on the `operator` profile and needs the `insights:read` scope.

## Local development

```bash
git clone git@github.com:roxdigital/statamic-mcp-insights.git
cd statamic-mcp-insights
composer install && composer test
```

## License

Released under the [MIT License](LICENSE). Copyright © 2026 Rox Digital. Provided
**as is**, without warranty.

See [CHANGELOG.md](CHANGELOG.md) for release notes.
