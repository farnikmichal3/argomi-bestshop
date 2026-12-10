<?php

declare(strict_types=1);

namespace App;

use App\Core\Environment\DebugModePolicy;
use App\Core\Module\ModuleRegistry;
use App\Modules\Translation\Api\TranslationDiagnostics;
use LogicException;
use Nette;
use Nette\Bootstrap\Configurator;
use Nette\DI\Compiler;
use Nette\DI\CompilerExtension;
use Nette\Neon\Neon;

class Bootstrap
{
    private readonly Configurator $configurator;
    private readonly string $rootDir;
    private readonly DebugModePolicy $debugModePolicy;


    public function __construct(
        private readonly string $localConfigFile = 'local.neon',
    ) {
        if (basename($localConfigFile) !== $localConfigFile || !str_ends_with($localConfigFile, '.neon')) {
            throw new LogicException('Local configuration must be a NEON file name without a directory path.');
        }

        $this->rootDir = dirname(__DIR__);
        $this->configurator = new Configurator();
        $this->debugModePolicy = new DebugModePolicy();
        $tempDirectory = $this->localConfigFile === 'local.testing.neon'
            ? $this->rootDir . '/temp/testing'
            : $this->rootDir . '/temp';
        $this->configurator->setTempDirectory($tempDirectory);
    }


    /**
     * @param array{http: array{cookiePath: string, cookieSecure: bool}, session: array{cookieSamesite: 'Strict'|'Lax', savePath: string}}|null $sessionConfig
     */
    public function bootWebApplication(?array $sessionConfig = null): Nette\DI\Container
    {
        $this->initializeEnvironment();
        $this->setupContainer($sessionConfig);
        $container = $this->configurator->createContainer();
        $container->getByType(TranslationDiagnostics::class)->register();

        return $container;
    }


    public function initializeEnvironment(): void
    {
        $configDir = $this->rootDir . '/config';
        $localConfig = Neon::decodeFile($configDir . '/' . $this->localConfigFile);
        $parameters = is_array($localConfig) ? ($localConfig['parameters'] ?? null) : null;
        $appParameters = is_array($parameters) ? ($parameters['app'] ?? null) : null;
        $environment = is_array($appParameters) ? ($appParameters['environment'] ?? null) : null;

        // Vývojový režim nesmí určovat IP adresa ani automatická detekce Nette.
        // Povolen je pouze explicitní app.environment: development v lokální konfiguraci.
        $this->configurator->setDebugMode($this->debugModePolicy->isEnabled($environment));

        $logDir = $this->rootDir . '/log';
        if (!is_dir($logDir) && !mkdir($logDir, 0775, true) && !is_dir($logDir)) {
            throw new LogicException(sprintf('Unable to create Tracy logging directory "%s".', $logDir));
        }

        $this->configurator->enableTracy($logDir);

        $this->configurator->createRobotLoader()
            ->addDirectory(__DIR__)
            ->register();
    }


    /**
     * @param array{http: array{cookiePath: string, cookieSecure: bool}, session: array{cookieSamesite: 'Strict'|'Lax', savePath: string}}|null $sessionConfig
     */
    private function setupContainer(?array $sessionConfig): void
    {
        $configDir = $this->rootDir . '/config';
        $this->configurator->addConfig($configDir . '/common.neon');
        $this->configurator->addConfig($configDir . '/services.neon');
        $this->configurator->addConfig($configDir . '/' . $this->localConfigFile);

        // Request-specific cookie settings must be present before Nette smart session autostart.
        if ($sessionConfig !== null) {
            $this->configurator->addConfig($sessionConfig);
        }

        $this->configurator->onCompile[] = static function (Configurator $configurator, Compiler $compiler): void {
            foreach (ModuleRegistry::MODULES as $module) {
                $extensionClass = 'App\\Modules\\' . $module . '\\Infrastructure\\DI\\' . $module . 'Extension';

                if (!class_exists($extensionClass)) {
                    continue;
                }

                if (!is_subclass_of($extensionClass, CompilerExtension::class)) {
                    throw new LogicException(sprintf('Invalid DI extension for module %s.', $module));
                }

                $extension = new $extensionClass();
                $compiler->addExtension('module_' . strtolower($module), $extension);
            }
        };
    }
}
