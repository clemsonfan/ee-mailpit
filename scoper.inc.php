<?php

use Isolated\Symfony\Component\Finder\Finder;

return [
    // Keep third-party symbols away from ExpressionEngine and other addons.
    'prefix' => 'Jxn\\MailPit\\Scoped',
    'finders' => [
        Finder::create()->files()->in(__DIR__ . '/vendor'),
    ],
];
