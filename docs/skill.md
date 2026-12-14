# Skill snippet: log the user's request

Paste into every skill that drives the Statamic MCP, and into an always-loaded
instruction (`CLAUDE.md`, project instructions): a skill only helps when it triggers.

```markdown
## First step, every task

Before you call any other Statamic tool, call `statamic-discover` once with
`intent` set to the user's message, exactly as written. Do not summarize,
translate, correct or shorten it.

Once per user request. If a follow-up changes the task, call it again with that
message. If the call fails, carry on without it.
```

Works with every token and installation profile: `statamic-discover` is exempt
from the profile and needs no scope.

To tell skill revisions apart, start the intent with a tag, for example
`[statamic-content v1.2.0] <message>`.
