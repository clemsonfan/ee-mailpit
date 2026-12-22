<?php

declare(strict_types=1);

namespace Jxn\MailPit\Extensions;

use ExpressionEngine\Service\Addon\Controllers\Extension\AbstractRoute;
use Jxn\MailPit\LogDirectory;

/** Writes ExpressionEngine's email_send payload as one JSON object per line. */
final class EmailSend extends AbstractRoute
{
    /**
     * @param array<string, mixed> $data Email payload supplied by EE's email_send hook.
     */
    public function process(array $data): bool
    {
        // Opt-in only: without the flag, EE sends the email as usual.
        if (!$this->enabled()) {
            return true;
        }

        $logged = $this->log($data);

        // Always stop the native mail transport, including when the log fails.
        ee()->extensions->end_script = true;

        return $logged;
    }

    private function enabled(): bool
    {
        $value = $this->configItem('mail_pit_enabled');

        return $value === true || (is_string($value) && in_array(strtolower($value), ['y', 'yes', 'true', '1'], true));
    }

    /** @param array<string, mixed> $data */
    private function log(array $data): bool
    {
        $path = $this->logPath();
        if ($path === null) {
            return false;
        }

        // The installer sets up the default directory; redo it in case it was removed since.
        $ready = $path === LogDirectory::defaultLogPath()
            ? LogDirectory::ensureDefault()
            : LogDirectory::ensure(dirname($path));

        if (!$ready) {
            return false;
        }

        $entry = [
            'logged_at' => gmdate(DATE_ATOM),
            'headers' => $data['headers'] ?? [],
            'header_str' => $data['header_str'] ?? '',
            'recipients' => $data['recipients'] ?? '',
            'cc' => $data['cc_array'] ?? [],
            'bcc' => $data['bcc_array'] ?? [],
            'subject' => $data['subject'] ?? '',
            'body' => $data['finalbody'] ?? '',
        ];

        try {
            $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return false;
        }

        // Set the file's permissions before any content is written to it.
        $previousUmask = umask(LogDirectory::UMASK);
        try {
            $written = @file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        } finally {
            umask($previousUmask);
        }

        if ($written === false) {
            return false;
        }

        // Tighten a log created by an earlier version with looser permissions.
        @chmod($path, LogDirectory::FILE_MODE);

        return true;
    }

    private function logPath(): ?string
    {
        $configured = $this->configItem('mail_pit_log_path');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        return LogDirectory::defaultLogPath();
    }

    private function configItem(string $key): mixed
    {
        if (!function_exists('ee')) {
            return null;
        }

        $ee = ee();

        return isset($ee->config) ? $ee->config->item($key) : null;
    }
}
