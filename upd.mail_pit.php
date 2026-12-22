<?php

use ExpressionEngine\Service\Addon\Installer;
use Jxn\MailPit\LogDirectory;

require_once __DIR__ . '/vendor/autoload.php';

class Mail_pit_upd extends Installer
{
    public $has_cp_backend = 'n';
    public $has_publish_fields = 'n';

    /** @var array<int, array<string, int|string>> */
    public $methods = [
        [
            'method' => 'email_send',
            'hook' => 'email_send',
            'priority' => 1,
            'enabled' => 'y',
        ],
    ];

    public function install()
    {
        parent::install();

        // Best effort: the hook retries on first send, so a read-only cache must not block install.
        LogDirectory::ensureDefaultLog();

        return true;
    }

    public function update($current = '')
    {
        parent::update($current);

        LogDirectory::ensureDefaultLog();

        return true;
    }

    public function uninstall()
    {
        parent::uninstall();

        return true;
    }
}
