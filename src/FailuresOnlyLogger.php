<?php

declare(strict_types=1);

namespace Newsman\Bridge\CodeIgniter4;

/**
 * Stands between the client and CodeIgniter's log:
 *
 * - the client logs every call (level "debug" or "info" when it worked), which is too much for
 *   the log of an application: those are dropped unless every call is asked for;
 * - the client reports a failed call as a warning, and CodeIgniter's default threshold in
 *   production keeps errors only: a failed call is written as an error, so it is seen.
 */
final class FailuresOnlyLogger
{
    private const QUIET = ['debug' => true, 'info' => true, 'notice' => true];

    public function __construct(private object $logger, private bool $everyCall = false) {}

    /**
     * @param array<string, mixed> $context
     */
    public function log(mixed $level, mixed $message, array $context = []): void
    {
        $name = is_scalar($level) ? strtolower((string) $level) : 'error';
        if (isset(self::QUIET[$name])) {
            if (!$this->everyCall) {
                return;
            }
        } elseif ('warning' === $name) {
            $level = 'error';
        }
        $this->logger->log($level, $message, $context);
    }
}
