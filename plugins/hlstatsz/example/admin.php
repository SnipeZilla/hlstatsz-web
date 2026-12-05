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
 * The settings of the plugin, in the admin panel: Plugins > Example. What is printed here is put in a form that posts
 * back to this file, and only a form of this site, sent by an admin, gets here: $_POST is safe to read.
 */

if (isset($_POST['greeting'])) {
    $saved = pluginSettingSave($plugin, 'greeting', trim((string) $_POST['greeting']))
          && pluginSettingSave($plugin, 'top', max(1, min(50, (int) ($_POST['top'] ?? 5))));
    message($saved ? 'success' : 'warning', $saved ? 'Saved.' : 'Not saved: the greeting is 128 characters at most.');
}

$h = fn($text) => htmlspecialchars((string) $text, ENT_QUOTES);
?>
<div class="panel">
<div class="hlstats-admin-propgroup">
<b>The page</b>
<div class="responsive-table">
<table class="responsive-task">
<tr>
    <td class="left">Greeting:</td>
    <td class="left"><input type="text" name="greeting" value="<?= $h(pluginSetting($plugin, 'greeting')) ?>" maxlength="128" size="40" placeholder="<?= $h(t('example.greeting')) ?>"></td>
</tr>
<tr>
    <td class="left">Players listed:</td>
    <td class="left"><input type="number" name="top" value="<?= (int) pluginSetting($plugin, 'top', 5) ?>" min="1" max="50"></td>
</tr>
</table>
</div>
</div>
<div class="hlstats-admin-apply">
    <input type="submit" value="Apply">
</div>
</div>
