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
 * The part of the plugin on the page of a player (his General tab), where the admin puts it: Admin > Plugins >
 * Manage Plugins. It runs there with $player (the player of the page: playerId, game, lastName, skill...), $game and
 * $place: 'summary' for a line or two at the end of Statistics Summary, 'card' for a card of its own.
 * It returns its lines: array(label, value, tooltip) each, the value as HTML and the rest as text; in a card also its
 * title, a note next to it and a button. Nothing, to show nothing on the page of that player. What it prints is not
 * shown.
 */

// The greeting of the page of the plugin (its setting), to the player
$greeting = pluginSetting($plugin, 'greeting');
$hello    = t('example.player.hello', array(
    '{greeting}' => $greeting !== '' ? $greeting : t('example.greeting'),
    '{name}'     => html_entity_decode((string) $player['lastName'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
));
$line = array(t('example.nav.home'), htmlspecialchars($hello, ENT_QUOTES), t('example.player.tip'));

if ($place === 'summary') {
    return array('lines' => array($line));
}
return array(
    'title' => $plugin['name'],
    'link'  => array(t('example.player.more'), pluginLink($plugin)),
    'lines' => array($line),
);
