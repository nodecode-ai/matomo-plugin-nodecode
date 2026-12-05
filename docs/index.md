# Nodecode AI Provider Documentation

## Requirements

- Matomo `>= 5.13.0` and `< 7.0.0-b1` with the core `AIProviders` plugin enabled
- PHP `>= 8.1.0`
- A Nodecode API key from [nodecode.ai/account/keys](https://nodecode.ai/account/keys)

## Configuration

### Via the Matomo Admin UI

1. Navigate to **Administration > System > AI Providers**.
2. Open the **Nodecode** provider card.
3. Paste your `sk-nc-...` API key.
4. Click **Test connection** to verify authentication against `https://api.nodecode.ai/v1/models` and list available chat models (`nodecode-cyber-v1`, `nodecode-decide-v1`).
5. Save your settings and select **Nodecode** as the default provider if desired.

### Via `config/config.ini.php` or Environment Variable

Matomo's `AIProviders` core plugin supports managed credentials for registered providers automatically:

```ini
[AIProviders]
nodecodeApiKey = "sk-nc-..."
```

Or set `MATOMO_AIPROVIDERS_NODECODE_API_KEY` in the server environment.

## CLI Verification

Run:

```bash
./console nodecode:test-connection
```

You can also verify an unsaved key without writing it to the database:

```bash
./console nodecode:test-connection --api-key=sk-nc-...
```

## External API Communication & Privacy

- Endpoint: `https://api.nodecode.ai/v1/chat/completions` (and `https://api.nodecode.ai/v1/models` for connection verification and model discovery).
- No data is transmitted automatically on install or page load. Requests occur only when an administrator tests the connection or an enabled Matomo AI feature invokes `AIProviderService`.
- Full API reference: [nodecode.ai/docs/cyber](https://nodecode.ai/docs/cyber).
- Privacy guarantees: [nodecode.ai/zero-data-retention](https://nodecode.ai/zero-data-retention).
