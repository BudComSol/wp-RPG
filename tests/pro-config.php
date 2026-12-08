<?php

define('ABSPATH', __DIR__ . '/');
define('STEPHINO_RPG_ROOT', dirname(__DIR__));
require __DIR__ . '/pro-plugin-path.php';
define('STEPHINO_RPG_PRO_ROOT', getProPluginPath());

function __($message, $domain) { return $message; }
function get_option($key, $default = false) { return isset($GLOBALS['options'][$key]) ? $GLOBALS['options'][$key] : $default; }
function update_option($key, $value, $autoload = null) {
    if (!empty($GLOBALS['fail_save'])) { return false; }
    $GLOBALS['options'][$key] = $value;
    return true;
}
function delete_option($key) { unset($GLOBALS['options'][$key]); return true; }
function wp_upload_dir() {
    return array(
        'basedir' => isset($GLOBALS['upload_dir']) ? $GLOBALS['upload_dir'] : __DIR__ . '/fixtures',
        'baseurl' => 'https://example.test/uploads',
    );
}
function wp_unslash($value) { return $value; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function plugins_url($path, $file) {
    $GLOBALS['last_plugins_url_file'] = $file;
    return 'https://example.test/plugins/' . basename(dirname($file)) . $path;
}
function is_ssl() { return true; }
function add_filter($name, $callback) {}
function load_plugin_textdomain($domain, $deprecated, $path) {}
function plugin_basename($file) { return basename(dirname($file)) . '/' . basename($file); }
function determine_locale() { return 'en_US'; }
function load_textdomain($domain, $file, $locale = null) {}
function get_bloginfo($key) { return 'url' === $key ? 'https://example.test' : 'Test site'; }

class Stephino_Rpg_WordPress { public static function init() {} }
class Stephino_Rpg_Utils_Sanitizer {
    public static function isAjax() { return false; }
    public static function getPage() { return ''; }
    public static function getMediaPath($path) { return null === $path ? '' : trim($path, '/'); }
}
class Stephino_Rpg_Cache_User {
    public static $admin = true;
    public static function get() { return new self(); }
    public function isGameAdmin() { return self::$admin; }
}

require STEPHINO_RPG_ROOT . '/lib/Stephino/Rpg/Autoloader.php';
Stephino_Rpg_Autoloader::get();

function check($condition, $message) {
    if (!$condition) { throw new Exception($message); }
}
function fails($callback, $message) {
    try { $callback(); } catch (Exception $exception) {
        check(false !== strpos($exception->getMessage(), $message), $exception->getMessage());
        return;
    }
    throw new Exception('Expected failure: ' . $message);
}
function reloadConfig($locale = 'en_US') {
    $reflection = new ReflectionClass('Stephino_Rpg_Config');
    $instance = $reflection->getProperty('_instance');
    $instance->setAccessible(true);
    $instance->setValue(null, null);
    Stephino_Rpg_Config::lang(false, $locale);
    return Stephino_Rpg_Config::get();
}

check(Stephino_Rpg::get()->isPro(), 'Companion was not detected');
check('https://example.test/plugins/' . basename(STEPHINO_RPG_PRO_ROOT) === Stephino_Rpg_Utils_Media::getPluginsUrl(true)
    && STEPHINO_RPG_PRO_ROOT . '/wp-rpg-pro.php' === $GLOBALS['last_plugins_url_file'],
    'PRO plugin URL did not resolve from the renamed companion directory');
$config = reloadConfig();
check(15 === count($config->buildings()->getAll()), 'Default configuration did not load');
check(is_file(Stephino_Rpg_Utils_Themes::getActive()->getFilePath('img/ui/512.png')), 'Default assets no longer resolve');

Stephino_Rpg_Config::set(array('core' => array('name' => 'My game', 'payPalClientSecret' => 'private-test-value')));
Stephino_Rpg_Config::save();
check('My game' === reloadConfig()->core()->getName(), 'Changes were not persisted');
Stephino_Rpg_Config::save();
check('private-test-value' === Stephino_Rpg_Config::get()->core()->getPayPalClientSecret(), 'Sensitive values were not persisted');
check(false === strpos(Stephino_Rpg_Config::export(true), 'private-test-value'), 'Public export contains secrets');

$before = Stephino_Rpg_Config::export();
fails(function() {
    Stephino_Rpg_Config::set(array('core' => array('name' => 'bad', 'mainBuilding' => 99999)));
}, 'Invalid configuration reference');
check($before === Stephino_Rpg_Config::export(), 'Invalid changes modified configuration');
fails(function() { Stephino_Rpg_Config::set(array('buildings' => array())); }, 'Cannot remove configuration object');
fails(function() { Stephino_Rpg_Config::set(array('core' => array('name' => array('bad')))); }, 'Invalid configuration field type');

reloadConfig('fr_FR');
Stephino_Rpg_Config::set(array('core' => array('description' => 'Une description', 'initialUserResourceGem' => 99999)));
Stephino_Rpg_Config::save();
check('Une description' === reloadConfig('fr_FR')->core()->getDescription(), 'Translation was not persisted');
check(99999 !== reloadConfig()->core()->getInitialUserResourceGem(), 'Translation save changed game mechanics');
check('My game' === Stephino_Rpg_Config::get()->core()->getName(), 'Translation overwrote the base configuration');

Stephino_Rpg_Cache_User::$admin = false;
fails(function() { Stephino_Rpg_Config::save(); }, 'Permission denied');
Stephino_Rpg_Cache_User::$admin = true;
$GLOBALS['fail_save'] = true;
Stephino_Rpg_Config::set(array('core' => array('name' => 'write failure')));
fails(function() { Stephino_Rpg_Config::save(); }, 'Could not save');
$GLOBALS['fail_save'] = false;
check('My game' === reloadConfig()->core()->getName(), 'Failed write changed persisted state');

Stephino_Rpg_Config::reset();
check('My game' !== reloadConfig()->core()->getName(), 'Reset did not restore defaults');
check('Une description' !== reloadConfig('fr_FR')->core()->getDescription(), 'Reset did not remove translations');
reloadConfig();
$buildings = json_decode(Stephino_Rpg_Config::export(), true)['buildings'];
$buildings[999] = $buildings[1];
Stephino_Rpg_Config::set(array('buildings' => $buildings));
Stephino_Rpg_Config::save();
check(null !== reloadConfig()->buildings()->getById(999), 'Added object was not persisted');
fails(function() { Stephino_Rpg_Config::reset(); }, 'Cannot remove configuration object');
$config = Stephino_Rpg_Config::get();
$config->buildings()->delete(999);
fails(function() { Stephino_Rpg_Config::save(); }, 'removal is disabled');
check(null !== reloadConfig()->buildings()->getById(999), 'Direct deletion was persisted');

Stephino_Rpg_Pro::get()->purge();
check(15 === count(reloadConfig()->buildings()->getAll()), 'Purge did not restore default configuration');

class TestFilesystem {
    public $failWrite = false;
    public function find_folder($path) { return $path; }
    public function is_dir($path) { return is_dir($path); }
    public function is_file($path) { return is_file($path); }
    public function mkdir($path) { return mkdir($path); }
    public function copy($from, $to) { return copy($from, $to); }
    public function get_contents($path) { return file_get_contents($path); }
    public function put_contents($path, $value) {
        return !$this->failWrite && false !== file_put_contents($path, $value);
    }
    public function delete($path) { return unlink($path); }
    public function dirlist($path, $includeHidden = true) {
        if (!is_dir($path)) { return false; }
        $result = array();
        foreach (array_diff(scandir($path), array('.', '..')) as $name) {
            $result[$name] = array('name' => $name, 'type' => is_dir($path . '/' . $name) ? 'd' : 'f');
        }
        return $result;
    }
}
$GLOBALS['wp_filesystem'] = new TestFilesystem();
$GLOBALS['upload_dir'] = sys_get_temp_dir() . '/wp-rpg-pro-test-' . bin2hex(random_bytes(6));
mkdir($GLOBALS['upload_dir']);

function refreshThemes() {
    $reflection = new ReflectionClass('Stephino_Rpg_Utils_Themes');
    $property = $reflection->getProperty('_installed');
    $property->setAccessible(true);
    $property->setValue(null, array());
}

try {
    check(Stephino_Rpg_Utils_Themes::getActive()->duplicate('Test Theme'), 'Could not duplicate the default PRO theme');
    refreshThemes();
    $theme = Stephino_Rpg_Utils_Themes::getTheme('test-theme');
    check(null !== $theme, 'Duplicated theme was not found');
    check(is_file($theme->getFilePath('img/ui/512.png')), 'Duplicate lost default media');
    check(is_file($theme->getFilePath('audio/events.json')), 'Duplicate lost companion media');
    $state = get_option(Stephino_Rpg_Pro::OPTION_CONFIG);
    $GLOBALS['fail_save'] = true;
    fails(function() use ($theme) { $theme->activate(); }, 'Could not save');
    $GLOBALS['fail_save'] = false;
    check(get_option(Stephino_Rpg_Pro::OPTION_CONFIG) === $state
        && Stephino_Rpg_Utils_Themes::getActive()->isDefault(), 'Failed activation changed saved configuration or active theme');

    $theme->activate();
    check('test-theme' === Stephino_Rpg_Utils_Themes::getActive()->getThemeSlug(), 'Theme was not activated');
    Stephino_Rpg_Config::set(array('core' => array('payPalClientSecret' => 'private-test-value')));
    $buildings = json_decode(Stephino_Rpg_Config::export(), true)['buildings'];
    $buildings[999] = $buildings[1];
    Stephino_Rpg_Config::set(array('buildings' => $buildings));
    Stephino_Rpg_Config::save(true);
    check(is_file($theme->getFilePath('img/story/buildings/999/512.png')), 'New object did not receive placeholder media');
    check(is_file($theme->getFilePath('img/story/buildings/2/512.png')), 'Resource reconciliation removed existing media');
    $portable = file_get_contents($theme->getFilePath('config.json'));
    check(false === strpos($portable, 'private-test-value'), 'Portable theme contains sensitive fields');
    check(isset(json_decode($portable, true)['buildings'][999]), 'Portable theme configuration was not saved');

    reloadConfig('fr_FR');
    Stephino_Rpg_Config::set(array('core' => array('description' => 'Theme translation')));
    Stephino_Rpg_Config::save(true);
    $labels = json_decode(file_get_contents($theme->getFilePath('i18n/config_fr.json')), true);
    check('Theme translation' === $labels['core.description'], 'Portable translations were not saved');
    $GLOBALS['wp_filesystem']->failWrite = true;
    Stephino_Rpg_Config::set(array('core' => array('description' => 'Failed translation')));
    fails(function() { Stephino_Rpg_Config::save(true); }, 'Could not store');
    $GLOBALS['wp_filesystem']->failWrite = false;
    check('Theme translation' === reloadConfig('fr_FR')->core()->getDescription(), 'Failed theme write changed stored translation');
    fails(function() { Stephino_Rpg_Utils_Themes::getTheme('default')->activate(); }, 'Cannot remove configuration object');
} finally {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($GLOBALS['upload_dir'], FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($GLOBALS['upload_dir']);
}
echo "PRO configuration checks passed.\n";
