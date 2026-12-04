<?php

function __($message, $domain) { return $message; }

class Stephino_Rpg {
    const FOLDER_SENTRIES = 'sentries';
    public static function get() { return new self(); }
    public function isPro() { return true; }
}
class Stephino_Rpg_Cache_Game {
    const KEY_THEME = 'theme';
    public static function get() { return new self(); }
    public function read($key, $default) { return $default; }
}
class Stephino_Rpg_Utils_Sanitizer {
    public static function getMediaPath($path) { return $path; }
}
class Stephino_Rpg_Config {
    public static $checked = false;
    public static function assertNoRemovals($data) {
        self::$checked = is_array($data) && isset($data['buildings']);
        throw new Exception('Removal blocked');
    }
}
class Stephino_Rpg_Pro {
    public static $purged = false;
    public static function get() { return new self(); }
    public function purge() { self::$purged = true; }
}
class Stephino_Rpg_Pro_Config {
    public static function get() { return new self(); }
    public function validateChanges($data) {}
}

require dirname(__DIR__) . '/lib/Stephino/Rpg/Theme.php';

$reflection = new ReflectionClass('Stephino_Rpg_Theme');
$theme = $reflection->newInstanceWithoutConstructor();
foreach (array('_themeSlug' => 'custom', '_themePath' => dirname(__DIR__) . '/themes/default') as $name => $value) {
    $property = $reflection->getProperty($name);
    $property->setAccessible(true);
    $property->setValue($theme, $value);
}

try {
    $theme->activate();
    throw new Exception('Theme activation should have been rejected');
} catch (Exception $exception) {
    if ('Removal blocked' !== $exception->getMessage()) {
        throw $exception;
    }
}

if (!Stephino_Rpg_Config::$checked || Stephino_Rpg_Pro::$purged) {
    throw new Exception('Theme activation must validate before purging configuration');
}

echo "Theme removal guard checks passed.\n";
