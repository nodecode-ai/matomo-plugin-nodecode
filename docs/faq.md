# FAQ

## Which Matomo versions are supported?

Matomo `5.13.0` and newer (including Matomo `5.14.x` and Matomo `6.x`), where Matomo's core `AIProviders` plugin is available.

## Which models does the plugin use?

The default model is `nodecode-cyber-v1` (Cyber v1). Plugins calling Matomo's `AIProviderService` can also request another chat model returned by `GET /v1/models`, such as `nodecode-decide-v1`. Non-chat models such as `nodecode-image-v1` are filtered out from the chat model list automatically.

## Does the plugin support AskAI and multi-turn MCP agents?

Yes. `NodecodeProvider` implements both `complete()` and `converse()` (`supportsConversations() === true`) with full OpenAI-compatible tool calling, so multi-turn agent plugins built on Matomo `AIProviders` work out of the box.

## Does this plugin send analytics data without permission?

No. The plugin never phones home. Data is sent to `https://api.nodecode.ai/v1` only after a super user supplies an API key and explicitly tests the connection or triggers an AI feature permitted under Matomo's AI Processing settings.

## Does Nodecode log or retain Matomo prompts or report data?

No. Nodecode operates with Zero Data Retention (no prompt or response logging, RAM-only transient caches with bounded idle expiry). Details are documented at [nodecode.ai/zero-data-retention](https://nodecode.ai/zero-data-retention).
