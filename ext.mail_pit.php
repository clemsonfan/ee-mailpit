<?php

use ExpressionEngine\Service\Addon\Extension;

require_once __DIR__ . '/vendor/autoload.php';

/**
 * ExpressionEngine extension entry point for Mail Pit.
 *
 * EE 7.2+ discovers the extension class and its hook through this file.
 */
class Mail_pit_ext extends Extension
{
    protected $addon_name = 'mail_pit';
}
