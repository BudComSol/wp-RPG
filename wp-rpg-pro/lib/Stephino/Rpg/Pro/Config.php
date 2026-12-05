<?php

class Stephino_Rpg_Pro_Config {
    protected static $_instance = null;

    public static function get() {
        if (null === self::$_instance) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    protected function _read() {
        $state = get_option(Stephino_Rpg_Pro::OPTION_CONFIG, array());
        if (!is_array($state)
            || (array_key_exists('config', $state) && !is_array($state['config']))
            || (array_key_exists('labels', $state) && !is_array($state['labels']))) {
            throw new Exception(__('Invalid stored PRO configuration', 'stephino-rpg'));
        }
        return $state;
    }

    protected function _write($state) {
        if ($state !== get_option(Stephino_Rpg_Pro::OPTION_CONFIG, array())
            && !update_option(Stephino_Rpg_Pro::OPTION_CONFIG, $state, false)) {
            throw new Exception(__('Could not save the PRO configuration', 'stephino-rpg'));
        }
    }

    protected function _base($state) {
        if (isset($state['config'])) {
            if (!is_array($state['config'])) {
                throw new Exception(__('Invalid stored PRO configuration', 'stephino-rpg'));
            }
            return $state['config'];
        }
        $path = Stephino_Rpg_Utils_Themes::getPath(
            Stephino_Rpg_Utils_Themes::getActive()->getThemeSlug(),
            Stephino_Rpg_Theme::FILE_CONFIG
        );
        if (!is_readable($path) || !is_array($data = json_decode(file_get_contents($path), true))) {
            throw new Exception(__('Could not read the theme configuration', 'stephino-rpg'));
        }
        return $data;
    }

    public function init(&$data) {
        $state = $this->_read();
        $base = $this->_base($state);
        $this->_validate($base);
        $lang = Stephino_Rpg_Config::lang();
        $labels = isset($state['labels'][$lang]) ? $state['labels'][$lang] : null;
        if (null !== $labels && !is_array($labels)) {
            throw new Exception(__('Invalid stored configuration translations', 'stephino-rpg'));
        }
        $this->_hydrate($data, Stephino_Rpg_Config::i18n(
            Stephino_Rpg_Utils_Themes::getActive()->getThemeSlug(), $base, $labels
        ));
    }

    protected function _hydrate(&$data, $values) {
        $data = array();
        foreach (Stephino_Rpg_Config::CONFIG_ITEMS as $class) {
            $key = $class::key();
            $data[$key] = new $class(isset($values[$key]) ? $values[$key] : array());
        }
    }

    /**
     * Validate the effective configuration before setters can discard invalid references.
     */
    public function validateChanges($changes) {
        $current = json_decode(Stephino_Rpg_Config::export(), true);
        if (!is_array($changes)) {
            throw new Exception(__('Invalid configuration object', 'stephino-rpg'));
        }
        foreach ($changes as $key => $values) {
            if (!isset($current[$key]) || !is_array($values)) {
                throw new Exception(__('Invalid configuration object', 'stephino-rpg'));
            }
            if ('core' === $key) {
                $current[$key] = array_replace($current[$key], $values);
            } else {
                $items = array();
                foreach ($values as $id => $item) {
                    if (!is_array($item)) {
                        throw new Exception(__('Invalid configuration object', 'stephino-rpg'));
                    }
                    $items[$id] = array_replace(isset($current[$key][$id]) ? $current[$key][$id] : array(), $item);
                }
                $current[$key] = $items;
            }
        }
        $this->_validate($current);
    }

    protected function _validate($values) {
        $allowed = array();
        foreach (Stephino_Rpg_Config::CONFIG_ITEMS as $class) {
            $allowed[] = $class::key();
        }
        if (count(array_diff(array_keys($values), $allowed))) {
            throw new Exception(__('Invalid configuration collection', 'stephino-rpg'));
        }
        foreach (Stephino_Rpg_Config::CONFIG_ITEMS as $class) {
            $key = $class::key();
            if (!isset($values[$key]) || !is_array($values[$key])) {
                throw new Exception(sprintf(__('Configuration collection %s is missing or invalid', 'stephino-rpg'), $key));
            }
            $single = is_subclass_of($class, 'Stephino_Rpg_Config_Item_Collection') ? $class::SINGLE_CLASS : $class;
            $items = $single === $class ? array($values[$key]) : $values[$key];
            foreach ($items as $id => $item) {
                if (!is_array($item) || ($single !== $class && (!ctype_digit((string) $id) || (int) $id < 1))) {
                    throw new Exception(__('Invalid configuration object ID or data', 'stephino-rpg'));
                }
                foreach ($item as $field => $value) {
                    if (!is_string($field) || (!is_scalar($value) && null !== $value && !is_array($value))) {
                        throw new Exception(__('Invalid configuration field', 'stephino-rpg'));
                    }
                    // Setters accept only scalars except for reference lists and languages.
                    $getter = 'get' . ucfirst($field);
                    if ('id' === $field || !method_exists($single, $getter)) {
                        continue;
                    }
                    $method = new ReflectionMethod($single, $getter);
                    $comment = $method->getDocComment();
                    if (preg_match('/@return\s+(Stephino_Rpg_Config_\w+)(\[\])?/', $comment, $match)
                        && is_subclass_of($match[1], 'Stephino_Rpg_Config_Item_Single')
                        && strlen($collection = constant($match[1] . '::COLLECTION_CLASS'))) {
                        $target = $collection::KEY;
                        $ids = isset($match[2]) && '[]' === $match[2]
                            ? (null === $value ? array() : $value)
                            : array($value);
                        if (!is_array($ids)) {
                            throw new Exception(__('Invalid configuration reference list', 'stephino-rpg'));
                        }
                        foreach ($ids as $ref) {
                            if (null !== $ref && (
                                (!is_int($ref) && !is_string($ref))
                                || !ctype_digit((string) $ref)
                                || !isset($values[$target][$ref])
                            )) {
                                throw new Exception(sprintf(
                                    __('Invalid configuration reference in %1$s.%2$s: %3$s', 'stephino-rpg'),
                                    $key, $field, $target
                                ));
                            }
                        }
                    } elseif (is_array($value) && 'languages' !== $field) {
                        throw new Exception(__('Invalid configuration field type', 'stephino-rpg'));
                    }
                }
            }
        }
    }

    protected function _retain($before, $after) {
        foreach ($before as $key => $items) {
            if ('core' === $key) {
                continue;
            }
            foreach (array_keys($items) as $id) {
                if (!isset($after[$key][$id])) {
                    throw new Exception(__('Configuration object removal is disabled to protect game data', 'stephino-rpg'));
                }
            }
        }
    }

    protected function _labels($values) {
        $stephino_rpg_i18n = array();
        require STEPHINO_RPG_ROOT . '/themes/default/i18n.php';
        $result = array();
        foreach ($stephino_rpg_i18n as $path => $default) {
            $value = $values;
            foreach (explode('.', $path) as $part) {
                $value = is_array($value) && array_key_exists($part, $value) ? $value[$part] : null;
            }
            if (is_string($value)) {
                $result[$path] = $value;
            }
        }
        return $result;
    }

    public function save($validateOnly = false, $store = false) {
        if (!Stephino_Rpg_Cache_User::get()->isGameAdmin()) {
            throw new Exception(__('Permission denied', 'stephino-rpg'));
        }
        $state = $this->_read();
        $previousState = $state;
        $base = $this->_base($state);
        $this->_validate($base);
        $values = json_decode(Stephino_Rpg_Config::export(), true);
        $this->_validate($values);
        $this->_retain($base, $values);
        if ($validateOnly) {
            return;
        }
        $lang = Stephino_Rpg_Config::lang();
        if (null === $lang) {
            $state['config'] = $values;
        } else {
            $state['labels'][$lang] = $this->_labels($values);
        }
        $theme = Stephino_Rpg_Utils_Themes::getActive();
        if ($store && null === $lang) {
            $theme->checkResources();
        }
        $this->_write($state);
        try {
            if ($store && false === $theme->store($lang, null === $lang ? array() : $state['labels'][$lang])) {
                throw new Exception(__('Could not store the theme configuration', 'stephino-rpg'));
            }
        } catch (Exception $exception) {
            $this->_write($previousState);
            throw $exception;
        }
        Stephino_Rpg_Cache_Game::get()->write(Stephino_Rpg_Cache_Game::KEY_MEDIA_CHANGED, microtime(true));
    }

    public function activate(Stephino_Rpg_Theme $theme, $values) {
        if (!Stephino_Rpg_Cache_User::get()->isGameAdmin()) {
            throw new Exception(__('Permission denied', 'stephino-rpg'));
        }
        Stephino_Rpg_Config::assertNoRemovals($values, true);
        $this->_validate($values);
        $state = array('config' => $values, 'labels' => array());
        if (!$theme->isDefault()) {
            foreach (array_keys(Stephino_Rpg_Utils_Lingo::ALLOWED_LANGS) as $locale) {
                if (Stephino_Rpg_Utils_Lingo::LANG_EN === $locale) {
                    continue;
                }
                $lang = preg_replace('/_.*/', '', $locale);
                $path = $theme->getFilePath(Stephino_Rpg_Theme::FOLDER_I18N . '/config_' . $lang . '.json');
                if (is_file($path)) {
                    $labels = json_decode(file_get_contents($path), true);
                    if (!is_array($labels) || count(array_filter($labels, 'is_string')) !== count($labels)) {
                        throw new Exception(__('Invalid theme translations', 'stephino-rpg'));
                    }
                    $state['labels'][$lang] = $labels;
                }
            }
        }
        $this->_write($state);
        Stephino_Rpg_Utils_Themes::setActive($theme->getThemeSlug());
        Stephino_Rpg_Config::reload();
        Stephino_Rpg_Cache_Game::get()->write(Stephino_Rpg_Cache_Game::KEY_MEDIA_CHANGED, microtime(true));
    }

    public function reset(&$data) {
        if (!Stephino_Rpg_Cache_User::get()->isGameAdmin()) {
            throw new Exception(__('Permission denied', 'stephino-rpg'));
        }
        if (null !== Stephino_Rpg_Config::lang() || !Stephino_Rpg_Utils_Themes::getActive()->isDefault()) {
            throw new Exception(__('You can only reset the default theme in English', 'stephino-rpg'));
        }
        $defaults = Stephino_Rpg_Config::i18n(Stephino_Rpg_Theme::THEME_DEFAULT);
        $this->_validate($defaults);
        $this->_retain(json_decode(Stephino_Rpg_Config::export(), true), $defaults);
        $this->_write(array('config' => $defaults));
        $this->_hydrate($data, $defaults);
        Stephino_Rpg_Cache_Game::get()->write(Stephino_Rpg_Cache_Game::KEY_MEDIA_CHANGED, microtime(true));
    }
}
