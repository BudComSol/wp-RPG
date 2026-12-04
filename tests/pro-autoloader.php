<?php

define('STEPHINO_RPG_ROOT', dirname(__DIR__));
define('STEPHINO_RPG_PRO_ROOT', __DIR__ . '/fixtures/renamed-pro');

require STEPHINO_RPG_ROOT . '/lib/Stephino/Rpg/Autoloader.php';
Stephino_Rpg_Autoloader::get();

if (!class_exists('Stephino_Rpg_Pro_AutoloadProbe')) {
    fwrite(STDERR, "Could not load a class from the companion plugin directory.\n");
    exit(1);
}

if (!class_exists('Stephino_Rpg')) {
    fwrite(STDERR, "Could not load a class from the base plugin directory.\n");
    exit(1);
}

echo "Companion autoloader checks passed.\n";
