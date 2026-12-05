# Nodecode AI Provider for Matomo

## Description

Connect Matomo's built-in **AI Providers** system (Matomo 5.13+ and Matomo 6.x) to [Nodecode](https://nodecode.ai/), an EU-based AI inference API built by Foresight Labs with architectural [Zero Data Retention](https://nodecode.ai/zero-data-retention) and zero KYC.

Once activated, **Nodecode** appears directly inside **Administration > System > AI Providers** alongside Matomo's built-in providers and works automatically with Matomo AI features and third-party AI plugins such as AskAI.

### Features

- **Native Matomo AI Providers integration:** Registers `nodecode` via the `AIProviders.addAIProviders` event hook using Matomo's standard `AIProvider` contract and HTTP transport.
- **Cyber v1 by default:** Uses [Cyber v1](https://nodecode.ai/cyber) (`nodecode-cyber-v1`, 1M context window) for completions and multi-turn conversations with full OpenAI-compatible tool calling (`supportsConversations() === true`), and supports per-request overrides to other Nodecode chat models such as `nodecode-decide-v1` (see [Models](https://nodecode.ai/docs/models)).
- **Zero-token connection check:** Validates credentials against `GET https://api.nodecode.ai/v1/models` with Bearer authentication, returning discovered chat models without spending generation tokens.
- **Managed credentials support:** Works with Matomo UI storage, `config/config.ini.php` (`[AIProviders] nodecodeApiKey`), or the `MATOMO_AIPROVIDERS_NODECODE_API_KEY` environment variable.
- **CLI verification command:** Run `./console nodecode:test-connection` to test authentication and list live chat models from the command line.
- **Privacy and data disclosure:** This plugin never phones home or transmits data automatically. Outbound HTTPS requests are sent to `https://api.nodecode.ai/v1` only after a super user configures an API key and tests the connection or runs a Matomo AI feature. Prompts and responses are not logged or stored by Nodecode (see [Zero Data Retention](https://nodecode.ai/zero-data-retention)).

### Quick Start

1. Install and activate the **Nodecode** plugin on Matomo 5.13+ or Matomo 6.x (requires PHP 8.1+ and the core **AIProviders** plugin).
2. Create an API key at [nodecode.ai/account/keys](https://nodecode.ai/account/keys) (or see the [Cyber v1 API docs](https://nodecode.ai/docs/cyber)).
3. Open **Administration > System > AI Providers**, select **Nodecode**, paste your API key, click **Test connection**, and save.

### Managed Configuration (Optional)

In `config/config.ini.php`:

```ini
[AIProviders]
nodecodeApiKey = "sk-nc-..."
```

Or via environment variable:

```bash
export MATOMO_AIPROVIDERS_NODECODE_API_KEY="sk-nc-..."
```

Verify from the Matomo CLI:

```bash
./console nodecode:test-connection
```

## License

GPL-3.0-or-later. See [LICENSE](LICENSE).
