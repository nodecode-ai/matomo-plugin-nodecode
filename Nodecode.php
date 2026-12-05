<?php

/**
 * Nodecode AI Provider plugin for Matomo
 *
 * @link    https://nodecode.ai/
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

declare(strict_types=1);

namespace Piwik\Plugins\Nodecode;

use Piwik\Plugin;
use Piwik\Plugins\AIProviders\AIProvidersList;
use Piwik\Plugins\Nodecode\Provider\NodecodeProvider;

class Nodecode extends Plugin
{
    /**
     * @return array<string, string>
     */
    public function registerEvents(): array
    {
        return [
            'AIProviders.addAIProviders'             => 'addAIProviders',
            'Translate.getClientSideTranslationKeys' => 'getClientSideTranslationKeys',
        ];
    }

    /**
     * Registers the Nodecode AI provider with Matomo's AIProviders plugin.
     */
    public function addAIProviders(AIProvidersList $providers): void
    {
        $providers->addProvider(new NodecodeProvider());
    }

    /**
     * Exposes plugin translation keys used by the AI Providers admin UI.
     *
     * @param list<string> $translationKeys
     */
    public function getClientSideTranslationKeys(array &$translationKeys): void
    {
        $translationKeys[] = 'Nodecode_DefaultModelDescription';
    }
}
