# Changelog

## 0.1.0

- Initial release.
- Registers `NodecodeProvider` (`nodecode`) with Matomo `AIProviders` (`AIProviders.addAIProviders`).
- Supports single-turn `complete()`, multi-turn tool-calling `converse()`, JSON mode, cached prompt token accounting, zero-token `verifyConnection()`, and chat-model discovery via `GET https://api.nodecode.ai/v1/models`.
- Adds `./console nodecode:test-connection` CLI command.
