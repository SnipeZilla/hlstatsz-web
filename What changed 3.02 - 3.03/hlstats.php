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
define('IN_HLSTATS', true);
require('config.php');

if (defined('DEBUG') && DEBUG === true) {
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/_error.txt');
    error_reporting(-1);
    ini_set('display_errors', '0');
}
// Live refresh
if (!empty($_GET['live']) && in_array($_GET['mode'] ?? '', ['', 'contents', 'servers'], true)
	&& strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
	require_once INCLUDE_PATH . '/live.php';
	if ($liveEntry = liveFresh(liveCacheFile())) liveSend($liveEntry, 'hit');
}

// Cache cleaning: asked by a page in the background when it is due.
// the cleaning goes on after the answer where the server allows it (PHP-FPM, LiteSpeed)
if (isset($_GET['cacheclean']) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
	require_once INCLUDE_PATH . '/live.php';
	ignore_user_abort(true);
	http_response_code(204);
	header('Cache-Control: no-store');
	if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
	elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
	cacheClean();
	exit;
}

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
    'domain'   => '',
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

global $script_path;
$scripttime = microtime(true);
$script_path = (isset($_SERVER['SSL']) || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == "on")) ? 'https://' : 'http://';
$script_path .= $_SERVER['HTTP_HOST'];
$script_path .= str_replace('\\','/',dirname($_SERVER['PHP_SELF']));
$script_path = preg_replace('/\/$/','',$script_path);

foreach ($_SERVER as $key => $entry) {
	if ($key !== 'HTTP_COOKIE') {
		$search_pattern  = array('/<script>/', '/<\/script>/', '/[^A-Za-z0-9.\-\/=:;_?#&~]/');
		$replace_pattern = array('', '', '');
		$entry = preg_replace($search_pattern, $replace_pattern, $entry);
  
		if ($key == "PHP_SELF") {
			if ((strrchr($entry, '/') !== '/hlstats.php') &&
				(strrchr($entry, '/') !== '/ingame.php') &&
				(strrchr($entry, '/') !== '/sig.php') &&
				(strrchr($entry, '/') !== '/sig2.php') &&
				(strrchr($entry, '/') !== '/index.php') &&
				(strrchr($entry, '/') !== '/status.php') &&
				(strrchr($entry, '/') !== '/top10.php') &&
				(strrchr($entry, '/') !== '/config.php') &&
				(strrchr($entry, '/') !== '/') &&
				($entry !== '')) {
				header("Location: $script_path/hlstats.php");
				exit;
			}    
		}
		$_SERVER[$key] = $entry;
	}
}

header('Content-Type: text/html; charset=utf-8');

////
//// Initialisation
////

define('PAGE', 'HLSTATS');

///
/// Classes
///

// Load required files
require(INCLUDE_PATH . '/class_db.php');
require(INCLUDE_PATH . '/functions.php');
require(INCLUDE_PATH . '/plugins.php');
require(PAGE_PATH . '/search-class.php');

if (!empty($_GET['logout']) && $_GET['logout'] == '1') {
	clearAuthSession();
	myCookie('steam', '', time() - 3600);
	$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
	header("Location: " . $scheme . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME']);
	die;
}

$db = new DB_mysql(DB_ADDR, DB_USER, DB_PASS, DB_NAME, false);

// No options: HLstatsZ is not installed yet (no database, no tables), or its database does not answer. The installer
// says which, and installs it.
$g_options = $db->db_name !== null ? getOptions(false) : false;
if ($g_options === false) {
	include PAGE_PATH . '/install.php';
	exit;
}

if (!isset($g_options['scripturl'])) {
	$g_options['scripturl'] = isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : getenv('PHP_SELF');
}


////
//// Main
////

$signin = include './signin.php';

$mode = isset($_GET['mode']) ? $_GET['mode'] : '';

// The bans pages were hlstats.php?mode=sourcebans before they became the HLZBans plugin: links to them still work
if ($mode === 'sourcebans' && ($bansPlugin = pluginPage('hlzbans'))) {
	header('Location: ' . pluginLink($bansPlugin, array_diff_key($_GET, array('mode' => true))), true, 301);
	exit;
}

$valid_modes = array(
	'players',
	'clans',
	'weapons',
	'roles',
	'rolesinfo',
	'maps',
	'actions',
	'claninfo',
	'playerinfo',
	'weaponinfo',
	'mapinfo',
	'actioninfo',
	'playerhistory',
	'playersessions',
	'playerawards',
	'search',
	'admin',
	'help',
	'bans',
	'servers',
	'chathistory',
	'ranks',
	'rankinfo',
	'ribbons',
	'ribboninfo',
	'chat',
	'globalawards',
	'awards',
	'dailyawardinfo',
	'countryclans',
	'countryclansinfo',
	'teamspeak',
	'discord',
	'steamcommunity',
	'mumble',
	'download'
);

// A mode that is not a page of HLstatsZ is the page of a plugin that is on (includes/plugins.php), or the front page
$plugin = in_array($mode, $valid_modes) ? null : pluginPage($mode);
if ( !$plugin && !in_array($mode, $valid_modes) ) {
	$mode = 'contents';
}

$game = valid_request(isset($_GET['game']) ? $_GET['game'] : '', false);

if ($mode !== 'contents' && !$game) {

	$player = valid_request(isset($_GET['player']) ? $_GET['player'] : '', false);
	if ($player) {
		$db->query("SELECT game
					FROM hlstats_Players
					WHERE playerId = '$player'
					LIMIT 1
		");

		list($game) = $db->fetch_row();

	} else {

		$clan = valid_request(isset($_GET['clan']) ? $_GET['clan'] : '', false);
		if ($clan) {
			$db->query("SELECT game
						FROM hlstats_Clans
						WHERE clanId = '$clan'
						LIMIT 1
			");

			list($game) = $db->fetch_row();

		}
	}

}

if (!$game && isset($_GET['server_id'])) {
    $serverId = valid_request($_GET['server_id'], false);
    if ($serverId) {
        $db->query("SELECT game
                    FROM hlstats_Servers
                    WHERE serverId = '$serverId'
                    LIMIT 1
        ");

        list($game) = $db->fetch_row();

    }
}

if ($game) {
	$db->query("SELECT name FROM hlstats_Games WHERE code='$game' AND hidden='0'");
	if ($db->num_rows() < 1) {
		include (PAGE_PATH . '/header.php');
		error(t('error.no.game')." $game");
	}
}

// Looked up whenever the game is known: the realgame kept in the session can be stale (a restored database,
// or another site on the same host sharing the session cookie)
if ( $game ) {
	$_SESSION['game'] = $game;
	list($realgame, $realname) = getRealGame($game);
	$_SESSION['realgame'] = $realgame;
	$_SESSION['realname'] = $realname;
} else {
	$realgame = $_SESSION['realgame'] ?? null;
	$realname = $_SESSION['realname'] ?? null;
}

if ($mode == 'contents' || $mode == 'teamspeak' || $mode == 'discord' || $mode == 'steamcommunity' || $mode == 'mumble') {
    $resultGames = $db->query("
        SELECT
            code,
            name,
            realgame
        FROM
            hlstats_Games
        WHERE
            hidden='0'
        ORDER BY
            realgame, name ASC
    ");
    $resultVoices = $db->query("
        SELECT
            serverId,
            name,
            addr,
            descr,
            queryPort,
            UDPPort,
            serverType
        FROM
            hlstats_Servers_VoiceComm
        ");
    $num_games = $db->num_rows($resultGames);
    $num_voices = $db->num_rows($resultVoices);
    if ($num_games == 1 && !$num_voices && !$game) {
        list($game) = $db->fetch_row($resultGames);
        $_SESSION['game'] = $game;
        list($realgame, $realname) = getRealGame($game);
        $_SESSION['realgame'] = $realgame;
        $_SESSION['realname'] = $realname;
    }
}

// Live refresh of the front, game and server pages, the saved page is older (includes/live.php): renewed when the data did not change, else
// rendered once and saved for everyone
if (($mode === 'contents' || $mode === 'servers') && !empty($_GET['live']) && is_ajax()) {
	require_once INCLUDE_PATH . '/live.php';
	$liveFile = liveCacheFile();
	if ($liveEntry = liveCurrent($liveFile)) liveSend($liveEntry, 'renewed');
	$liveVersion = liveVersion();
	define('HLSTATS_LIVE', true);
	ob_start();
	include PAGE_PATH . "/$mode.php";
	$liveBody = ob_get_clean();
	ob_start();
	if ($g_options['show_google_map'] == 1) {
		$type = 'main';
		include INCLUDE_PATH . '/openstreetmap.php';
	}
	$liveMap = ob_get_clean();
	$liveSaved = liveCacheSave($liveFile, $liveVersion, $liveBody, $liveMap);
	liveSend(['version' => $liveVersion, 'body' => $liveBody, 'map' => $liveMap], $liveSaved ? 'saved' : 'failed');
}

// The page of a plugin (plugins/hlstatsz/<mode>/): its actions.php before anything is sent, its page.php in the place
// of a page of HLstatsZ, then its script.js. What they throw is caught: a message takes the place of the page.
$pluginError = null;
if ($plugin && ($pluginFile = pluginFile($plugin, 'actions.php'))) {
	try {
		include $pluginFile;
	} catch (\Throwable $e) {
		$pluginError = pluginFailed($plugin, $e, 'actions.php');
	}
}

if (!is_ajax() && $mode !== 'admin' && $mode !== 'download')
	include (PAGE_PATH . '/header.php');


if ($plugin) {
	$pluginLevel = ob_get_level();
	if ($pluginError === null) {
		ob_start();
		try {
			include pluginFile($plugin, 'page.php');
			while (ob_get_level() > $pluginLevel) ob_end_flush();
		} catch (\Throwable $e) {
			while (ob_get_level() > $pluginLevel) ob_end_clean();
			$pluginError = pluginFailed($plugin, $e, 'page.php');
		}
	}
	if ($pluginError !== null) {
		echo $pluginError;
	}
	if (!is_ajax()) {
		if ($pluginError === null && ($pluginFile = pluginUrl($plugin, 'script.js')) !== '') {
			echo '<script src="' . htmlspecialchars($pluginFile) . '"></script>';
		}
		include (PAGE_PATH . '/footer.php');
	}
} else if ( file_exists(PAGE_PATH . "/$mode.php") ) {
	include(PAGE_PATH . "/$mode.php");
	if (!is_ajax())
		include (PAGE_PATH . '/footer.php');
} else {
	error('Unable to find ' . PAGE_PATH . "/$mode.php");
}

?>
