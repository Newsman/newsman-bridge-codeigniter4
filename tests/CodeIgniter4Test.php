<?php

declare(strict_types=1);

namespace Newsman\Bridge\CodeIgniter4\Tests;

use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use Newsman\Bridge\CodeIgniter4\ClientProvider;
use Newsman\Bridge\CodeIgniter4\Commands\NewsmanCommand;
use Newsman\Bridge\CodeIgniter4\Config\Newsman as NewsmanConfig;
use Newsman\Bridge\CodeIgniter4\Config\Services;
use Newsman\Sdk\Client;
use Newsman\Sdk\ClientProviderInterface;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Exception\NewsmanException;
use Newsman\Sdk\Message\TransactionalMailer;
use Newsman\Sdk\Testing\MockTransport;

/**
 * Runs inside a bootstrapped CodeIgniter (the framework package ships an application for tests).
 */
final class CodeIgniter4Test extends CIUnitTestCase
{
    private static function config(string ...$values): NewsmanConfig
    {
        $config = new NewsmanConfig();
        foreach ($values as $name => $value) {
            $config->{$name} = $value;
        }

        return $config;
    }

    /**
     * A plain object with log(): CodeIgniter 4.4 ships the first version of the PSR-3 interfaces,
     * later ones the third, and a class of the test cannot extend both.
     */
    private static function logger(): object
    {
        return new class {
            /** @var array<int, string> */
            public array $levels = [];

            /**
             * @param mixed                $level
             * @param mixed                $message
             * @param array<string, mixed> $context
             */
            public function log($level, $message, array $context = []): void
            {
                $this->levels[] = (string) $level;
            }
        };
    }

    public function testTheServiceGivesTheClientOfTheSettings(): void
    {
        $config = self::config(userId: ' 10001 ', apiKey: 'abc', userAgentSuffix: 'my-app/1.0');
        $config->timeout = 12;
        Factories::injectMock('config', 'Newsman', $config);

        $client = service('newsman');

        self::assertInstanceOf(Client::class, $client);
        self::assertSame('10001', $client->getConfig()->getUserId());
        self::assertStringEndsWith(' my-app/1.0', $client->getConfig()->getUserAgent());
        self::assertSame(12.0, $client->getConfig()->getTimeout());
        self::assertSame($client, service('newsman'));
        self::assertSame($client, service('newsmanProvider')->get());
        self::assertInstanceOf(ClientProviderInterface::class, service('newsmanProvider'));
        self::assertTrue(service('newsmanProvider')->isConfigured());
        self::assertSame('10001', Services::newsman(self::config(token: '10001-abc'), false)->getConfig()->getUserId());
    }

    public function testAnApplicationWithoutTheAccountSaysWhatToSet(): void
    {
        $provider = new ClientProvider(self::config(userId: '10001'));

        self::assertFalse($provider->isConfigured());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('newsman.userId and newsman.apiKey');
        $provider->get();
    }

    public function testTheSettingsCanComeFromTheEnvironmentFile(): void
    {
        $_ENV['newsman.userId'] = '77';
        $_ENV['newsman.apiKey'] = 'from-env';
        $_ENV['newsman.logCalls'] = 'true';
        try {
            $config = new NewsmanConfig();
        } finally {
            unset($_ENV['newsman.userId'], $_ENV['newsman.apiKey'], $_ENV['newsman.logCalls']);
        }

        self::assertSame('77', $config->userId);
        self::assertSame('from-env', $config->apiKey);
        self::assertTrue($config->logCalls);
    }

    public function testFailedCallsAreLoggedAndEveryCallOnlyWhenAsked(): void
    {
        foreach ([[false, true, 1], [true, true, 2], [true, false, 0]] as [$logCalls, $log, $expected]) {
            $config = self::config(userId: '1', apiKey: 'a');
            $config->logCalls = $logCalls;
            $config->log = $log;
            $transport = new MockTransport();
            $transport->queueResult([]);
            $transport->queueError(101, 'Not allowed');
            $logger = self::logger();
            $client = (new ClientProvider($config, $logger, $transport))->get();

            $client->list()->all();
            try {
                $client->list()->all();
            } catch (NewsmanException) {
            }

            self::assertCount($expected, $logger->levels);
            // A failed call is an error for CodeIgniter, whose production log drops warnings.
            self::assertSame($expected > 0 ? 'error' : false, end($logger->levels));
        }
    }

    public function testTheMailerNeedsAList(): void
    {
        $config = self::config(userId: '1', apiKey: 'a', mailListId: '1234', mailAccountId: 'acc1');
        self::assertInstanceOf(TransactionalMailer::class, Services::newsmanMailer($config, false));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('newsman.mailListId');
        Services::newsmanMailer(self::config(userId: '1', apiKey: 'a'), false);
    }

    public function testTheCommandPassesOnWhatWasTypedAfterItsName(): void
    {
        self::assertSame(
            ['send-status', '1234', 'ID', '--json'],
            NewsmanCommand::arguments(['spark', 'newsman', 'send-status', '1234', 'ID', '--json'], 'newsman')
        );
        self::assertSame([], NewsmanCommand::arguments(['spark', 'newsman'], 'newsman'));
        self::assertSame([], NewsmanCommand::arguments(['spark'], 'newsman'));
    }
}
