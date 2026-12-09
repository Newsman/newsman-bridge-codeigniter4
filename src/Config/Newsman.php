<?php

declare(strict_types=1);

namespace Newsman\Bridge\CodeIgniter4\Config;

use CodeIgniter\Config\BaseConfig;

/**
 * The NewsMAN settings of the application.
 *
 * Set them in .env:
 *
 *     newsman.userId = 1234
 *     newsman.apiKey = your-api-key
 *
 * or in a class of your own, app/Config/Newsman.php, that extends this one.
 */
class Newsman extends BaseConfig
{
    /** The NewsMAN user id. */
    public string $userId = '';

    /** The NewsMAN API key. */
    public string $apiKey = '';

    /** "<user id>-<API key>" in one value, instead of the two above. */
    public string $token = '';

    /** Names the application in the calls, for example "my-app/1.0". */
    public string $userAgentSuffix = 'codeigniter4';

    /** Seconds a call may take; 0 for the default of the SDK. */
    public float $timeout = 0;

    /** True writes every call to the log (levels debug and info); false only the calls that failed, as errors. */
    public bool $logCalls = false;

    /** False writes nothing to the log. */
    public bool $log = true;

    /** The list the mail is sent through (the "newsmanMailer" service). */
    public string $mailListId = '';

    /** The SMTP account of that list, when it has several. */
    public string $mailAccountId = '';

    /**
     * More cURL options for the calls, for example a proxy: [CURLOPT_PROXY => 'http://proxy:3128'].
     *
     * @var array<int, mixed>
     */
    public array $curlOptions = [];
}
