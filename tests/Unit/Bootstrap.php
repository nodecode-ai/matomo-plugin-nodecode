<?php

declare(strict_types=1);

$pluginRoot = dirname(__DIR__, 2);
$matomoRoot = getenv('MATOMO_ROOT') ?: '';

if ($matomoRoot === '' || !is_dir($matomoRoot . '/plugins/AIProviders')) {
    fwrite(STDERR, "Set MATOMO_ROOT to a Matomo 5.13+ or 6.x checkout containing plugins/AIProviders.\n");
    exit(1);
}

// Minimal PSR-3 LoggerInterface stub if Matomo vendor/ is not installed in a sparse test checkout.
if (!interface_exists('Psr\\Log\\LoggerInterface', false)) {
    eval('namespace Psr\\Log; interface LoggerInterface { public function warning($message, array $context = []); public function debug($message, array $context = []); public function error($message, array $context = []); }');
}

// Minimal Piwik\Log\LoggerInterface stub when running against a sparse checkout without vendor/.
if (!interface_exists('Piwik\\Log\\LoggerInterface', false)) {
    eval('namespace Piwik\\Log; interface LoggerInterface extends \\Psr\\Log\\LoggerInterface {}');
}

// Minimal Piwik\Plugin base stub so Nodecode extends Piwik\Plugin without bootstrapping Matomo DB.
if (!class_exists('Piwik\\Plugin', false)) {
    eval('namespace Piwik; class Plugin { public function registerEvents() { return []; } }');
}

// Minimal Piwik\Piwik::translate stub for pure unit tests.
if (!class_exists('Piwik\\Piwik', false)) {
    eval('namespace Piwik; class Piwik { public static function translate(string $key, $args = []): string { return $key; } }');
}

// Minimal Piwik\Development stub for pure unit tests.
if (!class_exists('Piwik\\Development', false)) {
    eval('namespace Piwik; class Development { public static function isEnabled(): bool { return false; } }');
}

// Minimal Piwik\Container\StaticContainer stub for AIProvidersList duplicate-registration warning logging.
if (!class_exists('Piwik\\Container\\StaticContainer', false)) {
    eval('namespace Piwik\\Container; class StaticContainer { public static function get(string $name) { return new class implements \\Piwik\\Log\\LoggerInterface { public function warning($m, array $c = []) {} public function debug($m, array $c = []) {} public function error($m, array $c = []) {} }; } }');
}

spl_autoload_register(static function (string $class) use ($pluginRoot, $matomoRoot): void {
    $prefixes = [
        'Piwik\\Plugins\\Nodecode\\'    => $pluginRoot . '/',
        'Piwik\\Plugins\\AIProviders\\' => $matomoRoot . '/plugins/AIProviders/',
        'Piwik\\Http\\'                 => $matomoRoot . '/core/Http/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $relative = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            $file = $baseDir . $relative;
            if (is_file($file)) {
                require_once $file;
                return;
            }
        }
    }
});
