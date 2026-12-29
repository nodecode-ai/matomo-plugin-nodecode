<?php

declare(strict_types=1);

namespace Piwik\Plugins\Nodecode\tests\Unit;

use PHPUnit\Framework\TestCase;
use Piwik\Plugins\AIProviders\AIProvidersList;
use Piwik\Plugins\Nodecode\Nodecode;
use Piwik\Plugins\Nodecode\Provider\NodecodeProvider;

/**
 * Tests Matomo plugin event wiring and marketplace manifest invariants.
 *
 * @group Nodecode
 * @group Plugins
 */
class NodecodePluginTest extends TestCase
{
    public function testRegistersProviderAndClientTranslationKey(): void
    {
        $plugin = new Nodecode();
        $events = $plugin->registerEvents();

        $this->assertSame('addAIProviders', $events['AIProviders.addAIProviders'] ?? null);
        $this->assertSame('getClientSideTranslationKeys', $events['Translate.getClientSideTranslationKeys'] ?? null);

        $list = new AIProvidersList();
        $plugin->addAIProviders($list);

        $provider = $list->getProvider('nodecode');
        $this->assertInstanceOf(NodecodeProvider::class, $provider);
        $this->assertTrue($list->isSelectable('nodecode'));

        $keys = [];
        $plugin->getClientSideTranslationKeys($keys);
        $this->assertContains('Nodecode_DefaultModelDescription', $keys);
    }

    public function testPluginManifestMeetsMatomoMarketplaceRules(): void
    {
        $root = dirname(__DIR__, 2);
        $manifest = json_decode((string) file_get_contents($root . '/plugin.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertMatchesRegularExpression('/^[A-Z][A-Za-z0-9]{0,59}$/', $manifest['name']);
        foreach (['matomo', 'piwik', 'analytics', 'core', 'plugin'] as $banned) {
            $this->assertStringNotContainsString($banned, strtolower($manifest['name']));
        }
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $manifest['version']);
        $this->assertLessThanOrEqual(150, strlen($manifest['description']));
        $this->assertContains($manifest['license'], ['GPL-3.0+', 'GPL-3.0', 'BSD AND GPL-3.0+', 'GPL-2.0-only', 'GPL-2.0+', 'MIT']);
        $this->assertSame('https://nodecode.ai/cyber', $manifest['homepage']);
        $this->assertArrayHasKey('matomo', $manifest['require']);
        $this->assertStringContainsString('>=', $manifest['require']['matomo']);
        $this->assertStringContainsString('<', $manifest['require']['matomo']);

        $readme = (string) file_get_contents($root . '/README.md');
        $this->assertStringContainsString('## Description', $readme);

        $en = json_decode((string) file_get_contents($root . '/lang/en.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('DefaultModelDescription', $en['Nodecode'] ?? []);
    }
}
