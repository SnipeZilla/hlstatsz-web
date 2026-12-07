<?php
/*
HLstatsZ - Real-time player and clan rankings and statistics
Originally HLstatsX Community Edition by Nicholas Hastings (2008–20XX)
Based on ELstatsNEO by Malte Bayer, HLstatsX by Tobias Oetzel, and HLstats by Simon Garner

HLstats > HLstatsX > HLstatsX:CE > HLStatsZ
HLstatsZ continues a long lineage of open-source server stats tools for Half-Life and Source games.
This version is released under the GNU General Public License v2 or later.

For current support and updates:
   https://snipezilla.com
   https://github.com/SnipeZilla
   https://forums.alliedmods.net/forumdisplay.php?f=156
*/
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

/*
 * Plugins of the website.
 *
 * A plugin is a folder in plugins/hlstatsz/, named after the address of its page: plugins/hlstatsz/training is
 * hlstats.php?mode=training. Its plugin.json says who it is; the rest is found by its name, and all of it is optional:
 *   page.php      its page, between the header and the footer of the site
 *   actions.php   run before the page starts: forms, redirects
 *   subnav.php    the links under the top menu on its page: returns array(array(label, url, active), ...), a row
 *                 array(label, array(array(label, url, active), ...)) being a menu of those links (pluginLinks())
 *   search.php    the search field of the header on its page: what it finds there instead of players (pluginSearch())
 *   games.php     the games its page is about, a plugin about one game ("game": true): returns their codes, and its
 *                 link is in the Hub menu of those games only (pluginForGame()). Without it, every game.
 *   admin.php     its settings, in the admin panel (Plugins)
 *   update.php    its tables: returns the changes to the database by number, each made once
 *   uninstall.php what an uninstall does besides taking its tables and settings away (pluginUninstall())
 *   player.php    its part of the page of a player (his General tab): a few lines in Statistics Summary, or a card of
 *                 its own, where the admin puts it (pluginPlayerParts())
 *   standing.php  a chip under the name of a player on his page, next to his karma: an active ban, say
 *                 (pluginStandings())
 *   mapinfo.php   its part of the page of a map: a card of its own under the card of the map, with its own HTML (a
 *                 heatmap, say) (pluginMapParts())
 *   databases.php its external databases, the ones it uses besides HLstatsZ's on its MySQL server: Tools > Backup
 *                 and Fix encoding take them in, an uninstall says it keeps them (pluginDatabasesOf())
 *   style.css     loaded on its page, in the admin panel, and on the page of a player or of a map while its part is
 *                 there
 *   script.js     loaded at the end of its page
 *   lang/us.json  its strings, and lang/<code>.json for the other languages: t('training.title')
 *   awards/       the icons of its awards, by their code (awards/kast_mvp.png): on the award pages of every game that
 *                 has none of its own for that award, the plugin on or off (awardIcon() in functions.php)
 *   ribbons/      the pictures of its ribbons, by the name the daemon side gave each (ribbons/kast_mvp_25.png): the
 *                 same, for the games that have none of that name (ribbonIcon() in functions.php)
 *
 * A plugin is off until an admin switches it on (Admin > Plugins). On, its page is served, and its link is in the top
 * menu if the admin wants it there, at the position he gives it (STATS is always first, then the links of the plugins
 * and the site's own links by their positions: topMenu()). A plugin whose page is about one game (plugin.json:
 * "game": true) is among the pages of each game instead: its link is in their Hub menu (next to Sections), and its page has the
 * links of the game.
 *   - No plugin, no difference: without a folder in plugins/hlstatsz/ the site does what it always did.
 *   - Off, nothing of a plugin runs. On, its PHP runs on its own page and on its page of the admin panel, its
 *     update.php when an admin switches it on or updates it, its hooks on the page they are on (player.php on the
 *     page of a player) unless the admin took them off it, and its games.php on the pages of a game; the other pages
 *     read its plugin.json and the label of its link, no more.
 *   - What a file of a plugin throws is caught: a message takes the place of its page (nothing takes the place of
 *     a hook), the reason goes to the PHP error log (_error.txt with DEBUG in config.php), and the rest of the site
 *     is not touched.
 *   - PLUGIN_API is the version of what a plugin can count on: files and functions are added to it, never renamed
 *     or taken away.
 *
 * A plugin writes in its own tables, and nowhere else of HLstatsZ. What the site and the daemon keep of each plugin
 * is in two tables of their own, which the plugins do not write themselves:
 *   hlstats_Plugins          a line a plugin, by its name (the mode of its page): state (0 off, 1 on, 2 on and in
 *                            the top menu), webdb (where its update.php is at: pluginDbState()); and what the daemon
 *                            writes of its side of it: dbversion and version (HLZ::db_update()), seen (when it was
 *                            last running) and problem (what keeps it from working, '' when nothing does)
 *   hlstats_Plugin_Settings  its settings: pluginSetting() and pluginSettingSave() here, HLZ::settings() on the
 *                            daemon. Not loaded by the pages that are not the plugin's own, except the page one of
 *                            its hooks is on. And what HLstatsZ keeps there for itself, under names with a dot (the
 *                            names of a plugin's own settings have none): where the admin put its hooks (hook.player)
 *                            and its link in the top menu (menu.order, read on every page), which the site writes,
 *                            and the settings its side on the daemon declares (daemon.settings, which the daemon
 *                            writes: pluginSettingsDeclared()).
 * HLstatsZ's update 94 (updater/94.php) makes them.
 *
 * The guide for plugin authors is plugins/hlstatsz/Readme.md.
 */

const PLUGIN_API  = 1;
const PLUGIN_PATH = './plugins/hlstatsz';


/// What a plugin uses

/**
 * The address of the page of a plugin: pluginLink($plugin, array('view' => 'past')) is hlstats.php?mode=<mode>&view=past.
 * Not escaped: htmlspecialchars() it in HTML.
 */
function pluginLink($plugin, array $params = array())
{
    global $g_options;
    return $g_options['scripturl'] . '?' . http_build_query(array('mode' => $plugin['mode']) + $params);
}

/**
 * The address of the settings of a plugin in the admin panel (its admin.php).
 */
function pluginAdminLink($plugin, array $params = array())
{
    global $g_options;
    return $g_options['scripturl'] . '?' . http_build_query(array('mode' => 'admin', 'task' => 'plugin_' . $plugin['mode']) + $params);
}

/**
 * The address of a file of a plugin for a browser (a picture, a script), renewed when the file changes:
 * pluginUrl($plugin, 'img/logo.png'). '' when the plugin has no such file.
 */
function pluginUrl($plugin, $file)
{
    $path = pluginFile($plugin, $file);
    return $path === null ? '' : substr($path, 2) . '?' . filemtime($path);
}

/**
 * A setting of a plugin: pluginSetting($plugin, 'greeting', 'Hello'). The daemon side of the plugin reads the same
 * ones: HLZ::settings()->{greeting}.
 * A setting that side declares (pluginSettingsDeclared()) needs no default here: it is the one declared until one is
 * saved, and a number is between its least and its most, as HLZ::settings() gives it.
 */
function pluginSetting($plugin, $key, $default = '')
{
    $saved = pluginSettings($plugin)[$key] ?? null;
    $is    = pluginSettingsDeclared($plugin)[$key] ?? null;
    return $is === null ? ($saved ?? $default) : pluginSettingValue($is, $saved);
}

/**
 * The settings the side of a plugin on the daemon declares, in its .plib (HLZ::plugin(settings => ...)): name =>
 * array('type' => 'int' (a whole number), 'number' or 'text', 'default' => ..., and for a number 'min' and 'max').
 * Said once, there, for both sides: the daemon writes the list to the database when it loads the plugin. None before
 * it ever did, and for a plugin that declares none.
 */
function pluginSettingsDeclared($plugin)
{
    static $lists = array();
    $json = (string) (pluginSettings($plugin)['daemon.settings'] ?? '');
    $mode = $plugin['mode'];
    if (!isset($lists[$mode]) || $lists[$mode][0] !== $json) {
        $declared = array();
        $said     = $json !== '' ? json_decode($json, true) : null;
        foreach (is_array($said) ? $said : array() as $key => $is) {
            if (!is_string($key) || !preg_match('/^[a-z0-9_]{1,64}$/', $key) || !is_array($is)) {
                continue;
            }
            $type = $is['type'] ?? '';
            if ($type === 'text' && is_scalar($is['default'] ?? null)) {
                $declared[$key] = array('type' => 'text', 'default' => (string) $is['default']);
            } elseif (($type === 'int' || $type === 'number') && is_numeric($is['default'] ?? null) && is_numeric($is['min'] ?? null) && is_numeric($is['max'] ?? null)) {
                $number = fn($value) => $type === 'int' ? (int) $value : (float) $value;
                $declared[$key] = array('type' => $type, 'default' => $number($is['default']), 'min' => $number($is['min']), 'max' => $number($is['max']));
            }
        }
        $lists[$mode] = array($json, $declared);
    }
    return $lists[$mode][1];
}

/**
 * What a declared setting is, from what was saved (null: nothing): a number between its least and its most (its
 * default when what was saved is no number), a text as it is.
 */
function pluginSettingValue(array $is, $saved)
{
    if ($is['type'] === 'text') {
        return $saved === null ? $is['default'] : (string) $saved;
    }
    $pattern = $is['type'] === 'int' ? '/^-?\d{1,15}$/' : '/^-?\d{1,15}(?:\.\d{1,10})?$/';
    if (!is_scalar($saved) || !preg_match($pattern, (string) $saved)) {
        return $is['default'];
    }
    $value = $is['type'] === 'int' ? (int) $saved : (float) $saved;
    return max($is['min'], min($is['max'], $value));
}

/**
 * Whether a declared setting is a switch: a whole number that is 0 or 1. Its field is a tick box.
 */
function pluginSettingIsSwitch(array $is)
{
    return $is['type'] === 'int' && $is['min'] === 0 && $is['max'] === 1;
}

/**
 * Saves the declared settings a form posted: pluginSettingsSave($plugin, $_POST). A number is kept between its
 * least and its most (what is no number is left as it was), a switch is on when its box was ticked, a text is saved
 * as it is. $keys: the settings the form has, when it does not have them all (a box that is not ticked is not sent:
 * a switch the form does not have would be switched off). false when one of them could not be saved.
 */
function pluginSettingsSave($plugin, array $posted, $keys = null)
{
    $saved = true;
    foreach (pluginSettingsDeclared($plugin) as $key => $is) {
        if ($keys !== null && !in_array($key, (array) $keys, true)) {
            continue;
        }
        $value = $posted[$key] ?? null;
        if (pluginSettingIsSwitch($is)) {
            $value = empty($value) ? 0 : 1;
        } elseif ($is['type'] === 'text') {
            if (!is_string($value)) {
                continue;
            }
        } elseif (is_scalar($value) && is_numeric($value)) {
            $value = max($is['min'], min($is['max'], $is['type'] === 'int' ? (int) $value : (float) $value));
        } else {
            continue;
        }
        $saved = pluginSettingSave($plugin, $key, $value) && $saved;
    }
    return $saved;
}

/**
 * The field of a declared setting for a form, with what is saved in it: a number box between its least and its
 * most, a tick box for a switch, a text box. Named after the setting, as pluginSettingsSave() reads it. $attributes
 * is added to it as it is (class="..."). '' for a setting that is not declared.
 */
function pluginSettingInput($plugin, $key, $attributes = '')
{
    $is = pluginSettingsDeclared($plugin)[$key] ?? null;
    if ($is === null) {
        return '';
    }
    $value = pluginSetting($plugin, $key);
    $more  = $attributes !== '' ? ' ' . $attributes : '';
    if (pluginSettingIsSwitch($is)) {
        return '<input type="checkbox" name="' . $key . '" value="1"' . ($value ? ' checked' : '') . $more . '>';
    }
    if ($is['type'] === 'text') {
        return '<input type="text" name="' . $key . '" value="' . htmlspecialchars($value, ENT_QUOTES) . '"' . $more . '>';
    }
    return '<input type="number" name="' . $key . '" value="' . $value . '" min="' . $is['min'] . '" max="' . $is['max'] . '"'
        . ($is['type'] === 'number' ? ' step="any"' : '') . $more . '>';
}

/**
 * All the settings of a plugin: key => value.
 */
function pluginSettings($plugin)
{
    global $db;
    $cache = &pluginCache('settings');
    $mode  = $plugin['mode'];
    if (!isset($cache[$mode])) {
        $cache[$mode] = array();
        $result = $db->query("SELECT keyname, value FROM hlstats_Plugin_Settings WHERE plugin = '" . $db->escape($mode) . "'", false);
        while ($result && ($row = $db->fetch_row($result))) {
            $cache[$mode][$row[0]] = $row[1];
        }
    }
    return $cache[$mode];
}

/**
 * Saves a setting of a plugin; null deletes it. false, and nothing saved, when the name is not lowercase letters,
 * digits and _ (64 at most), or when the value is longer than 65,535 bytes (a table of the plugin is for more).
 */
function pluginSettingSave($plugin, $key, $value)
{
    global $db;
    if (!is_string($key) || !preg_match('/^[a-z0-9_]{1,64}$/', $key) || ($value !== null && strlen((string) $value) > 65535)) {
        return false;
    }
    $mode = $db->escape($plugin['mode']);
    $name = $db->escape($key);
    if ($value === null) {
        $saved = $db->query("DELETE FROM hlstats_Plugin_Settings WHERE plugin = '$mode' AND keyname = '$name'", false);
    } else {
        $value = $db->escape((string) $value);
        $saved = $db->query("
            INSERT INTO hlstats_Plugin_Settings (plugin, keyname, value) VALUES ('$mode', '$name', '$value')
            ON DUPLICATE KEY UPDATE value = VALUES(value)
        ", false);
    }
    pluginCache('settings', true);
    return (bool) $saved;
}

/**
 * How the side of a plugin on the daemon is doing, as it writes it: seen (when it was last running: it says so
 * every minute while the daemon runs it, 0 when it never did), problem (what keeps it from working, '' when nothing
 * does), version (its version).
 */
function pluginDaemon($plugin)
{
    $row = pluginRow($plugin['mode']);
    return array('seen' => (int) $row['seen'], 'problem' => (string) $row['problem'], 'version' => (string) $row['version']);
}

/**
 * What an admin is to know of the side of a plugin on the daemon, for a plugin that has one (plugin.json: "daemon",
 * its file): that it was never seen, that it is not running any more, or what it says keeps it from working. A list
 * of messages (HTML), none when all is well. The admin panel shows them above the settings of the plugin.
 */
function pluginDaemonWarnings($plugin)
{
    if (($plugin['daemon'] ?? '') === '') {
        return array();
    }
    $daemon = pluginDaemon($plugin);
    $ago    = time() - $daemon['seen'];
    if ($daemon['seen'] <= 0) {
        return array('The daemon side of the plugin has not been seen. Copy <code>' . htmlspecialchars($plugin['daemon']) . '</code> into <code>plugins/hlstatsz/</code>, '
            . 'next to <code>hlstats.pl</code>, and restart HLstatsZ: the plugin does nothing until then.');
    }
    if ($ago > 180) {
        return array('The daemon side of the plugin was last running ' . ($ago < 7200 ? round($ago / 60) . ' minutes' : ($ago < 172800 ? round($ago / 3600) . ' hours' : round($ago / 86400) . ' days'))
            . ' ago: is HLstatsZ running, with <code>' . htmlspecialchars($plugin['daemon']) . '</code> in its <code>plugins/hlstatsz/</code>?');
    }
    $problem = trim($daemon['problem']);
    return $problem !== '' ? array('HLstatsZ says: ' . htmlspecialchars($problem) . '.') : array();
}

/**
 * A token for the forms of a plugin: pluginToken() in a hidden field named plugin_token, and pluginTokenOk() says
 * whether the form that was posted has it (a form from another site does not).
 */
function pluginToken()
{
    return $_SESSION['plugin_token'] ??= bin2hex(random_bytes(16));
}

function pluginTokenOk()
{
    return is_string($_POST['plugin_token'] ?? null) && hash_equals(pluginToken(), $_POST['plugin_token']);
}

/**
 * The visitor: id64 (the SteamID64 of who signed in with Steam, '' for anyone else) and admin (an admin of HLstatsZ:
 * signed in to the admin panel, or a Steam admin of config.php).
 */
function pluginUser()
{
    $id64  = isset($_SESSION['ID64']) && preg_match('/^7656119\d{10}$/', (string) $_SESSION['ID64']) ? (string) $_SESSION['ID64'] : '';
    $admin = (!empty($_SESSION['loggedin']) && (int) ($_SESSION['acclevel'] ?? 0) >= 100) || ($id64 !== '' && isSteamAdmin($id64));
    return array('id64' => $id64, 'admin' => $admin);
}

/**
 * The last change of its update.php that was made to the database: 0 when none was.
 */
function pluginDbVersion($plugin)
{
    return pluginDbState($plugin)['at'];
}


/// What the site does with them

/**
 * Whether a name can be a plugin's: the mode of its page. Lowercase letters, digits and _, 2 to 16 characters, not
 * starting with "plugin", and not a page of HLstatsZ ($valid_modes of hlstats.php; a file left in pages/ by a page
 * that became a plugin is no page any more).
 */
function pluginName($name)
{
    return is_string($name)
        && preg_match('/^[a-z][a-z0-9_]{1,15}$/', $name) === 1
        && strncmp($name, 'plugin', 6) !== 0
        && !in_array($name, (array) ($GLOBALS['valid_modes'] ?? array()), true);
}

/**
 * A plugin, as its plugin.json says: mode, dir, name, version, api, nav (the label of its link: a text, or the key of
 * one of its strings), game (its page is about one game: its link is among the links of each game, not in the top
 * menu), daemon (the file of its side on the daemon, "Kast.plib": '' when it has none), author, description, url.
 * null when there is none of that name, or when its plugin.json cannot be used: pluginProblems() says why.
 */
function pluginLoad($mode)
{
    static $plugins = array();
    if (!is_string($mode)) {
        return null;
    }
    if (array_key_exists($mode, $plugins)) {
        return $plugins[$mode];
    }
    $plugins[$mode] = null;
    $dir = PLUGIN_PATH . '/' . $mode;
    if (!pluginName($mode) || !is_dir($dir)) {
        return null;
    }

    $info = is_file("$dir/plugin.json") ? json_decode((string) file_get_contents("$dir/plugin.json"), true) : false;
    if ($info === false) {
        $why = 'it has no plugin.json';
    } elseif (!is_array($info)) {
        $why = 'its plugin.json is not valid JSON (' . json_last_error_msg() . ')';
    } elseif (!is_int($info['api'] ?? null) || $info['api'] < 1) {
        $why = 'its plugin.json has no "api": 1 (the plugin API it was written for)';
    } elseif ($info['api'] > PLUGIN_API) {
        $why = "it was written for plugin API {$info['api']} and this website has " . PLUGIN_API . ': update HLstatsZ';
    } else {
        $text = fn($key, $max, $default = '') => is_scalar($info[$key] ?? null) && trim((string) $info[$key]) !== ''
            ? mb_substr(trim((string) $info[$key]), 0, $max)
            : $default;
        $name = $text('name', 40, ucfirst($mode));
        return $plugins[$mode] = array(
            'mode'        => $mode,
            'dir'         => $dir,
            'name'        => $name,
            'version'     => $text('version', 20),
            'api'         => $info['api'],
            'nav'         => $text('nav', 40, mb_strtoupper($name)),
            'game'        => ($info['game'] ?? false) === true,
            'daemon'      => preg_match('/^[A-Za-z0-9][\w .-]*\.plib$/', $text('daemon', 64)) ? $text('daemon', 64) : '',
            'author'      => $text('author', 60),
            'description' => $text('description', 400),
            'url'         => preg_match('#^https?://#i', $text('url', 200)) ? $text('url', 200) : '',
        );
    }
    pluginProblems($mode, $why);
    return null;
}

/**
 * Why a folder of plugins/hlstatsz/ is not a plugin that can be used: noted with a mode and a reason, given back
 * (mode => reason) without.
 */
function pluginProblems($mode = null, $reason = '')
{
    static $problems = array();
    if ($mode !== null) {
        $problems[$mode] = $reason;
    }
    return $problems;
}

/**
 * 0: the plugin is off. 1: on. 2: on, with its link in the top menu.
 */
function pluginState($mode)
{
    $state = is_string($mode) ? (int) pluginRow($mode)['state'] : 0;
    return $state === 1 || $state === 2 ? $state : 0;
}

function pluginIsOn($mode)
{
    return pluginState($mode) > 0;
}

/**
 * Switches a plugin: 0 off, 1 on, 2 on with its link in the top menu.
 */
function pluginSwitch($mode, $state)
{
    return pluginName($mode) && in_array($state, array(0, 1, 2), true) && pluginRowSave($mode, array('state' => $state));
}

/**
 * The line of a plugin in hlstats_Plugins: name, state, webdb, dbversion, version, seen, problem. One with nothing in
 * it when there is none (or no such table: a database HLstatsZ's updater did not bring to its files yet).
 */
function pluginRow($mode)
{
    global $db;
    $rows = &pluginCache('rows');
    if ($rows === null) {
        $rows   = array();
        $result = $db->query("SELECT name, state, webdb, dbversion, version, seen, problem FROM hlstats_Plugins", false);
        while ($result && ($row = $db->fetch_array($result))) {
            $rows[strtolower($row['name'])] = $row;
        }
    }
    return $rows[strtolower((string) $mode)] ?? array('name' => $mode, 'state' => 0, 'webdb' => '', 'dbversion' => 0, 'version' => '', 'seen' => 0, 'problem' => '');
}

/**
 * Writes what the site keeps of a plugin: state, webdb.
 */
function pluginRowSave($mode, array $columns)
{
    global $db;
    $set = array();
    foreach (array_intersect_key($columns, array('state' => 1, 'webdb' => 1)) as $column => $value) {
        $set[$column] = "'" . $db->escape((string) $value) . "'";
    }
    if (!$set || !pluginName($mode)) {
        return false;
    }
    $saved = $db->query("
        INSERT INTO hlstats_Plugins (name, " . implode(', ', array_keys($set)) . ") VALUES ('" . $db->escape($mode) . "', " . implode(', ', $set) . ")
        ON DUPLICATE KEY UPDATE " . implode(', ', array_map(fn($column) => "$column = VALUES($column)", array_keys($set))) . "
    ", false);
    pluginCache('rows', true);
    return (bool) $saved;
}

/**
 * Whether the tables of the plugins are in the database. Not before HLstatsZ's updater brought the database to its
 * files (update 94): no plugin is on until then.
 */
function pluginTablesReady()
{
    global $db;
    $ready = &pluginCache('ready');
    if ($ready === null) {
        $result = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('hlstats_Plugins', 'hlstats_Plugin_Settings')", false);
        $ready  = $result && (int) ($db->fetch_row($result)[0] ?? 0) === 2;
    }
    return $ready;
}

/**
 * What the plugin functions read from the database once a page: rows (hlstats_Plugins), settings (by plugin),
 * ready. pluginCache(name, true) forgets it, to read it again; pluginCache(null, true) forgets all of it.
 */
function &pluginCache($name, $forget = false)
{
    static $cache = array();
    if ($forget) {
        if ($name === null) {
            $cache = array();
        } else {
            unset($cache[$name]);
        }
        $none = null;
        return $none;
    }
    $cache[$name] ??= null;
    return $cache[$name];
}

/**
 * The plugins that are on, by mode, in the order of their names.
 */
function pluginsOn()
{
    pluginRow('');
    $on = array();
    foreach (is_dir(PLUGIN_PATH) ? (array) pluginCache('rows') : array() as $mode => $row) {
        if (pluginIsOn($mode) && ($plugin = pluginLoad($mode))) {
            $on[$plugin['mode']] = $plugin;
        }
    }
    uasort($on, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return $on;
}

/**
 * Every plugin there is a folder of, on or off, by mode, in the order of their names (the admin panel). The folders
 * that cannot be used are in pluginProblems().
 */
function pluginsAll()
{
    $all = array();
    foreach (is_dir(PLUGIN_PATH) ? (scandir(PLUGIN_PATH) ?: array()) : array() as $mode) {
        if ($mode[0] === '.' || !is_dir(PLUGIN_PATH . '/' . $mode)) {
            continue;
        }
        if ($plugin = pluginLoad($mode)) {
            $all[$mode] = $plugin;
        } elseif (!isset(pluginProblems()[$mode])) {
            pluginProblems($mode, 'the name of its folder is the address of its page: lowercase letters, digits and _, 2 to 16 characters, '
                . 'not starting with "plugin" and not a page of HLstatsZ');
        }
    }
    uasort($all, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return $all;
}

/**
 * The path of a file of a plugin, or null when it does not have it: pluginFile($plugin, 'page.php').
 */
function pluginFile($plugin, $file)
{
    $path = is_array($plugin) && is_string($file) && strpos($file, '..') === false ? $plugin['dir'] . '/' . $file : '';
    return $path !== '' && is_file($path) ? $path : null;
}

/**
 * The plugin that serves a mode: on, with a page. null for any other mode.
 */
function pluginPage($mode)
{
    $plugin = pluginIsOn($mode) ? pluginLoad($mode) : null;
    return $plugin && pluginFile($plugin, 'page.php') ? $plugin : null;
}

/**
 * The plugins with a link in the top menu, by mode, in the order of their positions there (pluginMenuOrder(), the ones
 * without one last), then of their names.
 */
function pluginsInMenu()
{
    $menu = array_filter(pluginsOn(), fn($plugin) => pluginState($plugin['mode']) === 2 && !$plugin['game'] && pluginFile($plugin, 'page.php'));
    $at   = fn($plugin) => pluginMenuOrder($plugin) ?: TOPMENU_LAST + 1;
    uasort($menu, fn($a, $b) => $at($a) <=> $at($b) ?: strcasecmp($a['name'], $b['name']));
    return $menu;
}

/**
 * The positions of the links of the plugins in the top menu, as the admin gave them (Manage Plugins): mode => 1 to
 * TOPMENU_LAST (STATS is 0). Kept as menu.order in hlstats_Plugin_Settings, read once a page.
 */
function pluginMenuOrders()
{
    global $db;
    $orders = &pluginCache('orders');
    if ($orders === null) {
        $orders = array();
        $result = $db->query("SELECT plugin, value FROM hlstats_Plugin_Settings WHERE keyname = 'menu.order'", false);
        while ($result && ($row = $db->fetch_row($result))) {
            if ((int) $row[1] >= 1 && (int) $row[1] <= TOPMENU_LAST) {
                $orders[strtolower($row[0])] = (int) $row[1];
            }
        }
    }
    return $orders;
}

/**
 * The position of the link of a plugin in the top menu: 1 to TOPMENU_LAST, 0 when the admin did not give it one.
 */
function pluginMenuOrder($plugin)
{
    return pluginMenuOrders()[strtolower((string) $plugin['mode'])] ?? 0;
}

/**
 * Saves the position of the link of a plugin in the top menu. false, and nothing saved, for a position that is not 1
 * to TOPMENU_LAST.
 */
function pluginMenuOrderSave($plugin, $order)
{
    global $db;
    $order = filter_var($order, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => TOPMENU_LAST)));
    if ($order === false || !pluginName($plugin['mode'])) {
        return false;
    }
    // (a name with a dot: pluginSettingSave() takes none, so no setting of the plugin is this one)
    $saved = $db->query("
        INSERT INTO hlstats_Plugin_Settings (plugin, keyname, value) VALUES ('" . $db->escape($plugin['mode']) . "', 'menu.order', '$order')
        ON DUPLICATE KEY UPDATE value = VALUES(value)
    ", false);
    pluginCache('orders', true);
    pluginCache('settings', true);
    return (bool) $saved;
}

/**
 * The plugins whose page is about one game, by mode, in the order of their names: their link is in the Hub menu of the
 * pages of a game, next to Sections (pluginLink($plugin, array('game' => $game))).
 */
function pluginsInGameMenu()
{
    return array_filter(pluginsOn(), fn($plugin) => $plugin['game'] && pluginFile($plugin, 'page.php'));
}

/**
 * Whether the page of a plugin about one game is for a game: its games.php returns the codes of its games (the ones it
 * is counted for, say), read once a page. Every game for a plugin without one, or when it returns no list.
 */
function pluginForGame($plugin, $game)
{
    static $games = array();
    $mode = $plugin['mode'];
    if (!array_key_exists($mode, $games)) {
        $list = pluginHookRun($plugin, 'games', array());
        $games[$mode] = $list === null ? null : array_map(fn($code) => strtolower((string) $code), array_filter($list, 'is_scalar'));
    }
    return $games[$mode] === null || in_array(strtolower((string) $game), $games[$mode], true);
}

/**
 * The label of the link of a plugin in the top menu: its nav, a text or the key of one of its strings. The strings
 * of a plugin that is off are not loaded: its English one then (the admin panel).
 */
function pluginNavLabel($plugin)
{
    $label = t($plugin['nav']);
    if ($label === $plugin['nav'] && ($file = pluginFile($plugin, 'lang/us.json'))) {
        $own   = json_decode((string) file_get_contents($file), true);
        $label = is_array($own) && is_string($own[$label] ?? null) ? $own[$label] : $label;
    }
    return $label;
}

/**
 * The links under the top menu on the page of a plugin, from what its subnav.php returned: array(label, url, active)
 * each, and array(label, array(array(label, url, active), ...)) for a menu: a button that opens its links (links only,
 * not menus), lit when one of them is. A row that is not one of those is left out, and a menu without a link.
 */
function pluginLinks($links, $menu = false)
{
    $nav = array();
    foreach (is_array($links) ? $links : array() as $link) {
        if (!is_array($link) || !is_scalar($link[0] ?? null) || (string) $link[0] === '') {
            continue;
        }
        if (!$menu && is_array($link[1] ?? null)) {
            $under = pluginLinks($link[1], true);
            if ($under) {
                $nav[] = array((string) $link[0], $under, !empty($link[2]) || in_array(true, array_column($under, 2), true));
            }
        } elseif (is_scalar($link[1] ?? null)) {
            $nav[] = array((string) $link[0], (string) $link[1], !empty($link[2]));
        }
    }
    return $nav;
}

/**
 * The search field of the header on the page of a plugin, from what its search.php returned: null without one (the
 * field finds players, clans... of the site), else array('params' => what the form sends besides the query, q: the mode
 * of the page, then the names (letters, digits and _) and values it gives; 'placeholder' => the text in the empty field;
 * 'value' => the query that is in it; 'panel' => the HTML of the options under the field). The form opens the page of
 * the plugin with them. search.php runs as player.php does (pluginHookRun()).
 */
function pluginSearch($plugin)
{
    $search = pluginFile($plugin, 'search.php') ? pluginHookRun($plugin, 'search', array()) : null;
    if ($search === null) {
        return null;
    }
    $params = array('mode' => $plugin['mode']);
    foreach (is_array($search['params'] ?? null) ? $search['params'] : array() as $name => $value) {
        if (is_string($name) && preg_match('/^[A-Za-z0-9_]{1,32}$/', $name) && $name !== 'mode' && $name !== 'q' && is_scalar($value)) {
            $params[$name] = (string) $value;
        }
    }
    $text = fn($key) => is_scalar($search[$key] ?? null) ? (string) $search[$key] : '';
    return array('params' => $params, 'placeholder' => $text('placeholder'), 'value' => $text('value'), 'panel' => $text('panel'));
}

/**
 * What a file of a plugin threw: noted in the PHP error log, and a message for the page in its place.
 */
function pluginFailed($plugin, $e, $file)
{
    error_log("HLstatsZ plugin {$plugin['mode']}: $file: " . $e->getMessage() . ' in ' . $e->getFile() . ' line ' . $e->getLine());
    return '<div class="hlstats-paragraph" role="alert"><h1>' . htmlspecialchars($plugin['name']) . '</h1>'
         . '<p>This page cannot be shown right now.</p></div>';
}

/**
 * The strings of the plugins that are on in a language (their lang/<code>.json), for loadLangStrings(). All of them
 * for the plugin of the page that is asked, in the admin panel, and for the plugins that show a hook on the page that
 * is asked (the page of a player); on the other pages the label of the link of a plugin in the top menu is all there
 * is of it. A string is named <mode>.<name>: others are left out.
 */
function pluginLangStrings($code)
{
    $here    = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : '';
    $hooked  = pluginsHookedOn($here);
    $strings = array();
    foreach (pluginsOn() as $mode => $plugin) {
        $file = preg_match('/^[a-z]{2}$/', (string) $code) ? pluginFile($plugin, "lang/$code.json") : null;
        $own  = $file ? json_decode((string) file_get_contents($file), true) : null;
        if (!is_array($own)) {
            continue;
        }
        $all = $here === $mode || $here === 'admin' || isset($hooked[$mode]);
        foreach ($own as $key => $string) {
            if (is_string($string) && strncmp((string) $key, "$mode.", strlen($mode) + 1) === 0 && ($all || $key === $plugin['nav'])) {
                $strings[$key] = $string;
            }
        }
    }
    return $strings;
}

/**
 * The plugins whose style.css a page of the site loads: the ones that are on in the admin panel, the plugin of its own
 * page, and the plugins that show a hook on the page (the page of a player, of a map).
 */
function pluginStyles($mode)
{
    if ($mode === 'admin') {
        return pluginsOn();
    }
    $page = pluginPage($mode);
    return ($page ? array($page['mode'] => $page) : array()) + pluginsHookedOn($mode);
}


/// Hooks: the parts of the pages of the site a plugin fills

/*
 * A hook is a part of a page of HLstatsZ that a plugin fills with a file of its own, in the place the admin chooses
 * (Admin > Plugins): name => the page it is on (its mode), and its places, the first one where it is until the admin
 * chooses.
 *   player    player.php on the page of a player (his General tab)
 *               summary  a few lines at the end of Statistics Summary, in Player Information
 *               info     a card of its own in Player Information, after Statistics Summary
 *               misc     a card of its own in Miscellaneous Statistics, after Forum Signature
 *               off      not shown
 *   standing  standing.php on the page of a player: a chip of its own under his name, next to his karma (In good
 *             standing, or Banned by HLstatsZ: hideranking 2) (pluginStandings())
 *               karma    its chip may change the karma: when it has one, In good standing is not shown (Banned stays)
 *               shown    its chip is next to the karma, which stays as HLstatsZ has it
 *               off      not shown
 *   mapinfo   mapinfo.php on the page of a map: a card of its own, with its own HTML (a heatmap, say) (pluginMapParts())
 *               shown    its card is under the card of the map (its picture)
 *               off      not shown
 */
const PLUGIN_HOOKS = array(
    'player'   => array('page' => 'playerinfo', 'places' => array('summary', 'info', 'misc', 'off')),
    'standing' => array('page' => 'playerinfo', 'places' => array('karma', 'shown', 'off')),
    'mapinfo'  => array('page' => 'mapinfo', 'places' => array('shown', 'off')),
);

/**
 * Where the admin put a hook of a plugin: one of its places (the first one until he chooses). '' when the plugin does
 * not have its file.
 */
function pluginHookPlace($plugin, $hook)
{
    $places = PLUGIN_HOOKS[$hook]['places'] ?? null;
    if (!$places || !pluginFile($plugin, "$hook.php")) {
        return '';
    }
    $place = (string) pluginSetting($plugin, "hook.$hook", $places[0]);
    return in_array($place, $places, true) ? $place : $places[0];
}

/**
 * Saves where the admin puts a hook of a plugin. false, and nothing saved, for a place the hook does not have, or a
 * plugin without its file.
 */
function pluginHookPlaceSave($plugin, $hook, $place)
{
    global $db;
    if (!in_array($place, PLUGIN_HOOKS[$hook]['places'] ?? array(), true) || !pluginFile($plugin, "$hook.php")) {
        return false;
    }
    // (a name with a dot: pluginSettingSave() takes none, so no setting of the plugin is this one)
    $saved = $db->query("
        INSERT INTO hlstats_Plugin_Settings (plugin, keyname, value) VALUES ('" . $db->escape($plugin['mode']) . "', 'hook.$hook', '$place')
        ON DUPLICATE KEY UPDATE value = VALUES(value)
    ", false);
    pluginCache('settings', true);
    return (bool) $saved;
}

/**
 * The plugins that are on and show a hook (it is not off), by mode, in the order of their names.
 */
function pluginsHooked($hook)
{
    return array_filter(pluginsOn(), fn($plugin) => !in_array(pluginHookPlace($plugin, $hook), array('', 'off'), true));
}

/**
 * The plugins that show a hook on a page of the site (its mode), by mode.
 */
function pluginsHookedOn($mode)
{
    $hooked = array();
    foreach (PLUGIN_HOOKS as $hook => $where) {
        if ($where['page'] === $mode) {
            $hooked += pluginsHooked($hook);
        }
    }
    return $hooked;
}

/**
 * What the file of a hook of a plugin returns (an array; null for anything else). It runs in a scope of its own, with
 * $plugin, $db, $g_options and what the page gives it ($vars); what it prints is not for the page, and what it throws
 * is noted in the PHP error log: nothing is shown in its place.
 */
function pluginHookRun($plugin, $hook, array $vars)
{
    $file = pluginFile($plugin, "$hook.php");
    if ($file === null) {
        return null;
    }
    $run = static function ($file, $vars) {
        global $db, $g_options;
        extract($vars, EXTR_SKIP);
        return include $file;
    };
    $level = ob_get_level();
    ob_start();
    try {
        $part = $run($file, $vars + array('plugin' => $plugin));
    } catch (\Throwable $e) {
        error_log("HLstatsZ plugin {$plugin['mode']}: $hook.php: " . $e->getMessage() . ' in ' . $e->getFile() . ' line ' . $e->getLine());
        $part = null;
    }
    while (ob_get_level() > $level) {
        ob_end_clean();
    }
    return is_array($part) ? $part : null;
}

/**
 * The parts of the plugins on the page of a player, where the admin put each (Admin > Plugins): summary (lines for
 * Statistics Summary, array(label, value, tooltip) each, the label as HTML), info and misc (the HTML of the cards of
 * Player Information and Miscellaneous Statistics). Nothing in any without a plugin there.
 * The player.php of a plugin gets $player (the player of the page: playerId, game, lastName, skill, kills...), $game
 * (his) and $place: 'summary' for a few lines, 'card' for a card of its own. It returns
 *   array('lines' => array(array(label, value, tooltip), ...), 'title' => ..., 'note' => ..., 'link' => array(label, url))
 * the value as HTML and all the rest as text, only its lines in Statistics Summary (three at most; twelve in a
 * card); or nothing, to show nothing on the page of that player.
 */
function pluginPlayerParts(array $player)
{
    $parts = array('summary' => array(), 'info' => array(), 'misc' => array());
    foreach (pluginsHooked('player') as $plugin) {
        $where = pluginHookPlace($plugin, 'player');
        $part  = pluginHookRun($plugin, 'player', array('player' => $player, 'game' => (string) ($player['game'] ?? ''), 'place' => $where === 'summary' ? 'summary' : 'card'));
        $lines = pluginLines($part['lines'] ?? null, $where === 'summary' ? 3 : 12);
        if (!$lines) {
            continue;
        }
        if ($where === 'summary') {
            foreach ($lines as list($label, $value, $tip)) {
                $parts['summary'][] = array(htmlspecialchars($label, ENT_COMPAT), $value, $tip);
            }
        } else {
            $parts[$where][] = pluginCard($plugin, $part, $lines);
        }
    }
    return $parts;
}

/**
 * The chips the plugins give a player, under his name on his page, next to his karma (their standing.php), in the
 * order of their names: one per plugin that has something to say of him. standing.php gets $player (the player of the
 * page: playerId, game, lastName, hideranking...), $game (his) and $steamid64 (his SteamID64, '' when he has none: a
 * bot, a LAN player). It returns
 *   array('class' => 'red', 'orange' or 'green', 'label' => ..., 'tip' => ..., 'url' => ...)
 * all of it as text (the site escapes it; 'url' '' for no link), or nothing for no chip. Each chip has 'karma' too:
 * whether the admin lets it change the karma (its place, Manage Plugins), In good standing then not shown.
 */
function pluginStandings(array $player, $steamid64)
{
    $chips = array();
    foreach (pluginsHooked('standing') as $plugin) {
        $standing = pluginHookRun($plugin, 'standing', array('player' => $player, 'game' => (string) ($player['game'] ?? ''), 'steamid64' => (string) $steamid64));
        $text     = fn($key) => is_scalar($standing[$key] ?? null) ? trim((string) $standing[$key]) : '';
        if ($text('label') !== '') {
            $chips[] = array(
                'class' => in_array($text('class'), array('red', 'orange', 'green'), true) ? $text('class') : 'orange',
                'label' => $text('label'),
                'tip'   => $text('tip'),
                'url'   => $text('url'),
                'karma' => pluginHookPlace($plugin, 'standing') === 'karma',
            );
        }
    }
    return $chips;
}

/**
 * The cards of the plugins on the page of a map, under the card of the map, in the order of their names: one per
 * plugin that has something to show there. mapinfo.php gets $map (the name of the map), $game (its game) and $realgame
 * (the real game of that game). It returns
 *   array('html' => ..., 'lines' => array(array(label, value, tooltip), ...), 'title' => ..., 'note' => ...,
 *         'link' => array(label, url))
 * 'html' the body of its card as it gives it (it escapes what it shows; a script of its own: pluginUrl()), its lines
 * under it as those of player.php (twelve at most), all the rest as text; or nothing, to show nothing on the page of
 * that map.
 */
function pluginMapParts($map, $game, $realgame = '')
{
    $cards = array();
    foreach (pluginsHooked('mapinfo') as $plugin) {
        $part  = pluginHookRun($plugin, 'mapinfo', array('map' => (string) $map, 'game' => (string) $game, 'realgame' => (string) $realgame));
        $body  = is_scalar($part['html'] ?? null) ? trim((string) $part['html']) : '';
        $lines = pluginLines($part['lines'] ?? null, 12);
        if ($body !== '' || $lines) {
            $cards[] = pluginCard($plugin, (array) $part, $lines, $body, 'map');
        }
    }
    return $cards;
}

/**
 * The external databases of a plugin: the ones it uses besides HLstatsZ's, on its MySQL server, each once. What its
 * databases.php returns, a list of names (HLZBans: the ones of SourceBans and AMXBans), but for a name that cannot be
 * a database's (letters, digits, _ and -) and HLstatsZ's own. An uninstall of the plugin never touches them, and says
 * so. databases.php runs as player.php does (pluginHookRun()).
 */
function pluginDatabasesOf($plugin)
{
    global $db;
    $names = array();
    foreach ((array) pluginHookRun($plugin, 'databases', array()) as $name) {
        if (is_string($name) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $name) && $name !== $db->db_name && !in_array($name, $names, true)) {
            $names[] = $name;
        }
    }
    return $names;
}

/**
 * The external databases of the plugins that are on (pluginDatabasesOf()), each once: Tools > Backup backs them up,
 * Fix encoding repairs them.
 */
function pluginDatabases()
{
    $names = array();
    foreach (pluginsOn() as $plugin) {
        foreach (pluginDatabasesOf($plugin) as $name) {
            if (!in_array($name, $names, true)) {
                $names[] = $name;
            }
        }
    }
    return $names;
}

/**
 * The lines a hook returned, array(label, value, tooltip) each, as many as there can be: one without a label or a
 * value is left out.
 */
function pluginLines($lines, $most)
{
    $valid = array();
    foreach (is_array($lines) ? $lines : array() as $line) {
        if (count($valid) >= $most) {
            break;
        }
        if (is_array($line) && is_scalar($line[0] ?? null) && trim((string) $line[0]) !== '' && is_scalar($line[1] ?? null)) {
            $valid[] = array(trim((string) $line[0]), (string) $line[1], is_scalar($line[2] ?? null) ? trim((string) $line[2]) : '');
        }
    }
    return $valid;
}

/**
 * The card of a plugin on a page of the site, as the site's own: its title (its name when the hook gave none), its
 * note, its link, its HTML (body: a card of the page of a map) and its lines. It has the class <mode>-player
 * (<mode>-map on the page of a map: of its hook), for the style.css of the plugin.
 */
function pluginCard($plugin, array $part, array $lines, $body = '', $of = 'player')
{
    $h     = fn($text) => htmlspecialchars((string) $text, ENT_QUOTES);
    $text  = fn($key) => is_scalar($part[$key] ?? null) ? trim((string) $part[$key]) : '';
    $link  = $part['link'] ?? null;
    $link  = is_array($link) && is_scalar($link[0] ?? null) && is_scalar($link[1] ?? null) && trim((string) $link[0]) !== '' && trim((string) $link[1]) !== '' ? $link : null;
    $html  = '<section class="hlstats-section hlstats-card ' . $plugin['mode'] . '-' . $of . '">' . "\n"
           . '    <div class="hlstats-card-head">' . "\n"
           . '        <div class="hlstats-card-title">' . $h($text('title') !== '' ? $text('title') : $plugin['name']) . '</div>' . "\n"
           . ($text('note') !== '' ? '        <span class="hlstats-card-note">' . $h($text('note')) . '</span>' . "\n" : '')
           . ($link ? '        <a class="hlstats-btn is-small" href="' . $h(trim((string) $link[1])) . '">' . $h(trim((string) $link[0])) . '</a>' . "\n" : '')
           . '    </div>' . "\n"
           . ($body !== '' ? $body . "\n" : '');
    if ($lines) {
        $html .= '    <dl class="hlstats-profile-list">' . "\n";
        foreach ($lines as list($label, $value, $tip)) {
            $html .= '        <div><dt>' . $h($label) . '</dt><dd' . ($tip !== '' ? ' data-tooltip="' . $h($tip) . '"' : '') . '>' . $value . '</dd></div>' . "\n";
        }
        $html .= '    </dl>' . "\n";
    }
    return $html . '</section>' . "\n";
}


/**
 * Where the database of a plugin is: at (the last change of its update.php that was made), hash (the update.php that
 * was run then) and failed (that run did not get to its end). Kept in hlstats_Plugins.webdb as "at hash", with " !"
 * after it from the start of a run to its end.
 */
function pluginDbState($plugin)
{
    $parts = explode(' ', (string) pluginRow($plugin['mode'])['webdb']);
    return array('at' => (int) $parts[0], 'hash' => $parts[1] ?? '', 'failed' => ($parts[2] ?? '') === '!');
}

/**
 * Whether the changes of a plugin to the database are to be made: 'new' when its update.php is not the one that was
 * run (a new release of the plugin), 'failed' when it is and that run did not get to its end, '' when there is
 * nothing to do. Nothing of the plugin is run to tell.
 */
function pluginUpdateDue($plugin)
{
    $file = pluginFile($plugin, 'update.php');
    if ($file === null) {
        return '';
    }
    $state = pluginDbState($plugin);
    if ($state['hash'] !== md5_file($file)) {
        return 'new';
    }
    return $state['failed'] ? 'failed' : '';
}

/**
 * The tables of a plugin that are in the database: the ones its update.php makes (CREATE TABLE <name>, as it is
 * written there). Never a table of HLstatsZ itself (sql/install.sql), nor one that another plugin that is installed
 * makes too: those are in $shared, table => the name of the other plugin.
 */
function pluginTables($plugin, &$shared = array())
{
    global $db;
    $shared = array();
    $made   = function ($plugin) {
        $file = pluginFile($plugin, 'update.php');
        preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]{1,64})`?/i', $file ? (string) file_get_contents($file) : '', $m);
        return array_unique($m[1]);
    };
    $tables = $made($plugin);
    if (!$tables) {
        return array();
    }
    // HLstatsZ's own tables, as its install makes them (and the main ones, when that file is not there any more)
    $core = array('hlstats_Options', 'hlstats_Players', 'hlstats_PlayerUniqueIds', 'hlstats_Servers', 'hlstats_Games', 'hlstats_Users', 'hlstats_Clans',
                  'hlstats_Plugins', 'hlstats_Plugin_Settings');
    if (is_readable('./sql/install.sql') && preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]{1,64})`?/i', (string) file_get_contents('./sql/install.sql'), $m)) {
        $core = array_merge($core, $m[1]);
    }
    $core   = array_map('strtolower', $core);
    $others = array();
    foreach (pluginsAll() as $other) {
        if ($other['mode'] !== $plugin['mode'] && (pluginIsOn($other['mode']) || pluginDbVersion($other) > 0)) {
            foreach ($made($other) as $table) {
                $others[strtolower($table)] ??= $other['name'];
            }
        }
    }
    $there = array();
    $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
    while ($row = $db->fetch_row()) {
        $there[strtolower($row[0])] = $row[0];
    }
    $own    = array();
    $shared = array();
    foreach ($tables as $table) {
        $key = strtolower($table);
        if (!isset($there[$key]) || in_array($key, $core, true)) {
            continue;
        }
        if (isset($others[$key])) {
            $shared[$there[$key]] = $others[$key];
        } else {
            $own[] = $there[$key];
        }
    }
    sort($own);
    ksort($shared);
    return $own;
}

/**
 * Whether a plugin left something in the database: its tables, its settings, or the changes of its update.php.
 */
function pluginInstalled($plugin)
{
    // (daemon.settings is not something it left: its side on the daemon is running, and says what its settings are)
    return pluginDbVersion($plugin) > 0 || pluginTables($plugin) || array_diff_key(pluginSettings($plugin), array('daemon.settings' => 1));
}

/**
 * Takes away what a plugin that is off left in the database: what its uninstall.php does (when it has one: the same
 * as one change of an update.php, a statement, a list of them or a function ($db, $plugin), for what is not its
 * tables), then its tables (pluginTables()), its settings and the note
 * of its database (hlstats_Plugin_Settings, hlstats_Plugins.webdb). It stays off, and switching it on makes its
 * tables again from the start. What the daemon wrote of its side stays. Its folder is not touched. Returns array(tables: the ones taken away, error: why it stopped, '' if it did not).
 */
function pluginUninstall($plugin)
{
    global $db;
    $result = array('tables' => array(), 'error' => '');
    if (pluginIsOn($plugin['mode'])) {
        $result['error'] = 'it is on: switch it off first';
        return $result;
    }
    $exit     = $db->exit_on_error;
    $failures = $db->failures;
    $db->exit_on_error = false;
    $db->failures      = array();
    $level = ob_get_level();
    ob_start();
    try {
        if ($file = pluginFile($plugin, 'uninstall.php')) {
            $step = include $file;
            if ($step instanceof \Closure) {
                $step($db, $plugin);
            } else {
                foreach ((array) $step as $sql) {
                    if (!is_string($sql)) {
                        throw new \RuntimeException('uninstall.php returns a statement, a list of statements or a function');
                    }
                    $db->query($sql);
                }
            }
            if ($db->failures) {
                throw new \RuntimeException('uninstall.php: ' . $db->failures[0]['error']);
            }
        }
        foreach (pluginTables($plugin) as $table) {
            $db->query("DROP TABLE IF EXISTS `$table`");
            if ($db->failures) {
                throw new \RuntimeException("$table: " . $db->failures[0]['error']);
            }
            $result['tables'][] = $table;
        }
        $db->query("DELETE FROM hlstats_Plugin_Settings WHERE plugin = '" . $db->escape($plugin['mode']) . "'");
        if ($db->failures) {
            throw new \RuntimeException('its settings: ' . $db->failures[0]['error']);
        }
        pluginCache('settings', true);
        // (off, and said so: the side of the daemon of a plugin reads its state)
        pluginRowSave($plugin['mode'], array('state' => 0, 'webdb' => ''));
    } catch (\Throwable $e) {
        $result['error'] = $e->getMessage();
        error_log("HLstatsZ plugin {$plugin['mode']}: uninstall: " . $e->getMessage());
    }
    while (ob_get_level() > $level) {
        ob_end_clean();
    }
    $db->exit_on_error = $exit;
    $db->failures      = $failures;
    return $result;
}

/**
 * Makes the changes of a plugin to the database that were not made yet: its update.php returns them by number,
 * array(1 => ..., 2 => ...), each a statement, a list of statements, or a function ($db, $plugin). They are made in
 * the order of their numbers, each once; a new release of the plugin adds a number. A statement that fails stops
 * there: that change is made again from its start the next time, so it is written to run twice without harm (CREATE
 * TABLE IF NOT EXISTS). Returns array(at: the last change made, done: the numbers made now, error: why it stopped,
 * '' if it did not).
 */
function pluginUpdate($plugin)
{
    global $db;
    $result = array('at' => pluginDbVersion($plugin), 'done' => array(), 'error' => '');
    $file   = pluginFile($plugin, 'update.php');
    if ($file === null) {
        return $result;
    }

    $exit     = $db->exit_on_error;
    $failures = $db->failures;
    $lock     = "'hlstatsz web plugin " . $plugin['mode'] . "'";
    $locked   = false;
    // Noted before anything of the plugin runs: an update.php that ends the page is not run again by itself
    $hash     = md5_file($file);
    $note     = fn($at, $failed) => pluginRowSave($plugin['mode'], array('webdb' => $at . ' ' . $hash . ($failed ? ' !' : '')));
    if (!pluginTablesReady()) {
        $result['error'] = 'the database of HLstatsZ is older than its files: run its updater first (Admin > Updater)';
        return $result;
    }
    if (!$note($result['at'], true)) {
        $result['error'] = 'hlstats_Plugins cannot be written: ' . ($db->last_error[1] ?? '');
        return $result;
    }
    // What update.php and its functions print is not for the page
    $level    = ob_get_level();
    ob_start();
    try {
        $steps = include $file;
        if (!is_array($steps)) {
            throw new \RuntimeException('update.php does not return its changes: array(1 => ..., 2 => ...)');
        }
        ksort($steps, SORT_NUMERIC);
        $pending = array_filter(array_keys($steps), fn($n) => is_int($n) && $n > $result['at']);

        // One at a time: two admins can open the page together
        if ($pending) {
            $db->exit_on_error = false;
            $locked = $db->query("SELECT GET_LOCK($lock, 10)", false);
            $locked = $locked && (int) ($db->fetch_row($locked)[0] ?? 0) === 1;
            if (!$locked) {
                throw new \RuntimeException('the database of this plugin is being updated by someone else: try again in a moment');
            }
            pluginCache('rows', true);
            $result['at'] = pluginDbVersion($plugin);
        }

        foreach ($pending as $n) {
            if ($n <= $result['at']) {
                continue;
            }
            $db->failures = array();
            try {
                if ($steps[$n] instanceof \Closure) {
                    $steps[$n]($db, $plugin);
                } else {
                    foreach ((array) $steps[$n] as $sql) {
                        if (!is_string($sql)) {
                            throw new \RuntimeException('a change is a statement, a list of statements or a function');
                        }
                        $db->query($sql);
                    }
                }
                if ($db->failures) {
                    throw new \RuntimeException($db->failures[0]['error']);
                }
            } catch (\Throwable $e) {
                throw new \RuntimeException("change $n: " . $e->getMessage());
            }
            if (!$note($n, true)) {
                throw new \RuntimeException("change $n was made and could not be noted: " . ($db->last_error[1] ?? ''));
            }
            $result['at']     = $n;
            $result['done'][] = $n;
        }
        $note($result['at'], false);
    } catch (\Throwable $e) {
        $result['error'] = $e->getMessage();
        error_log("HLstatsZ plugin {$plugin['mode']}: update.php: " . $e->getMessage());
    }
    while (ob_get_level() > $level) {
        ob_end_clean();
    }
    if ($locked) {
        $db->query("SELECT RELEASE_LOCK($lock)", false);
    }
    $db->exit_on_error = $exit;
    $db->failures      = $failures;
    return $result;
}
