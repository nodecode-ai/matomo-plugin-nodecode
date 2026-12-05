<?php

/**
 * Nodecode AI Provider plugin for Matomo
 *
 * @link    https://nodecode.ai/
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

declare(strict_types=1);

namespace Piwik\Plugins\Nodecode\Provider;

use Piwik\Plugins\AIProviders\AIConversationRequest;
use Piwik\Plugins\AIProviders\AIConversationResponse;
use Piwik\Plugins\AIProviders\AIProviderResponse;
use Piwik\Plugins\AIProviders\AIRequest;
use Piwik\Plugins\AIProviders\Provider\AIProvider;

/**
 * First-class Matomo AIProviders integration for Nodecode (https://nodecode.ai/).
 *
 * Connects Matomo AI features and third-party AI plugins (such as AskAI) to
 * Nodecode's OpenAI-compatible Chat Completions API using Cyber v1 by default.
 */
class NodecodeProvider extends AIProvider
{
    public const PROVIDER_ID = 'nodecode';
    public const PROVIDER_NAME = 'Nodecode';
    public const DEFAULT_ENDPOINT_URL = 'https://api.nodecode.ai/v1/chat/completions';
    public const DEFAULT_MODEL = 'nodecode-cyber-v1';

    public function __construct()
    {
        parent::__construct(
            self::PROVIDER_ID,
            self::PROVIDER_NAME,
            'Nodecode_DefaultModelDescription'
        );
    }

    public function getDefaultEndpointUrl(): string
    {
        return self::DEFAULT_ENDPOINT_URL;
    }

    public function getDefaultModel(): string
    {
        return self::DEFAULT_MODEL;
    }

    /**
     * Runs a single-turn completion against Nodecode's OpenAI-compatible
     * Chat Completions API.
     *
     * @param array{apiKey?: string, endpointUrl?: string, model?: string, useFipsEndpoint?: bool} $configuration
     */
    public function complete(AIRequest $request, array $configuration): AIProviderResponse
    {
        return $this->completeChatCompletion(
            $request,
            $this->getEndpointUrl($configuration),
            $this->buildAuthorizationHeaders($configuration)
        );
    }

    public function supportsConversations(): bool
    {
        return true;
    }

    /**
     * Runs one multi-turn conversational round-trip (with tool calling) against
     * Nodecode's OpenAI-compatible Chat Completions API.
     *
     * @param array{apiKey?: string, endpointUrl?: string, model?: string, useFipsEndpoint?: bool} $configuration
     */
    public function converse(AIConversationRequest $request, array $configuration): AIConversationResponse
    {
        return $this->converseChatCompletion(
            $request,
            $this->getEndpointUrl($configuration),
            $this->buildAuthorizationHeaders($configuration)
        );
    }

    /**
     * Validates API key authentication and reachability via GET /v1/models
     * without spending generation tokens. Invalid keys return HTTP 401 and
     * raise AIProviderClientException.
     *
     * @param array{apiKey?: string, endpointUrl?: string, model?: string, useFipsEndpoint?: bool} $configuration
     */
    public function verifyConnection(array $configuration): void
    {
        $this->listModels($configuration);
    }

    /**
     * Discovers chat-capable models exposed by Nodecode via GET /v1/models,
     * excluding non-chat models (such as image generation models) and placing
     * the default model first when present.
     *
     * @param array{apiKey?: string, endpointUrl?: string, model?: string, useFipsEndpoint?: bool} $configuration
     * @return list<string>
     */
    public function listModels(array $configuration): array
    {
        $response = $this->sendGetRequest(
            $this->openAiCompatibleModelsEndpoint($this->getEndpointUrl($configuration)),
            $this->buildAuthorizationHeaders($configuration)
        );

        $seen = [];
        foreach ($response['data'] ?? [] as $model) {
            if (!is_array($model)) {
                continue;
            }

            $id = $model['id'] ?? null;
            if (!is_string($id) || trim($id) === '') {
                continue;
            }

            $kind = $model['kind'] ?? null;
            if (is_string($kind) && $kind !== '' && $kind !== 'chat') {
                continue;
            }

            $seen[$id] = true;
        }

        $models = array_keys($seen);
        sort($models);

        $defaultIndex = array_search(self::DEFAULT_MODEL, $models, true);
        if ($defaultIndex !== false) {
            unset($models[$defaultIndex]);
            array_unshift($models, self::DEFAULT_MODEL);
            $models = array_values($models);
        }

        return $models;
    }

    /**
     * @param array{apiKey?: string, endpointUrl?: string, model?: string, useFipsEndpoint?: bool} $configuration
     * @return array<string, string>
     */
    private function buildAuthorizationHeaders(array $configuration): array
    {
        return ['Authorization' => 'Bearer ' . $this->getApiKey($configuration)];
    }
}
