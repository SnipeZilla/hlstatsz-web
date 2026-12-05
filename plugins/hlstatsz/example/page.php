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
 * The page of the plugin: hlstats.php?mode=example, and a second view of it, hlstats.php?mode=example&view=about.
 * It runs where a page of HLstatsZ does, with $db, $g_options, t() and the functions of the site, and with $plugin:
 * this plugin. The site prints its header before, and its footer after.
 */

$h    = fn($text) => htmlspecialchars((string) $text, ENT_QUOTES);
$view = ($_GET['view'] ?? '') === 'about' ? 'about' : '';

echo '<div class="example">';

if ($view === 'about') {
    printSectionTitle(t('example.about.title'));
    echo '<p>' . t('example.about.text', array('{name}' => $h($plugin['name']), '{version}' => $h($plugin['version']))) . '</p></div>';
    return;
}

// A setting an admin saves in the admin panel (admin.php), and what it is before that
$greeting = pluginSetting($plugin, 'greeting');
printSectionTitle($greeting !== '' ? $h($greeting) : t('example.greeting'));

// The visitor
$user = pluginUser();
echo '<p>' . t($user['id64'] !== '' ? 'example.signed.in' : 'example.signed.out') . '</p>';

// The tables of HLstatsZ
$top = max(1, min(50, (int) pluginSetting($plugin, 'top', 5)));
$db->query("
    SELECT p.playerId, p.lastName, p.skill, g.name AS game
    FROM hlstats_Players AS p
    JOIN hlstats_Games AS g ON g.code = p.game AND g.hidden = '0'
    WHERE p.hideranking = 0
    ORDER BY p.skill DESC
    LIMIT $top
");
$players = array();
while ($row = $db->fetch_array()) {
    $players[] = $row;
}

printSectionTitle(t('example.top'));
if (!$players) {
    echo '<p>' . t('example.none') . '</p>';
} else {
    echo '<div class="responsive-table"><table><tbody>';
    foreach ($players as $i => $player) {
        echo '<tr><td class="example-rank">' . ($i + 1) . '</td>'
           . '<td class="left"><a href="' . $h($g_options['scripturl'] . '?mode=playerinfo&player=' . (int) $player['playerId']) . '">' . $h($player['lastName']) . '</a></td>'
           . '<td class="left">' . $h($player['game']) . '</td>'
           . '<td>' . (int) $player['skill'] . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

// The table of the plugin (update.php): how many times the button was pressed (actions.php)
$db->query("SELECT hits FROM hlstats_Example WHERE id = 1");
$hits = (int) ($db->fetch_row()[0] ?? 0);
?>
<form method="post" action="<?= $h(pluginLink($plugin)) ?>" class="example-form">
    <input type="hidden" name="plugin_token" value="<?= pluginToken() ?>">
    <button type="submit" name="example_do" value="hit" class="hlstats-btn is-primary"><?= t('example.button') ?></button>
    <span><?= t('example.hits', array('{hits}' => $hits)) ?></span>
</form>
</div>
