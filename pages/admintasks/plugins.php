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

if ($auth->userdata['acclevel'] < 100) {
    die ('Access denied!');
}

/*
 * Plugins: the folders of plugins/hlstatsz/ (includes/plugins.php). Each is switched on or off here, and its link put
 * in the top menu of the site or taken out of it, at the position the admin gives it there: STATS is always first (0),
 * then the plugins and the site's own links (HLstats Settings > Top Menu Links) by their positions (topMenu()). A link
 * put in the menu without one goes after the last one.
 * The changes a plugin makes to the database (its update.php) are made when it is switched on, and here again after
 * a new release of it was uploaded: when its update.php is not the one that was run. One that did not get to its end
 * is not run again by itself: the admin is told, and tries again from here.
 * The settings of a plugin that is on are its own page of the panel (its admin.php), under Plugins in the menu.
 * Where a plugin that is on shows its part of the page of a player (its player.php) is chosen here: lines in
 * Statistics Summary until the admin says otherwise, a card of its own in Player Information or in Miscellaneous
 * Statistics, or nowhere (pluginHookPlace()). So is its chip under his name (its standing.php), next to his karma:
 * whether it may change it (In good standing then not shown when it has one), stays next to it, or is not shown.
 * And its card on the page of a map (its mapinfo.php): under the card of the map, or not shown.
 * A plugin that is off can be uninstalled: its tables and its settings are taken away (pluginUninstall()), after the
 * admin said yes to the list of them. Its folder stays: deleting it is the admin's.
 * The side of a plugin on the daemon says when it was last running, and what keeps it from working (pluginDaemon()):
 * shown on its card, and a plugin that is only on the daemon (no folder here) is listed at the end.
 */

$h      = fn($text) => htmlspecialchars((string) $text, ENT_QUOTES);
$self   = $g_options['scripturl'] . '?mode=admin&task=plugins';
// Where the part of a plugin on the page of a player can be (its player.php): what the choice is, and what it does
$playerPlaces = array(
    'summary' => array('Lines in Statistics Summary', 'its lines are at the end of Statistics Summary'),
    'info'    => array('A card in Player Information', 'its card is in Player Information'),
    'misc'    => array('A card in Miscellaneous Statistics', 'its card is in Miscellaneous Statistics'),
    'off'     => array('Not shown', 'it is not shown'),
);
// Where its chip under the name of a player is (its standing.php): next to his karma (In good standing, or Banned by
// HLstatsZ), and whether it may change it
$standingPlaces = array(
    'karma' => array('A chip that may change the karma', 'its chip takes the place of In good standing when it has one (Banned by HLstatsZ stays)'),
    'shown' => array('A chip next to the karma', 'its chip is next to the karma, which stays as HLstatsZ has it'),
    'off'   => array('Not shown', 'it is not shown'),
);
// Where its card on the page of a map is (its mapinfo.php): under the card of the map, or nowhere
$mapPlaces = array(
    'shown' => array('A card under the map', 'its card is under the card of the map'),
    'off'   => array('Not shown', 'it is not shown'),
);
$posted = is_string($_POST['plugin_do'] ?? null) ? $_POST['plugin_do'] : '';
$posted = $posted === '' && isset($_POST['plugin_mode']) ? 'cancel' : $posted;

echo '<div class="panel plugins">';

if ($posted !== '' && !pluginTokenOk()) {
    message('warning', 'This form has expired. Open the page again.');
    $posted = '';
}

$all = pluginsAll();

// A database HLstatsZ's updater did not bring to its files yet: the plugins wait for it
if (!pluginTablesReady()) {
    message('warning', 'The database of HLstatsZ is older than its files: the plugins wait for its update. Open <b>Updater</b> in this panel and run it'
        . ' (or Force Update from ' . (int) ($g_options['dbversion'] ?? 93) . ' when it says the database is up to date).');
    $posted = '';
}

// A button of the page: a form of its own, which says what it does and to which plugin
$form = fn($do, $plugin) => '<form method="post" action="' . $h($self) . '">'
    . '<input type="hidden" name="plugin_do" value="' . $do . '">'
    . '<input type="hidden" name="plugin_mode" value="' . $h($plugin['mode']) . '">'
    . '<input type="hidden" name="plugin_token" value="' . pluginToken() . '">';

// The position of the link of a plugin in the top menu; one put in it without one gets the one after the last one
$menuOrder = function ($plugin) {
    if (!pluginMenuOrder($plugin)) {
        pluginMenuOrderSave($plugin, topMenuNext());
    }
    return pluginMenuOrder($plugin);
};

if ($posted !== '' && $posted !== 'cancel') {
    $plugin = $all[is_string($_POST['plugin_mode'] ?? null) ? $_POST['plugin_mode'] : ''] ?? null;
    $name   = $plugin ? '<b>' . $h($plugin['name']) . '</b>' : '';
    $page   = $plugin && pluginFile($plugin, 'page.php');
    $label  = $plugin ? $h(pluginNavLabel($plugin)) : '';
    if (!$plugin) {
        message('warning', 'There is no such plugin in plugins/hlstatsz/ any more.');
    } elseif ($posted === 'on') {
        // Its tables first: a plugin whose database could not be made stays off
        $update = pluginUpdate($plugin);
        if ($update['error'] !== '') {
            message('warning', "$name stays off, its database could not be made: " . $h($update['error']) . '.');
        } elseif (pluginSwitch($plugin['mode'], $page && !$plugin['game'] ? 2 : 1)) {
            $menuAt = $page && !$plugin['game'] ? $menuOrder($plugin) : 0;
            message('success', "$name is on" . (!$page ? '.' : ($plugin['game'] ? ": $label is in the Hub menu of the games it is for." : ": $label is in the top menu of the site, at position $menuAt.")));
        }
    } elseif ($posted === 'off') {
        if (pluginSwitch($plugin['mode'], 0)) {
            message('success', "$name is off: nothing of it runs any more. Its settings and what it kept in the database stay.");
        }
    } elseif ($posted === 'update' && pluginIsOn($plugin['mode'])) {
        $update = pluginUpdate($plugin);
        if ($update['error'] !== '') {
            message('warning', "$name: its database could not be updated: " . $h($update['error']) . '.');
        } else {
            message('success', "$name: its database is up to date" . ($update['done'] ? ' (change ' . implode(', ', $update['done']) . ' made).' : '.'));
        }
    } elseif ($posted === 'uninstall' && !pluginIsOn($plugin['mode'])) {
        // First what it takes away, and a yes for it
        $tables   = pluginTables($plugin, $shared);
        $what     = $tables ? 'its tables <code>' . implode('</code>, <code>', array_map($h, $tables)) . '</code>, with all that is in them, and its settings' : 'its settings';
        $kept     = array_map(fn($table, $other) => '<code>' . $h($table) . '</code> (' . $h($other) . ' makes it too)', array_keys($shared), $shared);
        $external = pluginDatabasesOf($plugin);
        echo '<div class="plugin-card plugin-confirm"><div><b>Uninstall ' . $h($plugin['name']) . '?</b><p>This deletes ' . $what
           . (pluginFile($plugin, 'uninstall.php') ? ', and what its uninstall.php takes away' : '') . '.' . ($kept ? ' It keeps ' . implode(', ', $kept) . '.' : '')
           . ' It cannot be undone: a backup of the database first is wise.'
           . ' Its folder stays in <code>plugins/hlstatsz/</code>; switching it on again starts it from nothing.</p>'
           . ($external ? '<p>External database' . (count($external) > 1 ? 's' : '') . ', not HLstatsZ\'s: <code>' . implode('</code>, <code>', array_map($h, $external))
               . '</code>. ' . (count($external) > 1 ? 'They stay' : 'It stays') . ' as ' . (count($external) > 1 ? 'they are' : 'it is') . ', with all that is in '
               . (count($external) > 1 ? 'them' : 'it') . ': an uninstall never touches an external database.</p>' : '')
           . '</div><div class="plugin-buttons">'
           . $form('uninstall_yes', $plugin) . '<button type="submit" class="hlstats-btn is-danger is-solid">Yes, uninstall</button></form>'
           . $form('', $plugin) . '<button type="submit" class="hlstats-btn">Cancel</button></form></div></div>';
    } elseif ($posted === 'uninstall_yes' && !pluginIsOn($plugin['mode'])) {
        // (asked before: the settings that say where they are go with the uninstall)
        $external = pluginDatabasesOf($plugin);
        $done     = pluginUninstall($plugin);
        if ($done['error'] !== '') {
            message('warning', "$name could not be uninstalled: " . $h($done['error']) . ($done['tables'] ? '. Taken away before that: ' . $h(implode(', ', $done['tables'])) : '') . '.');
        } else {
            message('success', "$name is uninstalled" . ($done['tables'] ? ': ' . count($done['tables']) . ' table' . (count($done['tables']) > 1 ? 's' : '') . ' and its settings are deleted.' : ': its settings are deleted.')
                . ($external ? ' Its external database' . (count($external) > 1 ? 's' : '') . ' <code>' . implode('</code>, <code>', array_map($h, $external)) . '</code> '
                    . (count($external) > 1 ? 'stay' : 'stays') . ' as ' . (count($external) > 1 ? 'they were' : 'it was') . '.' : '')
                . ' Delete its folder from <code>plugins/hlstatsz/</code> to have it gone from this list.');
        }
    } elseif ($posted === 'standing' && pluginIsOn($plugin['mode'])) {
        $place = is_string($_POST['plugin_place'] ?? null) ? $_POST['plugin_place'] : '';
        if (isset($standingPlaces[$place]) && pluginHookPlaceSave($plugin, 'standing', $place)) {
            message('success', "$name: under the name of a player, " . $standingPlaces[$place][1] . '.');
        } else {
            message('warning', "$name: its chip under the name of a player could not be saved.");
        }
    } elseif ($posted === 'mapinfo' && pluginIsOn($plugin['mode'])) {
        $place = is_string($_POST['plugin_place'] ?? null) ? $_POST['plugin_place'] : '';
        if (isset($mapPlaces[$place]) && pluginHookPlaceSave($plugin, 'mapinfo', $place)) {
            message('success', "$name: on the page of a map, " . $mapPlaces[$place][1] . '.');
        } else {
            message('warning', "$name: its card on the page of a map could not be saved.");
        }
    } elseif ($posted === 'player' && pluginIsOn($plugin['mode'])) {
        $place = is_string($_POST['plugin_place'] ?? null) ? $_POST['plugin_place'] : '';
        if (isset($playerPlaces[$place]) && pluginHookPlaceSave($plugin, 'player', $place)) {
            message('success', "$name: on the page of a player, " . $playerPlaces[$place][1] . '.');
        } else {
            message('warning', "$name: where it is on the page of a player could not be saved.");
        }
    } elseif (($posted === 'menu' || $posted === 'nomenu') && pluginIsOn($plugin['mode']) && $page && !$plugin['game']) {
        if (pluginSwitch($plugin['mode'], $posted === 'menu' ? 2 : 1)) {
            message('success', $posted === 'menu'
                ? "$label is in the top menu of the site, at position " . $menuOrder($plugin) . '.'
                : "$label is out of the top menu of the site. The page of $name stays open for who has its address.");
        }
    } elseif ($posted === 'order' && pluginState($plugin['mode']) === 2 && $page && !$plugin['game']) {
        if (pluginMenuOrderSave($plugin, $_POST['plugin_order'] ?? '')) {
            message('success', "$label is at position " . pluginMenuOrder($plugin) . ' in the top menu.');
        } else {
            message('warning', "$name: a position in the top menu is a number from 1 to " . TOPMENU_LAST . ' (STATS is 0).');
        }
    }
}

// A new release of a plugin that is on (its update.php is not the one that was run): the changes to the database
// it brought
foreach ($all as $plugin) {
    if (!pluginIsOn($plugin['mode']) || pluginUpdateDue($plugin) !== 'new') {
        continue;
    }
    $update = pluginUpdate($plugin);
    if ($update['error'] !== '') {
        message('warning', '<b>' . $h($plugin['name']) . '</b>: its database could not be updated: ' . $h($update['error']) . '.');
    } elseif ($update['done']) {
        message('success', '<b>' . $h($plugin['name']) . '</b>: its database is up to date (change ' . implode(', ', $update['done']) . ' made).');
    }
}

?>
<style>
.plugins .plugin-card { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin: 0 0 14px; padding: 12px 14px; background: var(--card-bg); border: var(--card-border); border-left: 3px solid var(--sba-warn); border-radius: 6px; }
.plugins .plugin-card.is-on { border-left-color: var(--sba-ok); }
.plugins .plugin-card b { font-size: 14px; }
.plugins .plugin-card p { margin: 4px 0 0; font-size: 13px; line-height: 1.5; }
.plugins .plugin-muted { opacity: .65; }
.plugins .plugin-card .plugin-warn { color: var(--sba-warn); }
.plugins .plugin-buttons { display: flex; flex: none; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }
.plugins .plugin-buttons form { margin: 0; }
.plugins .plugin-card.plugin-confirm { border-left-color: #d73a49; }
.plugins .plugin-card.plugin-confirm code { white-space: nowrap; }
.plugins .plugin-daemon { font-size: 13px; }
.plugins .plugin-place { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin: 8px 0 0; font-size: 13px; }
.plugins .plugin-place select { width: auto; }
.plugins .plugin-place input[type="number"] { width: 70px; }
@media (max-width: 700px) { .plugins .plugin-card { flex-direction: column; align-items: stretch; } .plugins .plugin-buttons { justify-content: flex-start; } }
</style>
<?php
if (!$all && !pluginProblems()) {
    echo '<div class="hlstats-admin-note">No plugin yet. A plugin is a folder in <code>plugins/hlstatsz/</code> of the website.</div>';
}

// The top menu as it is now: STATS, then the plugins and the site's own links by their positions
if ($all) {
    $menuNow = array('<span class="hlstats-topnav-item is-stats"><b>0</b>' . $h(t('nav.contents')) . '</span>');
    foreach (topMenu() as $entry) {
        $menuNow[] = '<span class="hlstats-topnav-item' . ($entry['plugin'] !== '' ? ' is-plugin' : '') . '"><b>' . ($entry['pos'] ?: '&ndash;') . '</b>' . $h($entry['label']) . '</span>';
    }
    echo '<div class="hlstats-admin-note hlstats-topnav-preview"><span class="hlstats-topnav-preview-title">Top menu</span> '
       . '<span class="hlstats-topnav-menu">' . implode('', $menuNow) . '</span>'
       . '<p class="plugin-muted">The plugins in the menu take their place by the position given on their card; your own links, Forum or Donate, by theirs in '
       . '<a href="' . $h($g_options['scripturl'] . '?mode=admin&task=options') . '">HLstats Settings</a> &rsaquo; Top Menu Links. STATS is always first.</p></div>';
}

// What the daemon wrote of the side of a plugin it runs: '' when it never did
$daemonSays = function ($daemon) use ($h) {
    if ($daemon['seen'] <= 0) {
        return '';
    }
    $ago = time() - $daemon['seen'];
    // (not running for three minutes: HLstatsZ is stopped, or this plugin is not in its plugins/hlstatsz/ any more)
    $run = $ago < 180 ? 'running' : '<span class="plugin-warn">last running ' . ($ago < 7200 ? round($ago / 60) . ' minutes' : ($ago < 172800 ? round($ago / 3600) . ' hours' : round($ago / 86400) . ' days')) . ' ago</span>';
    return 'Daemon side' . ($daemon['version'] !== '' ? ' ' . $h($daemon['version']) : '') . ': ' . $run
        . ($daemon['problem'] !== '' && $ago < 180 ? ' &middot; <span class="plugin-warn">&#9888;&#65039; ' . $h($daemon['problem']) . '</span>' : '');
};

foreach ($all as $plugin):
    $state = pluginState($plugin['mode']);
    $page  = (bool) pluginFile($plugin, 'page.php');
    $label = $h(pluginNavLabel($plugin));
    $by    = array_filter(array(
        $plugin['version'] !== '' ? 'version ' . $h($plugin['version']) : '',
        $plugin['author'] !== '' ? 'by ' . $h($plugin['author']) : '',
        $plugin['url'] !== '' ? '<a href="' . $h($plugin['url']) . '" target="_blank" rel="noopener">website</a>' : '',
    ));
    if (!$state) {
        $says = pluginInstalled($plugin) ? 'Off: nothing of it runs. Its tables and settings are kept.' : 'Off: nothing of it runs.';
    } elseif (!$page) {
        $says = 'On. It has no page of its own.';
    } elseif ($plugin['game']) {
        $says = "On: $label is in the Hub menu of the games it is for.";
    } elseif ($state === 2) {
        $says = "On: $label is in the top menu of the site.";
    } else {
        $says = 'On, out of the menu: its page is open for who has its address.';
    }
?>
<div class="plugin-card is-<?= $state ? 'on' : 'off' ?>">
    <div>
        <b><?= $h($plugin['name']) ?></b><?= $by ? ' <span class="plugin-muted">' . implode(' &middot; ', $by) . '</span>' : '' ?>
<?php if ($plugin['description'] !== ''): ?>
        <p class="plugin-muted"><?= $h($plugin['description']) ?></p>
<?php endif; ?>
        <p>
            <?= $says ?>
<?php if ($state && $page): ?>
            &middot; <a href="<?= $h(pluginLink($plugin)) ?>" target="_blank">Open its page</a>
<?php endif; ?>
<?php if ($state && pluginFile($plugin, 'admin.php')): ?>
            &middot; <a href="<?= $h(pluginAdminLink($plugin)) ?>">Settings</a>
<?php endif; ?>
        </p>
<?php if ($state === 2 && $page && !$plugin['game']): ?>
        <?= $form('order', $plugin) ?><p class="plugin-place"><span>Position in the top menu</span>
            <input type="number" name="plugin_order" value="<?= pluginMenuOrder($plugin) ?: '' ?>" min="1" max="<?= TOPMENU_LAST ?>" required aria-label="Its position in the top menu (STATS is 0)">
            <button type="submit" class="hlstats-btn is-small">Save</button></p></form>
<?php endif; ?>
<?php if ($state && ($place = pluginHookPlace($plugin, 'player')) !== ''): ?>
        <?= $form('player', $plugin) ?><p class="plugin-place"><span>On the page of a player</span>
            <select name="plugin_place" aria-label="Where it is on the page of a player">
<?php foreach ($playerPlaces as $value => list($choice)): ?>
                <option value="<?= $value ?>"<?= $value === $place ? ' selected' : '' ?>><?= $choice ?></option>
<?php endforeach; ?>
            </select>
            <button type="submit" class="hlstats-btn is-small">Save</button></p></form>
<?php endif; ?>
<?php if ($state && ($place = pluginHookPlace($plugin, 'standing')) !== ''): ?>
        <?= $form('standing', $plugin) ?><p class="plugin-place"><span>Under the name of a player</span>
            <select name="plugin_place" aria-label="Its chip under the name of a player">
<?php foreach ($standingPlaces as $value => list($choice)): ?>
                <option value="<?= $value ?>"<?= $value === $place ? ' selected' : '' ?>><?= $choice ?></option>
<?php endforeach; ?>
            </select>
            <button type="submit" class="hlstats-btn is-small">Save</button></p></form>
<?php endif; ?>
<?php if ($state && ($place = pluginHookPlace($plugin, 'mapinfo')) !== ''): ?>
        <?= $form('mapinfo', $plugin) ?><p class="plugin-place"><span>On the page of a map</span>
            <select name="plugin_place" aria-label="Its card on the page of a map">
<?php foreach ($mapPlaces as $value => list($choice)): ?>
                <option value="<?= $value ?>"<?= $value === $place ? ' selected' : '' ?>><?= $choice ?></option>
<?php endforeach; ?>
            </select>
            <button type="submit" class="hlstats-btn is-small">Save</button></p></form>
<?php endif; ?>
<?php if ($daemon = $daemonSays(pluginDaemon($plugin))): ?>
        <p class="plugin-daemon"><?= $daemon ?></p>
<?php endif; ?>
<?php if ($state && pluginUpdateDue($plugin) === 'failed'): ?>
        <p class="plugin-warn">&#9888;&#65039; The last update of its database did not get to its end: its update.php is to be looked at, then tried again.</p>
<?php endif; ?>
    </div>
    <div class="plugin-buttons">
<?php if (!$state): ?>
        <?= $form('on', $plugin) ?><button type="submit" class="hlstats-btn is-primary">Switch on</button></form>
<?php if (pluginInstalled($plugin)): ?>
        <?= $form('uninstall', $plugin) ?><button type="submit" class="hlstats-btn is-danger">Uninstall</button></form>
<?php endif; ?>
<?php else: ?>
<?php if (pluginUpdateDue($plugin) === 'failed'): ?>
        <?= $form('update', $plugin) ?><button type="submit" class="hlstats-btn is-primary">Update its database</button></form>
<?php endif; ?>
<?php if ($page && !$plugin['game']): ?>
        <?= $form($state === 2 ? 'nomenu' : 'menu', $plugin) ?><button type="submit" class="hlstats-btn"><?= $state === 2 ? 'Take out of the menu' : 'Put in the menu' ?></button></form>
<?php endif; ?>
        <?= $form('off', $plugin) ?><button type="submit" class="hlstats-btn">Switch off</button></form>
<?php endif; ?>
    </div>
</div>
<?php
endforeach;

// The plugins the daemon runs that have no folder here (Training, say): nothing to set up on the website
$only = array();
pluginRow('');
foreach (pluginTablesReady() ? array_keys((array) pluginCache('rows')) : array() as $name) {
    $daemon = pluginDaemon(array('mode' => $name));
    if (!isset($all[$name]) && !isset(pluginProblems()[$name]) && ($says = $daemonSays($daemon))) {
        $only[] = '<b>' . $h(ucfirst($name)) . '</b>: ' . $says;
    }
}
if ($only) {
    echo '<div class="hlstats-admin-note"><b>On the daemon only</b>, nothing to set up here:<br>' . implode('<br>', $only) . '</div>';
}

foreach (pluginProblems() as $folder => $why):
    // A folder that is not a plugin that can be used; if it was on, it is not any more for the site
?>
<div class="hlstats-admin-note"><b>plugins/hlstatsz/<?= $h($folder) ?></b> cannot be used: <?= $h($why) ?>.</div>
<?php
endforeach;

echo '</div>';
