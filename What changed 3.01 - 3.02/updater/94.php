<?php
if (!defined('IN_UPDATER')) {
    die('Do not access this file directly.');
}
// From 93 to 94. Nothing of an older release is carried over: HLstatsZ 3 is a new start.

// ---------------------------------------------
// Plugins: two tables of their own
// ---------------------------------------------
echo "<h3>Plugins: their tables</h3>";

$db->query("
    CREATE TABLE IF NOT EXISTS `hlstats_Plugins` (
      `name` varchar(32) NOT NULL default '',
      `state` tinyint(3) unsigned NOT NULL default '0',
      `webdb` varchar(64) NOT NULL default '',
      `dbversion` int(10) unsigned NOT NULL default '0',
      `version` varchar(32) NOT NULL default '',
      `updatedAt` int(10) unsigned NOT NULL default '0',
      `seen` int(10) unsigned NOT NULL default '0',
      `problem` varchar(255) NOT NULL default '',
      PRIMARY KEY  (`name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
");
echo "&rarr; <b>hlstats_Plugins</b> is there<br />";
$db->query("
    CREATE TABLE IF NOT EXISTS `hlstats_Plugin_Settings` (
      `plugin` varchar(32) NOT NULL default '',
      `keyname` varchar(64) NOT NULL default '',
      `value` text NOT NULL,
      PRIMARY KEY  (`plugin`, `keyname`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
");
echo "&rarr; <b>hlstats_Plugin_Settings</b> is there<br />";
ob_flush();
flush();

// ---------------------------------------------
// Code in <head>: the site's own scripts and meta tags
// ---------------------------------------------
echo "<h3>Code in &lt;head&gt;</h3>";

$result     = $db->query("SHOW FULL COLUMNS FROM hlstats_Options LIKE 'value'");
$headColumn = $db->fetch_array($result);
if ($headColumn && preg_match('/^(?:var)?char\((\d+)\)/i', $headColumn['Type'], $headWidth) && (int) $headWidth[1] < HEAD_CODE_MAX) {
    $headCollate = preg_match('/^\w+$/', (string) $headColumn['Collation']) ? " COLLATE {$headColumn['Collation']}" : '';
    $db->query("ALTER TABLE hlstats_Options MODIFY `value` varchar(" . HEAD_CODE_MAX . ")$headCollate NOT NULL default ''");
    echo "&rarr; <b>hlstats_Options.value</b> takes " . HEAD_CODE_MAX . " characters ({$headWidth[1]} before)<br />";
}
$db->query("INSERT IGNORE INTO hlstats_Options (keyname, value, opttype) VALUES ('head_code', '', 2)");
echo "&rarr; your scripts and meta tags (AdSense, Analytics...) go in HLstats Settings &rsaquo; Code in &lt;head&gt;, which an update keeps<br />";
ob_flush();
flush();

// ---------------------------------------------
// Award icons: of each game, or one set for every game
// ---------------------------------------------
echo "<h3>Award icons</h3>";

$db->query("INSERT IGNORE INTO hlstats_Options (keyname, value, opttype) VALUES ('award_icons', '', 2)");
echo "&rarr; <b>award_icons</b> added (skipped if already exists): HLstats Settings &rsaquo; Award icons<br />";
ob_flush();
flush();

// ---------------------------------------------
// IgnoreBots: bots are never ranked
// Not really an update, better comment
// Hide all bots from web
// Force update 94 if you want to
// ---------------------------------------------
// 1 ignores the bots. 0 counts a bot as a player: its kills, and towards MinPlayers. -1, or any other value, counts
// the kills of and by bots, but not the bots towards MinPlayers. Whatever it is, bots stay out of the rankings now:
// those ranked by the 0 of older versions are taken out.
echo "<h3>IgnoreBots</h3>";

$ignoreBotsHelp = "Ignore the bots:<UL>\r\n<LI>1 = yes (default): what a bot does, or what is done to one, is not counted.\r\n"
                . "<LI>0 = no, a bot counts as a player: killing a bot, or being killed by one, counts, and bots count towards MinPlayers.\r\n"
                . "<LI>-1, or any other value = killing a bot, or being killed by one, counts, but bots do not count towards MinPlayers.</UL>"
                . "Whatever the value, bots never show in the rankings.";
$db->query("UPDATE hlstats_Servers_Config_Default SET description = '" . $db->escape($ignoreBotsHelp) . "' WHERE parameter = 'IgnoreBots'");
echo "&rarr; <b>IgnoreBots</b>: 1 ignores the bots, 0 counts them as players, -1 counts their kills but not them towards MinPlayers<br />";
$db->query("
    UPDATE hlstats_Players p
    JOIN hlstats_PlayerUniqueIds u ON u.playerId = p.playerId
    SET p.hideranking = 1
    WHERE u.uniqueId LIKE 'BOT%' AND p.hideranking IN (0, 3)
");
echo "&rarr; bots are out of the rankings<br />";
ob_flush();
flush();

$dbversion = 94;
echo "Updating database schema version.<br />";
$db->query("UPDATE hlstats_Options SET `value` = '$dbversion' WHERE `keyname` = 'dbversion'");

?>
