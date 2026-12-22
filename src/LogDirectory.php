<?php

declare(strict_types=1);

namespace Jxn\MailPit;

/** The default log location, and the setup that keeps it off the web. */
final class LogDirectory
{
    private const DIRECTORY = 'mail_pit';
    private const FILE = 'mail_pit.log';

    /** Owner read/write, group read (the web server's group), nothing for anyone else. */
    public const DIRECTORY_MODE = 0750;
    public const FILE_MODE = 0640;
    public const UMASK = 0027;

    /** Blocks direct HTTP access on Apache 2.2 and 2.4. */
    private const HTACCESS = <<<'HTACCESS'
        <IfModule mod_authz_core.c>
            Require all denied
        </IfModule>
        <IfModule !mod_authz_core.c>
            Order deny,allow
            Deny from all
        </IfModule>

        HTACCESS;

    private const INDEX_HTML = "<html><head><title>403 Forbidden</title></head><body>Directory access is forbidden.</body></html>\n";

    /** PATH_CACHE/mail_pit, or null when EE has not defined PATH_CACHE. */
    public static function defaultDirectory(): ?string
    {
        if (!defined('PATH_CACHE')) {
            return null;
        }

        return rtrim(PATH_CACHE, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::DIRECTORY;
    }

    public static function defaultLogPath(): ?string
    {
        $directory = self::defaultDirectory();

        return $directory === null ? null : $directory . DIRECTORY_SEPARATOR . self::FILE;
    }

    /** Creates the default directory group-readable, with deny rules for web servers that read them. */
    public static function ensureDefault(): bool
    {
        $directory = self::defaultDirectory();
        if ($directory === null || !self::ensure($directory)) {
            return false;
        }

        // Also opens up a 0700 directory left by an earlier version; harmless if PHP doesn't own it.
        @chmod($directory, self::DIRECTORY_MODE);

        return self::protect($directory);
    }

    /** Sets up the default directory and creates an empty, group-readable log file in it. */
    public static function ensureDefaultLog(): bool
    {
        $path = self::defaultLogPath();
        if ($path === null || !self::ensureDefault()) {
            return false;
        }

        if (!is_file($path)) {
            $previousUmask = umask(self::UMASK);
            try {
                if (@touch($path) === false) {
                    return false;
                }
            } finally {
                umask($previousUmask);
            }
        }

        return @chmod($path, self::FILE_MODE);
    }

    /** Creates a group-readable directory if it is missing. */
    public static function ensure(string $directory): bool
    {
        return is_dir($directory) || @mkdir($directory, self::DIRECTORY_MODE, true) || is_dir($directory);
    }

    private static function protect(string $directory): bool
    {
        $files = [
            '.htaccess' => self::HTACCESS,
            'index.html' => self::INDEX_HTML,
        ];

        foreach ($files as $name => $contents) {
            $file = $directory . DIRECTORY_SEPARATOR . $name;
            if (!is_file($file) && @file_put_contents($file, $contents, LOCK_EX) === false) {
                return false;
            }
        }

        return true;
    }
}
