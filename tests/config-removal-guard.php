<?php

function __($message, $domain) { return $message; }

class Stephino_Rpg_Config_Item_Single {
    private $id;
    public $name;

    public function __construct($id, $name = '') { $this->id = $id; $this->name = $name; }
    public function getId() { return $this->id; }
    public function setName($name) { $this->name = $name; }
}

class Stephino_Rpg_Config_Item_Collection {
    private $items;

    public function __construct($items) { $this->items = $items; }
    public function getAll() { return $this->items; }
    public function getById($id) { return isset($this->items[$id]) ? $this->items[$id] : null; }
    public function add($data, $id) { return $this->items[$id] = new Stephino_Rpg_Config_Item_Single($id); }
    public function delete($id) { unset($this->items[$id]); }
}

class Stephino_Rpg_Config_Core { const KEY = 'core'; }
class Stephino_Rpg_Config_Buildings { const KEY = 'buildings'; }
class Stephino_Rpg_Config_Ships { const KEY = 'ships'; }
class Stephino_Rpg_Theme {
    const THEME_DEFAULT = 'default';
    const FILE_CONFIG = 'config.json';
    public function getThemeSlug() { return self::THEME_DEFAULT; }
}
class Stephino_Rpg_Utils_Themes {
    public static function getActive() { return new Stephino_Rpg_Theme(); }
    public static function getPath($slug, $path) { return dirname(__DIR__) . '/themes/default/' . $path; }
}
class Stephino_Rpg_Utils_Lingo {
    const LANG_EN = 'en_US';
    const ALLOWED_LANGS = array(self::LANG_EN => 'English');
}
class Stephino_Rpg {
    public static function get() { return new self(); }
    public function isPro() { return true; }
}
class Stephino_Rpg_Pro_Config {
    public static $resetCalled = false;
    public static function get() { return new self(); }
    public function reset(&$data) { self::$resetCalled = true; }
    public function validateChanges($data) {}
}

require dirname(__DIR__) . '/lib/Stephino/Rpg/Config.php';

$reflection = new ReflectionClass('Stephino_Rpg_Config');
$config = $reflection->newInstanceWithoutConstructor();
$core = new Stephino_Rpg_Config_Item_Single(null, 'original');
$buildings = new Stephino_Rpg_Config_Item_Collection(array(
    1 => new Stephino_Rpg_Config_Item_Single(1, 'one'),
    999 => new Stephino_Rpg_Config_Item_Single(999, 'custom'),
));
$ships = new Stephino_Rpg_Config_Item_Collection(array(
    1 => new Stephino_Rpg_Config_Item_Single(1, 'ship'),
));
$data = $reflection->getProperty('_data');
$data->setAccessible(true);
$data->setValue($config, array('core' => $core, 'buildings' => $buildings, 'ships' => $ships));
$instance = $reflection->getProperty('_instance');
$instance->setAccessible(true);
$instance->setValue(null, $config);
$locale = $reflection->getProperty('_locale');
$locale->setAccessible(true);
$locale->setValue(null, 'en_US');

function expectRemovalBlocked($callback) {
    try {
        $callback();
    } catch (Exception $exception) {
        if (false !== strpos($exception->getMessage(), 'object removal is currently disabled')) {
            return;
        }
        throw $exception;
    }
    throw new Exception('Expected configuration removal to be blocked');
}

expectRemovalBlocked(function() {
    Stephino_Rpg_Config::set(array(
        'core' => array('name' => 'changed'),
        'buildings' => array(1 => array('name' => 'changed')),
    ));
});
if ('original' !== $core->name || 'one' !== $buildings->getById(1)->name || null === $buildings->getById(999)) {
    throw new Exception('Rejected changes mutated the configuration');
}

Stephino_Rpg_Config::set(array(
    'buildings' => array(
        1 => array('name' => 'changed'),
        999 => array('name' => 'custom'),
        1000 => array('name' => 'new'),
    ),
));
if ('changed' !== $buildings->getById(1)->name || 'new' !== $buildings->getById(1000)->name) {
    throw new Exception('Changes without removals should be allowed');
}

expectRemovalBlocked(function() {
    Stephino_Rpg_Config::assertNoRemovals(array('buildings' => array(1 => array(), 999 => array(), 1000 => array())), true);
});
expectRemovalBlocked(function() { Stephino_Rpg_Config::reset(); });
if (Stephino_Rpg_Pro_Config::$resetCalled) {
    throw new Exception('Reset ran after a removal was rejected');
}

echo "Configuration removal guard checks passed.\n";
