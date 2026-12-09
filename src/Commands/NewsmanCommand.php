<?php

declare(strict_types=1);

namespace Newsman\Bridge\CodeIgniter4\Commands;

use CodeIgniter\CLI\BaseCommand;
use Newsman\Sdk\Cli\EmbeddedTool;
use Newsman\Sdk\Exception\NewsmanException;

/**
 * The command line tool of the NewsMAN SDK with the account of the application:
 *
 *     php spark newsman lists
 *     php spark newsman send-status 1234 SEND_ID ana@example.org --json
 *     php spark newsman help
 */
class NewsmanCommand extends BaseCommand
{
    protected $group = 'NewsMAN';

    protected $name = 'newsman';

    protected $description = 'Runs the NewsMAN command line tool with the account of the application.';

    protected $usage = 'newsman <command> [arguments] [options]';

    /** @var array<string, string> */
    protected $arguments = [
        'command' => 'A command of the tool; "help" lists them.',
    ];

    /**
     * @param array<int|string, string|null> $params
     */
    public function run(array $params): int
    {
        try {
            $config = service('newsmanProvider')->get()->getConfig();
        } catch (NewsmanException) {
            // The tool can still explain itself, or work with --token.
            $config = null;
        }

        return EmbeddedTool::application($config)->run(self::arguments($_SERVER['argv'] ?? [], $this->name));
    }

    /**
     * What was typed after the name of the command, as it was typed: CodeIgniter splits it
     * into segments and options, which loses their order.
     *
     * @param array<int, string> $argv
     *
     * @return array<int, string>
     */
    public static function arguments(array $argv, string $name): array
    {
        $at = array_search($name, $argv, true);

        return false === $at ? [] : array_values(array_slice($argv, $at + 1));
    }
}
