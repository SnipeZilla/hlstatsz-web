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
 * Run before the page starts, when nothing was sent yet: the place to answer a form, then send the visitor back to
 * the page. pluginTokenOk(): the form is one of this site (its hidden field plugin_token).
 */

if (($_POST['example_do'] ?? '') === 'hit' && pluginTokenOk()) {
    $db->query("UPDATE hlstats_Example SET hits = hits + 1 WHERE id = 1");
    header('Location: ' . pluginLink($plugin));
    exit;
}
