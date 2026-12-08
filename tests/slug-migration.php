<?php

define('STEPHINO_RPG_ROOT', dirname(__DIR__));

$GLOBALS['actions'] = array();
$GLOBALS['filters'] = array();
$GLOBALS['shortcodes'] = array();
$GLOBALS['blocks'] = array();
$GLOBALS['routes'] = array();

function add_action($name, $callback, $priority = 10, $accepted = 1) {
    $GLOBALS['actions'][$name][] = $callback;
}
function add_filter($name, $callback, $priority = 10, $accepted = 1) {
    $GLOBALS['filters'][$name][] = $callback;
}
function determine_locale() {
    $locale = 'en_US';
    foreach (isset($GLOBALS['filters']['pre_determine_locale']) ? $GLOBALS['filters']['pre_determine_locale'] : array() as $callback) {
        $locale = $callback();
    }
    return $locale;
}
function plugin_basename($file) { return 'renamed-plugin/' . basename($file); }
function plugins_url($path, $file) { return 'https://example.test/plugins/renamed-plugin' . $path; }
function load_plugin_textdomain($domain, $deprecated, $path) {
    $GLOBALS['translation_path'][$domain] = $path;
}
function load_textdomain($domain, $file, $locale = null) {
    $GLOBALS['legacy_catalog'] = array($domain, $file, $locale);
    return is_file($file);
}
function register_deactivation_hook($file, $callback) { $GLOBALS['deactivation_file'] = $file; }
function wp_register_script($handle, $src, $deps, $version = false) { $GLOBALS['scripts'][$handle] = $version; }
function wp_set_script_translations($handle, $domain) { $GLOBALS['script_domain'][$handle] = $domain; }
function register_block_type($name, $settings) { $GLOBALS['blocks'][$name] = $settings; }
function add_shortcode($name, $callback) { $GLOBALS['shortcodes'][$name] = $callback; }
function register_rest_route($namespace, $route, $settings) { $GLOBALS['routes'][$namespace . $route] = $settings; }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function __($message, $domain) { return $message; }
function wp_upload_dir() {
    return array('basedir' => '/existing/uploads', 'baseurl' => 'https://example.test/uploads');
}
function add_query_arg($key, $value) {
    return 'admin.php?' . http_build_query(array_merge($_GET, array($key => $value)));
}
class TestRedirect extends Exception {}
function wp_safe_redirect($url) { throw new TestRedirect($url); }
class WP_REST_Controller { protected $namespace; }
class WP_REST_Server {
    const READABLE = 'GET';
    const CREATABLE = 'POST';
}
class Stephino_Rpg_Cache_User {
    public static function get() { return new self(); }
    public function isGameAdmin() { return true; }
}

require STEPHINO_RPG_ROOT . '/lib/Stephino/Rpg/Autoloader.php';
Stephino_Rpg_Autoloader::get();

function check($condition, $message) {
    if (!$condition) {
        throw new Exception($message);
    }
}

$reflection = new ReflectionClass('Stephino_Rpg_WordPress');
$wordpress = $reflection->newInstanceWithoutConstructor();
foreach (array('_registerPages', '_registerWidgets', '_registerHooks') as $methodName) {
    $method = $reflection->getMethod($methodName);
    $method->setAccessible(true);
    $method->invoke($wordpress);
}

foreach (array('stephino-rpg', 'stephino-rpg-dashboard', 'wp-rpg-themes', 'unrelated-page') as $page) {
    $_GET = array('page' => $page, 'keep' => '1');
    $expected = str_replace('stephino-rpg', 'wp-rpg', $page);
    check($expected === Stephino_Rpg_Utils_Sanitizer::getPage(), 'Page slug normalization failed');
    try {
        $GLOBALS['actions']['admin_init'][0]();
        check(0 !== strpos($page, 'stephino-rpg'), 'Legacy bookmark was not redirected');
    } catch (TestRedirect $redirect) {
        check('admin.php?page=' . $expected . '&keep=1' === $redirect->getMessage(), 'Bookmark redirect lost query parameters');
    }
}
$_GET = array();
check(null === Stephino_Rpg_Utils_Sanitizer::getPage(), 'Missing page should stay null');

check(isset($GLOBALS['filters']['plugin_action_links_renamed-plugin/wp-rpg.php']), 'Action links use an assumed installation directory');
check(STEPHINO_RPG_ROOT . '/wp-rpg.php' === $GLOBALS['deactivation_file'], 'Deactivation hook uses the wrong entry file');

$GLOBALS['actions']['plugins_loaded'][0]();
check('renamed-plugin/languages' === $GLOBALS['translation_path']['wp-rpg'], 'Translations use an assumed installation directory');
foreach (array('fr_FR', 'de_DE') as $locale) {
    $GLOBALS['l10n'] = array('wp-rpg' => new stdClass(), 'stephino-rpg' => new stdClass());
    Stephino_Rpg_Utils_Lingo::setLocale($locale);
    check(!isset($GLOBALS['l10n']['wp-rpg']) && !isset($GLOBALS['l10n']['stephino-rpg']), 'Locale switch retained stale domains');
    check(array('stephino-rpg', STEPHINO_RPG_ROOT . '/languages/wp-rpg-' . $locale . '.mo', $locale)
        === $GLOBALS['legacy_catalog'], 'Legacy companion translations did not follow the game locale');
    check(is_file($GLOBALS['legacy_catalog'][1]), 'Legacy translation alias points to a missing catalog');
}

$GLOBALS['actions']['init'][0]();
check(isset($GLOBALS['shortcodes']['wp-rpg'], $GLOBALS['shortcodes']['stephino-rpg']), 'Shortcode compatibility was lost');
check($GLOBALS['shortcodes']['wp-rpg'] === $GLOBALS['shortcodes']['stephino-rpg'], 'Shortcodes use different renderers');
check(false !== strpos($GLOBALS['shortcodes']['wp-rpg'](), 'admin-ajax.php?action=stephino_rpg'), 'Embed changed its existing AJAX protocol');
check(isset($GLOBALS['blocks']['wp-rpg/game'], $GLOBALS['blocks']['stephino-rpg/game']), 'Saved block compatibility was lost');
check($GLOBALS['blocks']['wp-rpg/game']['render_callback'] === $GLOBALS['blocks']['stephino-rpg/game']['render_callback'],
    'Blocks use different renderers');
check('wp-rpg' === $GLOBALS['script_domain']['gutenberg-wp-rpg']
    && false !== $GLOBALS['scripts']['gutenberg-wp-rpg'], 'Block script domain or cache version was not migrated');
check('https://example.test/wp-admin/admin.php?page=wp-rpg' === Stephino_Rpg_Utils_Media::getAdminUrl(false, false),
    'New links still use the legacy admin slug');

(new Stephino_Rpg_WordPress_RestApi())->register_routes();
foreach (array('/version', '/auth') as $route) {
    check(isset($GLOBALS['routes']['wp-rpg/v1' . $route], $GLOBALS['routes']['stephino-rpg/v1' . $route]),
        'Legacy REST clients lost their endpoint');
    $current = $GLOBALS['routes']['wp-rpg/v1' . $route];
    $legacy = $GLOBALS['routes']['stephino-rpg/v1' . $route];
    check($current['methods'] === $legacy['methods'] && $current['permission_callback'] === $legacy['permission_callback'],
        'REST aliases changed methods or permissions');
}

check('/existing/uploads/stephino-rpg/themes/custom/img/test.png'
    === Stephino_Rpg_Utils_Themes::getPath('custom', 'img/test.png'), 'Existing uploaded theme path changed');
$db = (new ReflectionClass('Stephino_Rpg_Db'))->newInstanceWithoutConstructor();
$sentries = new Stephino_Rpg_Db_Model_Sentries($db);
$sentryPath = new ReflectionProperty($sentries, '_sentryPath');
$sentryPath->setAccessible(true);
check('/existing/uploads/stephino-rpg/sentries' === $sentryPath->getValue($sentries), 'Existing sentry storage path changed');

$themes = new ReflectionProperty('Stephino_Rpg_Utils_Themes', '_installed');
$themes->setAccessible(true);
$themes->setValue(null, array('known' => new stdClass()));
foreach (array('wp-rpg-theme-known.zip', 'stephino-rpg-theme-known.zip', 'invalid-theme-known.zip') as $filename) {
    $_FILES = array('file' => array('name' => $filename, 'tmp_name' => __FILE__));
    try {
        Stephino_Rpg_Renderer_Ajax_Admin::ajaxAdminThemeImport();
        throw new Exception('Import should stop before extraction');
    } catch (Exception $exception) {
        $expected = 'invalid-theme-known.zip' === $filename ? 'Invalid theme archive' : 'Theme already exists';
        check($expected === $exception->getMessage(), 'Theme archive naming compatibility failed');
    }
}

echo "Slug migration compatibility checks passed.\n";
