<?php

/**
 * Nodecode AI Provider plugin for Matomo
 *
 * @link    https://nodecode.ai/
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

declare(strict_types=1);

namespace Piwik\Plugins\Nodecode\Commands;

use Piwik\Container\StaticContainer;
use Piwik\Plugin\ConsoleCommand;
use Piwik\Plugins\AIProviders\Exception\AIProviderException;
use Piwik\Plugins\AIProviders\Model\Configuration;
use Piwik\Plugins\Nodecode\Provider\NodecodeProvider;
use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * Tests the configured Nodecode AI Providers connection and lists available chat models.
 *
 * Usage:
 *   ./console nodecode:test-connection
 *   ./console nodecode:test-connection --api-key=sk-nc-...
 */
class TestConnection extends ConsoleCommand
{
    protected function configure(): void
    {
        $this->setName('nodecode:test-connection');
        $this->setDescription('Verifies Nodecode API key authentication and lists available chat models.');
        $this->addOptionalValueOption(
            'api-key',
            null,
            'Optional Nodecode API key to test instead of the stored or managed Matomo AI Providers configuration.'
        );
    }

    protected function doExecute(): int
    {
        $output = $this->getOutput();
        $provider = new NodecodeProvider();

        $apiKeyOption = $this->getInput()->getOption('api-key');
        $apiKey = is_string($apiKeyOption) ? trim($apiKeyOption) : '';

        if ($apiKey !== '') {
            $configuration = ['apiKey' => $apiKey, 'endpointUrl' => ''];
        } else {
            /** @var Configuration $configModel */
            $configModel = StaticContainer::get(Configuration::class);
            $configuration = $configModel->getProviderConfiguration($provider);
        }

        if (!$provider->isConfigured($configuration)) {
            $output->writeln(
                '<error>No Nodecode API key is configured. Set it under Administration > System > AI Providers, '
                . 'via [AIProviders] nodecodeApiKey, or pass --api-key.</error>'
            );
            return self::FAILURE;
        }

        try {
            $models = $provider->listModels($configuration);
        } catch (AIProviderException $e) {
            $output->writeln('<error>' . OutputFormatter::escape($e->getMessage()) . '</error>');
            return self::FAILURE;
        }

        $output->writeln(sprintf(
            '<info>Connected to %s (%s).</info>',
            $provider->getName(),
            $provider->getDefaultEndpointUrl()
        ));

        if ($models === []) {
            $output->writeln('No chat models returned by the endpoint.');
            return self::SUCCESS;
        }

        $output->writeln('Available chat models: ' . implode(', ', $models));

        return self::SUCCESS;
    }
}
