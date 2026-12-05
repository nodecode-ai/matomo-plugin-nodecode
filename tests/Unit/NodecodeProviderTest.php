<?php

declare(strict_types=1);

namespace Piwik\Plugins\Nodecode\tests\Unit;

use PHPUnit\Framework\TestCase;
use Piwik\Plugins\AIProviders\AIConversationRequest;
use Piwik\Plugins\AIProviders\AIConversationResponse;
use Piwik\Plugins\AIProviders\AIRequest;
use Piwik\Plugins\AIProviders\Exception\AIProviderClientException;
use Piwik\Plugins\Nodecode\Provider\NodecodeProvider;

/**
 * Unit tests for NodecodeProvider against Matomo's real AIProvider base class.
 *
 * @group Nodecode
 * @group Plugins
 */
class NodecodeProviderTest extends TestCase
{
    private const CONFIGURATION = ['apiKey' => 'sk-nc-test-key', 'endpointUrl' => ''];

    public function testMetadataDefaultsAndConfigurationCheck(): void
    {
        $provider = new NodecodeProvider();

        $this->assertSame('nodecode', $provider->getId());
        $this->assertSame('Nodecode', $provider->getName());
        $this->assertSame('Nodecode_DefaultModelDescription', $provider->getDescription());
        $this->assertSame('https://api.nodecode.ai/v1/chat/completions', $provider->getDefaultEndpointUrl());
        $this->assertSame('nodecode-cyber-v1', $provider->getDefaultModel());
        $this->assertFalse($provider->supportsCustomEndpoint());
        $this->assertTrue($provider->supportsConversations());

        $this->assertFalse($provider->isConfigured([]));
        $this->assertFalse($provider->isConfigured(['apiKey' => '   ']));
        $this->assertTrue($provider->isConfigured(self::CONFIGURATION));
    }

    public function testCompleteSendsOpenAICompatiblePayloadAndParsesCachedUsage(): void
    {
        $provider = new RecordingNodecodeProvider();
        $provider->jsonResponse = [
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => 'Traffic grew 18% week over week.'],
                'finish_reason' => 'stop',
            ]],
            'usage' => [
                'prompt_tokens' => 400,
                'prompt_tokens_details' => ['cached_tokens' => 150],
                'completion_tokens' => 42,
            ],
        ];

        $request = (new AIRequest('Summarize visits', 'AskAI'))
            ->withSystemPrompt('Be concise.')
            ->withMaxTokens(512)
            ->withTemperature(0.2)
            ->withJsonResponse(true);

        $response = $provider->complete($request, self::CONFIGURATION);

        $this->assertSame('https://api.nodecode.ai/v1/chat/completions', $provider->lastPostUrl);
        $this->assertSame(['Authorization' => 'Bearer sk-nc-test-key'], $provider->lastPostHeaders);
        $this->assertSame('nodecode-cyber-v1', $provider->lastPostPayload['model']);
        $this->assertSame(512, $provider->lastPostPayload['max_tokens']);
        $this->assertSame(0.2, $provider->lastPostPayload['temperature']);
        $this->assertSame(['type' => 'json_object'], $provider->lastPostPayload['response_format']);
        $this->assertCount(2, $provider->lastPostPayload['messages']);
        $this->assertSame('system', $provider->lastPostPayload['messages'][0]['role']);
        $this->assertStringStartsWith('Be concise.', $provider->lastPostPayload['messages'][0]['content']);
        $this->assertSame(['role' => 'user', 'content' => 'Summarize visits'], $provider->lastPostPayload['messages'][1]);

        $this->assertSame('Traffic grew 18% week over week.', $response->getText());
        $this->assertSame('nodecode-cyber-v1', $response->getModel());
        if (method_exists($response, 'getCacheReadTokens') && $response->getCacheReadTokens() !== null) {
            // Matomo 6.x splits cached tokens out of uncached input tokens (250 + 150 = 400).
            $this->assertSame(250, $response->getInputTokens());
            $this->assertSame(150, $response->getCacheReadTokens());
        } else {
            // Matomo 5.13 reports total prompt_tokens directly.
            $this->assertSame(400, $response->getInputTokens());
        }
        $this->assertSame(42, $response->getOutputTokens());
        if (method_exists($response, 'getFinishReason')) {
            $this->assertSame('stop', $response->getFinishReason());
        }
    }

    public function testCompleteHonoursExplicitModelOverride(): void
    {
        $provider = new RecordingNodecodeProvider();
        $provider->jsonResponse = [
            'choices' => [['message' => ['content' => 'PASS'], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 1],
        ];

        $request = (new AIRequest('Classify payload', 'AskAI'))->withModel('nodecode-decide-v1');
        $response = $provider->complete($request, self::CONFIGURATION);

        $this->assertSame('nodecode-decide-v1', $provider->lastPostPayload['model']);
        $this->assertSame('nodecode-decide-v1', $response->getModel());
        $this->assertSame('PASS', $response->getText());
    }

    public function testConverseTranslatesToolsAndToolCalls(): void
    {
        $provider = new RecordingNodecodeProvider();
        $provider->jsonResponse = [
            'choices' => [[
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [[
                        'id' => 'call_1',
                        'type' => 'function',
                        'function' => [
                            'name' => 'matomo_get_visits',
                            'arguments' => '{"idSite":1,"period":"week"}',
                        ],
                    ]],
                ],
                'finish_reason' => 'tool_calls',
            ]],
            'usage' => ['prompt_tokens' => 120, 'completion_tokens' => 18],
        ];

        $request = (new AIConversationRequest(
            [['role' => 'user', 'content' => [['type' => 'text', 'text' => 'How many visits last week?']]]],
            'AskAI'
        ))
            ->withSystemPrompt('Use Matomo tools.')
            ->withTools([[
                'name' => 'matomo_get_visits',
                'description' => 'Fetch visits for a site',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'idSite' => ['type' => 'integer'],
                        'period' => ['type' => 'string'],
                    ],
                    'required' => ['idSite'],
                ],
            ]]);

        $response = $provider->converse($request, self::CONFIGURATION);

        $this->assertSame('https://api.nodecode.ai/v1/chat/completions', $provider->lastPostUrl);
        $this->assertSame(['Authorization' => 'Bearer sk-nc-test-key'], $provider->lastPostHeaders);
        $this->assertSame('nodecode-cyber-v1', $provider->lastPostPayload['model']);
        $this->assertCount(1, $provider->lastPostPayload['tools']);
        $this->assertSame(AIConversationResponse::STOP_TOOL_USE, $response->getStopReason());
        $this->assertSame('nodecode-cyber-v1', $response->getModel());
        $this->assertSame(120, $response->getInputTokens());
        $this->assertSame(18, $response->getOutputTokens());

        $blocks = $response->getContent();
        $this->assertCount(1, $blocks);
        $this->assertSame('tool_use', $blocks[0]['type']);
        $this->assertSame('matomo_get_visits', $blocks[0]['name']);
        $this->assertSame(['idSite' => 1, 'period' => 'week'], $blocks[0]['input']);
    }

    public function testListModelsFiltersOutNonChatModelsAndPrioritizesDefault(): void
    {
        $provider = new RecordingNodecodeProvider();
        $provider->getResponse = [
            'object' => 'list',
            'data' => [
                ['id' => 'nodecode-image-v1', 'kind' => 'image'],
                ['id' => 'nodecode-decide-v1', 'kind' => 'chat'],
                ['id' => 'nodecode-cyber-v1', 'kind' => 'chat'],
                ['id' => 'nodecode-cyber-v1', 'kind' => 'chat'],
                ['id' => ''],
                'malformed',
            ],
        ];

        $models = $provider->listModels(self::CONFIGURATION);

        $this->assertSame('https://api.nodecode.ai/v1/models', $provider->lastGetUrl);
        $this->assertSame(['Authorization' => 'Bearer sk-nc-test-key'], $provider->lastGetHeaders);
        $this->assertSame(['nodecode-cyber-v1', 'nodecode-decide-v1'], $models);
    }

    public function testVerifyConnectionCallsModelsEndpointAndRejectsMissingKey(): void
    {
        $provider = new RecordingNodecodeProvider();
        $provider->getResponse = [
            'data' => [['id' => 'nodecode-cyber-v1', 'kind' => 'chat']],
        ];

        $provider->verifyConnection(self::CONFIGURATION);
        $this->assertSame('https://api.nodecode.ai/v1/models', $provider->lastGetUrl);
        $this->assertSame(['Authorization' => 'Bearer sk-nc-test-key'], $provider->lastGetHeaders);

        $this->expectException(AIProviderClientException::class);
        $provider->verifyConnection(['apiKey' => '']);
    }
}

final class RecordingNodecodeProvider extends NodecodeProvider
{
    public string $lastPostUrl = '';
    /** @var array<string, string> */
    public array $lastPostHeaders = [];
    /** @var array<string, mixed> */
    public array $lastPostPayload = [];
    /** @var array<string, mixed> */
    public array $jsonResponse = [];

    public string $lastGetUrl = '';
    /** @var array<string, string> */
    public array $lastGetHeaders = [];
    /** @var array<string, mixed> */
    public array $getResponse = [];

    protected function sendJsonRequest(
        string $url,
        array $headers,
        array $payload,
        int $timeoutSeconds = 30
    ): array {
        $this->lastPostUrl = $url;
        $this->lastPostHeaders = $headers;
        $this->lastPostPayload = $payload;
        return $this->jsonResponse;
    }

    protected function sendGetRequest(string $url, array $headers, int $timeoutSeconds = 10): array
    {
        $this->lastGetUrl = $url;
        $this->lastGetHeaders = $headers;
        return $this->getResponse;
    }
}
