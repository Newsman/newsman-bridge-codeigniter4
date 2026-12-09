<?php

declare(strict_types=1);

namespace Newsman\Bridge\CodeIgniter4\Config;

use CodeIgniter\Config\BaseService;
use Newsman\Bridge\CodeIgniter4\ClientProvider;
use Newsman\Bridge\CodeIgniter4\Config\Newsman as NewsmanConfig;
use Newsman\Sdk\Client;
use Newsman\Sdk\Exception\InvalidArgumentException;
use Newsman\Sdk\Message\TransactionalMailer;

/**
 * The services of the package. CodeIgniter finds this class by itself (module discovery):
 *
 *     $lists = service('newsman')->list()->all();
 */
class Services extends BaseService
{
    /**
     * The NewsMAN API client, with the account of the application.
     *
     * @throws InvalidArgumentException When the account is not set
     */
    public static function newsman(?NewsmanConfig $config = null, bool $getShared = true): Client
    {
        if ($getShared) {
            return static::getSharedInstance('newsman', $config);
        }

        // Without settings of its own, the client is the one of the shared provider.
        return (null === $config ? static::newsmanProvider() : static::newsmanProvider($config, false))->get();
    }

    /**
     * The same client behind isConfigured() / get(), for code that has to cope with an
     * application that is not configured yet.
     */
    public static function newsmanProvider(?NewsmanConfig $config = null, bool $getShared = true): ClientProvider
    {
        if ($getShared) {
            return static::getSharedInstance('newsmanProvider', $config);
        }

        return new ClientProvider($config ?? self::settings(), static::logger());
    }

    /**
     * Sends email through the transactional API with the list of the settings.
     *
     * @throws InvalidArgumentException When no list is set
     */
    public static function newsmanMailer(?NewsmanConfig $config = null, bool $getShared = true): TransactionalMailer
    {
        if ($getShared) {
            return static::getSharedInstance('newsmanMailer', $config);
        }
        $config ??= self::settings();
        if ('' === trim($config->mailListId)) {
            throw new InvalidArgumentException('No list is set for NewsMAN mail: set newsman.mailListId in .env (or in app/Config/Newsman.php).');
        }
        $accountId = trim($config->mailAccountId);

        return new TransactionalMailer(static::newsman($config), trim($config->mailListId), '' === $accountId ? null : $accountId);
    }

    /**
     * The settings: app/Config/Newsman.php when the application has one that extends the
     * class of the package, else the class of the package (with the values of .env).
     */
    private static function settings(): NewsmanConfig
    {
        $config = config('Newsman');

        return $config instanceof NewsmanConfig ? $config : config(NewsmanConfig::class);
    }
}
