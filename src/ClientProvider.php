<?php

declare(strict_types=1);

namespace Newsman\Bridge\CodeIgniter4;

use Newsman\Bridge\CodeIgniter4\Config\Newsman as NewsmanConfig;
use Newsman\Sdk\Client;
use Newsman\Sdk\ClientProviderInterface;
use Newsman\Sdk\Config;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Http\CurlTransport;
use Newsman\Sdk\Http\TransportInterface;

/**
 * Builds the NewsMAN API client from the settings of the application (Config\Newsman).
 *
 *     $provider = service('newsmanProvider');
 *     if ($provider->isConfigured()) {
 *         $provider->get()->subscriber()->saveSubscribe(...);
 *     }
 *
 * It implements the interface the bridges of the other platforms share. An application has
 * one account: the argument of get() and isConfigured() is not used.
 */
final class ClientProvider implements ClientProviderInterface
{
    private ?Client $client = null;

    /**
     * @param object|null $logger Any object with a log($level, $message, array $context) method;
     *                            CodeIgniter's logger is one
     */
    public function __construct(
        private NewsmanConfig $config,
        private ?object $logger = null,
        private ?TransportInterface $transport = null,
    ) {}

    public function isConfigured($scope = null): bool
    {
        return '' !== trim($this->config->token) || ('' !== trim($this->config->userId) && '' !== trim($this->config->apiKey));
    }

    /**
     * @throws InvalidArgumentException When the account is missing or malformed. It is a
     *                                  NewsmanException, so one catch covers it and the API errors.
     */
    public function get($scope = null): Client
    {
        if (null !== $this->client) {
            return $this->client;
        }
        if (!$this->isConfigured()) {
            throw new InvalidArgumentException('NewsMAN is not configured: set newsman.userId and newsman.apiKey in .env (or in app/Config/Newsman.php).');
        }
        $token = trim($this->config->token);
        $config = '' !== $token
            ? Config::fromToken($token)
            : Config::fromCredentials(trim($this->config->userId), trim($this->config->apiKey));
        if ('' !== trim($this->config->userAgentSuffix)) {
            $config = $config->withUserAgentSuffix(trim($this->config->userAgentSuffix));
        }
        if ($this->config->timeout > 0) {
            $config = $config->withTimeout($this->config->timeout);
        }
        $logger = $this->config->log && null !== $this->logger ? new FailuresOnlyLogger($this->logger, $this->config->logCalls) : null;

        return $this->client = new Client(
            $config,
            $this->transport ?? ([] === $this->config->curlOptions ? null : new CurlTransport($this->config->curlOptions)),
            $logger
        );
    }
}
