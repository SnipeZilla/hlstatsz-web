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
if ( !defined('IN_HLSTATS') ) { die('Do not access this file directly'); }

if ($auth->userdata['acclevel'] < 80) {
    die('Access denied!');
}

/*
 * Missing Award Images: the awards, ribbons and ranks of each game that have no picture of their own, and show
 * award.png (or nothing, for a rank) on the site. Nothing is changed: it lists the file each one is looked for under,
 * the way the pages find them:
 * - a daily award (every award but the ones a plugin gives itself, type Z): awardIcon(), the folder dawards of the
 *   game, then of its real game, then awards/ of a plugin;
 * - a global award (every award): the same in the folder gawards;
 * - a ribbon: ribbonIcon(), the folder ribbons of the game, then of its real game, then ribbons/ of a plugin;
 * - a rank: getImage(), hlstatsimg/ranks/, the same for every game.
 * With a set of icons chosen (HLstats Settings > Award icons), the set is looked in first, and the file to add is
 * the one of the set: one for the daily and the global award.
 * Every game with how many it lacks of each kind, then the list of one game (?in=<game>). ?hidden=1: the hidden games
 * too.
 */

$h       = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
$taskUrl = fn(array $params = array()) => $h($g_options['scripturl'] . '?' . http_build_query(array('mode' => 'admin', 'task' => 'tools_awardimages') + $params));

$only   = isset($_GET['in']) && is_string($_GET['in']) ? $_GET['in'] : '';
$hidden = !empty($_GET['hidden']);

$games = array();
$db->query("SELECT code, name, realgame, hidden FROM hlstats_Games ORDER BY name");
while ($row = $db->fetch_array()) {
    $games[$row['code']] = $row;
}
if ($only !== '' && !isset($games[$only])) {
    $only = '';
}

$none    = IMAGE_PATH . '/award.png';
$set     = awardSet();
$missing = array();   // code of a game => its rows: array(kind, name, code, the file it is looked for under)
$checked = 0;
foreach ($games as $code => $gameRow) {
    if ($only !== '' ? $code !== $only : ($gameRow['hidden'] === '1' && !$hidden)) {
        continue;
    }
    $realgame = (string) $gameRow['realgame'];
    $folder   = IMAGE_PATH . "/games/$code";
    // (with a set, what is missing is added to the set: every game then has it)
    $daily    = $set !== '' ? IMAGE_PATH . "/awards/$set/dawards" : "$folder/dawards";
    $global   = $set !== '' ? IMAGE_PATH . "/awards/$set/dawards" : "$folder/gawards";
    $ribbon   = $set !== '' ? IMAGE_PATH . "/awards/$set/ribbons" : "$folder/ribbons";
    $rows     = array();

    $result = $db->query("SELECT awardType, code, name FROM hlstats_Awards WHERE game = '" . $db->escape($code) . "' ORDER BY name, awardType");
    $awards = array();
    while ($row = $db->fetch_array($result)) {
        $awards[] = $row;
    }
    foreach ($awards as $a) {
        $file = strtolower($a['awardType'] . '_' . $a['code']);
        if ($a['awardType'] !== 'Z') {
            $checked++;
            if (awardIcon($code, $realgame, $a['awardType'], $a['code']) === $none) {
                $rows[] = array('Daily award', $a['name'], $a['code'], "$daily/$file.png");
            }
        }
        $checked++;
        if (awardIcon($code, $realgame, $a['awardType'], $a['code'], 'gawards') === $none) {
            // (in a set, the file of the daily award is the one of the global award too: named once)
            if ($set === '' || $a['awardType'] === 'Z' || end($rows) === false || end($rows)[3] !== "$global/$file.png") {
                $rows[] = array('Global award', $a['name'], $a['code'], "$global/$file.png");
            }
        }
    }

    $result  = $db->query("SELECT ribbonName, image, awardCode FROM hlstats_Ribbons WHERE game = '" . $db->escape($code) . "' ORDER BY awardCode, awardCount, ribbonName");
    $ribbons = array();
    while ($row = $db->fetch_array($result)) {
        $ribbons[] = $row;
    }
    foreach ($ribbons as $r) {
        $checked++;
        if (ribbonIcon($code, $realgame, $r['image']) === $none) {
            $rows[] = array('Ribbon', $r['ribbonName'], $r['awardCode'], (string) $r['image'] === '' ? '(no image is given)' : "$ribbon/{$r['image']}");
        }
    }

    $result = $db->query("SELECT rankName, image FROM hlstats_Ranks WHERE game = '" . $db->escape($code) . "' ORDER BY minKills");
    $ranks  = array();
    while ($row = $db->fetch_array($result)) {
        $ranks[] = $row;
    }
    foreach ($ranks as $r) {
        $checked++;
        if ((string) $r['image'] === '' || !getImage('/ranks/' . $r['image'])) {
            $rows[] = array('Rank', $r['rankName'], '', (string) $r['image'] === '' ? '(no image is given)' : IMAGE_PATH . "/ranks/{$r['image']}.png");
        }
    }

    if ($rows) {
        $missing[$code] = $rows;
    }
}
$total = array_sum(array_map('count', $missing));
?>
<div class="panel">
<div class="hlstats-admin-note">
<p>
    The awards, ribbons and ranks that have no picture: the site shows <code>award.png</code> for them (nothing for a rank).
    Choose a game for its list: each line names the file to add. An award or a ribbon takes the picture of its game, else of its real game, else of
    the plugin that gives it; an <code>.svg</code>, <code>.png</code>, <code>.jpg</code> or <code>.gif</code> will do for an award or a rank,
    a ribbon needs the exact name. Nothing is changed here.
</p>
<p>
    Award icons (HLstats Settings): <b><?= $set !== '' ? 'the set ' . $h($set) : 'game folders' ?></b>.
<?php if ($set !== ''): ?>
    The set is looked in first, then the game: a file added to <code>hlstatsimg/awards/<?= $h($set) ?>/dawards/</code> serves every game, as its daily and its global award.
<?php endif; ?>
</p>
<p>
<?php if ($only !== ''): ?>
    <a href="<?= $taskUrl($hidden ? array('hidden' => 1) : array()) ?>">All games</a> &rsaquo; <b><?= $h($games[$only]['name']) ?></b> &middot;
<?php endif; ?>
    <strong><?= nf($total) ?></strong> missing of <?= nf($checked) ?> looked for<?= $only === '' ? ', in ' . count($missing) . ' ' . (count($missing) === 1 ? 'game' : 'games') : '' ?>.
<?php if ($only === ''): ?>
    <?php if ($hidden): ?>
        <a href="<?= $taskUrl() ?>">Without the hidden games</a>
    <?php else: ?>
        <a href="<?= $taskUrl(array('hidden' => 1)) ?>">With the hidden games</a>
    <?php endif; ?>
<?php endif; ?>
</p>
</div>
<?php
if (!$missing) {
    message('success', 'No picture is missing.');
}
$kinds = array('Daily award' => 'Daily awards', 'Global award' => 'Global awards', 'Ribbon' => 'Ribbons', 'Rank' => 'Ranks');
if ($only === '' && $missing) {
    // Every game: how many of each kind, and the way to its list
?>
<div class="responsive-table">
  <table class="responsive-task">
    <thead>
      <tr>
        <th class="hlstats-main-column left">Game</th>
<?php foreach ($kinds as $label): ?>
        <th class="nowrap"><?= $label ?></th>
<?php endforeach; ?>
        <th class="nowrap">Missing</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($missing as $code => $rows): $counts = array_count_values(array_column($rows, 0)); ?>
      <tr>
        <td class="left" data-label="Game"><span class="hlstats-name"><a href="<?= $taskUrl(array('in' => $code) + ($hidden ? array('hidden' => 1) : array())) ?>"><?= $h($games[$code]['name']) ?></a></span> (<?= $h($code) ?>)</td>
<?php foreach ($kinds as $kind => $label): ?>
        <td class="nowrap" data-label="<?= $label ?>"><?= isset($counts[$kind]) ? nf($counts[$kind]) : '-' ?></td>
<?php endforeach; ?>
        <td class="nowrap" data-label="Missing"><b><?= nf(count($rows)) ?></b></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
} elseif ($missing) {
    $rows = $missing[$only];
?>
<div class="responsive-table">
  <table class="responsive-task">
    <thead>
      <tr>
        <th class="left nowrap">Kind</th>
        <th class="hlstats-main-column left">Name</th>
        <th class="left">Code</th>
        <th class="left">File to add</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($rows as list($kind, $name, $awardCode, $file)): ?>
      <tr>
        <td class="left nowrap" data-label="Kind"><?= $h($kind) ?></td>
        <td class="left" data-label="Name"><span class="hlstats-name"><?= $h($name) ?></span></td>
        <td class="left" data-label="Code"><?= $h($awardCode) ?></td>
        <td class="left" data-label="File to add"><code><?= $h(preg_replace('#^\./#', '', $file)) ?></code></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
}
?>
</div>
