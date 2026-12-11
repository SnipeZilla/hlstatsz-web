<?php
if (!defined('IN_UPDATER')) {
    die('Do not access this file directly.');
}
// ---------------------------------------------
// IgnoreBots: bots are never ranked
// Not really an update, better comment
// Hide all bots from web
// ---------------------------------------------
// 1 ignores the bots. 0 counts the kills of and by bots. Any other value is 1, the -1 of earlier versions too: the
// daemon reads it so, and the value of a server stays as it was set. Whatever it is, a bot never counts towards
// MinPlayers, and bots stay out of the rankings now: those ranked by the 0 of older versions are taken out.
echo "<h3>IgnoreBots</h3>";

$ignoreBotsHelp = "Ignore the bots:<UL>\r\n<LI>1 = yes (default): what a bot does, or what is done to one, is not counted.\r\n"
                . "<LI>0 = no: killing a bot, or being killed by one, counts.</UL>"
                . "Whatever the value, a bot never counts towards MinPlayers and never shows in the rankings.";
$db->query("UPDATE hlstats_Servers_Config_Default SET description = '" . $db->escape($ignoreBotsHelp) . "' WHERE parameter = 'IgnoreBots'");
echo "&rarr; <b>IgnoreBots</b>: 1 ignores the bots, 0 counts their kills, any other value (-1 too) is 0; a bot never counts towards MinPlayers<br />";
$db->query("
    UPDATE hlstats_Players p
    JOIN hlstats_PlayerUniqueIds u ON u.playerId = p.playerId
    SET p.hideranking = 1
    WHERE u.uniqueId LIKE 'BOT%' AND p.hideranking IN (0, 3)
");
echo "&rarr; bots are out of the rankings<br />";
ob_flush();
flush();

$dbversion = 95;
echo "Updating database schema version.<br />";
$db->query("UPDATE hlstats_Options SET `value` = '$dbversion' WHERE `keyname` = 'dbversion'");

?>
