# Plugins of the HLstatsZ website

A plugin adds to the website what HLstatsZ does not have: a page of its own with its link in the top menu, its
settings in the admin panel, its tables in the database. It is a folder here, in `plugins/hlstatsz/`, and nothing
of HLstatsZ is edited to add one.

- **No plugin, no difference.** Without a folder here, the website does what it always did.
- **Off until an admin switches it on.** Off, nothing of a plugin runs.
- **A plugin cannot take the site down.** Its PHP runs on its own page and on its page of the admin panel, its
  `update.php` when an admin switches it on or updates it, and its `player.php` on the page of a player: never on
  the other pages of the site. An error there shows a message in the place of that page (nothing, in the place of
  `player.php`), and the reason is in the PHP error log (`_error.txt` with `DEBUG` in `config.php`).

The daemon has plugins too (`plugins/hlstatsz/` next to `hlstats.pl`, and its own `Readme.md`): what happens in the
game is theirs, what is shown on the website is done here. One plugin can have both sides, see
[With a plugin of the daemon](#with-a-plugin-of-the-daemon).


## For the admin of a site

1. Copy the folder of the plugin into `plugins/hlstatsz/` of the website.
2. **Admin › Plugins › Manage Plugins**: *Switch on*. Its tables are made, its page is open, and its link is at the
   end of the top menu.
3. *Position in the top menu*, on its card, puts it where you want it: `STATS` is always first (0), then the links of
   the plugins and the site's own links (**HLstats Settings › Top Menu Links**: Forum, Donate…) by their positions,
   the plugins first at the same one. The top of **Manage Plugins** shows the menu they make.
4. *Take out of the menu* keeps the page open for who has its address, without the link (its position is kept for
   the next time). *Switch off* closes it all; its settings and what it kept in the database stay for the next time.
5. *Uninstall*, on a plugin that is off, deletes its tables and its settings, after you said yes to the list of
   them. Its external databases (HLZBans: the ones of SourceBans and AMXBans) are never touched, and it says so. Its
   folder stays: delete it yourself to have it gone from the list.

The settings of a plugin that is on are under **Admin › Plugins**, by its name. After uploading a new release of a
plugin, open **Manage Plugins** once: the changes it brings to the database are made there.

A plugin with a part on the page of a player (ELO) shows it in the Statistics Summary of each player once it is on.
**Manage Plugins** moves it to a card of its own in Player Information or in Miscellaneous Statistics, or takes it
off the page. A plugin with a chip under his name (HLZBans: an active ban) shows it in place of *In good standing*
once it is on; **Manage Plugins** puts it next to the karma instead, which then stays as HLstatsZ has it, or takes it
away. *Banned* by HLstatsZ is always shown. A plugin with a card on the page of a map (a heatmap, say) shows it under
the card of the map once it is on; **Manage Plugins** takes it off the page.

`hlzbans/` is the bans pages: the bans, comm blocks and servers of SourceBans / SourceBans++ (Source, CS2) and
AMXBans (GoldSrc), managed by their admins signed in with Steam. Its settings (**Admin › Plugins › HLZBans**) say
where their databases are, a database and the prefix of its tables each, and create them from its `sql/` files;
and where players report a player and appeal a ban.
`matches/` is Matches: tournaments, brackets and the matches the daemon runs (with `Match.plib` on the daemon's
side). `example/` is a small plugin to try and to copy; delete the folder if you do not want it listed.


## The smallest plugin

Two files. The folder is named after the address of the page: `plugins/hlstatsz/hello/` is
`hlstats.php?mode=hello`.

`plugins/hlstatsz/hello/plugin.json`

```json
{
    "name": "Hello",
    "version": "1.0.0",
    "api": 1
}
```

`plugins/hlstatsz/hello/page.php`

```php
<?php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

printSectionTitle('Hello');
echo '<p>' . htmlspecialchars($plugin['name']) . ' says hello.</p>';
```

Switch it on in the admin panel: `HELLO` is at the end of the top menu.

The name of the folder is lowercase letters, digits and `_`, 2 to 16 characters, starting with a letter. It cannot
start with `plugin`, nor be a page of HLstatsZ (`players`, `servers`…).


## The files

Only `plugin.json` is needed. The others are found by their names: add the ones the plugin has a use for.

| File | What it is |
|---|---|
| `plugin.json` | Who the plugin is. |
| `page.php` | Its page, printed between the header and the footer of the site. Asked by a script (`is_ajax()`), it is printed alone. |
| `actions.php` | Run before the page starts, when nothing was sent yet: the place to answer a form and redirect. |
| `subnav.php` | The links of its page: under the top menu, or under its name in the Hub menu when its page is about one game. Returns `array(array(label, address, active), …)`; a row `array(label, array(links…))` is a menu of those links. See [Under the top menu](#under-the-top-menu). |
| `search.php` | The search field of the header on its page: what it finds there. See [Under the top menu](#under-the-top-menu). |
| `games.php` | The games its page is about, for a plugin about one game (`"game": true`): returns their codes, `array('cs2', 'css')`, and its link is in the Hub menu of those games only. Without it, every game. KAST returns the games it is counted for, ELO the games of its rated servers. |
| `admin.php` | Its settings, in the admin panel. |
| `update.php` | Its changes to the database, by number. |
| `uninstall.php` | What an uninstall takes away besides its tables and settings. See [Tables](#tables). |
| `player.php` | Its part of the page of a player: lines in Statistics Summary, or a card. See [On the page of a player](#on-the-page-of-a-player). |
| `standing.php` | A chip under the name of a player on his page, next to his karma: an active ban, say. See [On the page of a player](#on-the-page-of-a-player). |
| `mapinfo.php` | A card of its own on the page of a map, under the card of the map, with its own HTML: a heatmap, say. See [On the page of a map](#on-the-page-of-a-map). |
| `databases.php` | Its external databases, the ones it uses besides HLstatsZ's on its MySQL server: returns their names, `array('sourcebans')`. While the plugin is on, **Tools › Backup** offers them and **Fix encoding** repairs them; **Uninstall** says it keeps them, as it never touches them. |
| `style.css` | Loaded on its page, in the admin panel while the plugin is on, on the page of a player while its part or its chip is there, and on the page of a map while its card is there. |
| `script.js` | Loaded at the end of its page. |
| `lang/us.json` | Its strings, and `lang/<code>.json` for each other language. |
| `awards/<code>.png` | The icon of an award of the plugin (`awards/kast_mvp.png`), in every game: see [With a plugin of the daemon](#with-a-plugin-of-the-daemon). |
| `ribbons/<image>` | The picture of a ribbon of the plugin (`ribbons/kast_mvp_25.png`), in every game: the same. |

Anything else is yours: pictures, more PHP files to `require` from your own (`require __DIR__ . '/lib.php';`).

**Every PHP file starts with the line that keeps it from being run by its address:**

```php
<?php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }
```


## plugin.json

| Key | |
|---|---|
| `name` | The name of the plugin, as the admin panel and the title of the page show it. |
| `version` | Its version. |
| `api` | `1`: the plugin API it was written for. A website with an older API does not load it, and says so. |
| `nav` | The label of its link in the top menu: a text, or the key of one of its strings (`"hello.nav"`) for a label in every language. Without it, the name in capitals. Where the link is in the menu is the admin's choice (Manage Plugins). |
| `game` | `true` when its page is about one game (a ladder of each game): its link is then in the Hub menu of each game (of its games, with a `games.php`), next to Sections (a link of its own when it is the only one), and not in the top menu. Its page gets the game in `$game`, has the links of the game above it, and the list of games leads to the same page for another game (one of its games). |
| `daemon` | The file of its side on the daemon, when it has one: `"Training.plib"`. The admin panel then says, above the settings of the plugin, when that side was never seen, when it is not running any more, and what it says keeps it from working. |
| `author`, `url`, `description` | Shown in the admin panel. |


## In your files

Your PHP runs where a page of HLstatsZ does, so it has what they have:

| | |
|---|---|
| `$plugin` | This plugin: `mode` (the name of its folder), `name`, `version`, `dir`, `nav`, `author`, `description`, `url`. |
| `$db` | The database: `$db->query($sql)`, `$db->fetch_array()`, `$db->fetch_row()`, `$db->num_rows()`, `$db->escape($text)`. |
| `$g_options` | The options of HLstatsZ: `$g_options['scripturl']`, `$g_options['sitename']`… |
| `t('key')` | A string in the language of the visitor: `t('hello.count', array('{n}' => 3))`. |
| `nf($number)` | A number as the site writes them: `1,234`. |
| `is_ajax()` | Whether the page is asked by a script: print your part alone, or JSON then `exit`. |
| `printSectionTitle($title)` | A title as the pages of HLstatsZ have. |
| `message('success' or 'warning', $html)` | In `admin.php`: a message as the admin panel shows them. |

And what is made for plugins:

| | |
|---|---|
| `pluginLink($plugin, array('view' => 'past'))` | The address of your page: `hlstats.php?mode=hello&view=past`. |
| `pluginAdminLink($plugin)` | The address of your settings in the admin panel. |
| `pluginUrl($plugin, 'img/logo.png')` | The address of one of your files for a browser. |
| `pluginSetting($plugin, 'greeting', 'Hello')` | A setting, or the default before one is saved. A setting the daemon side declares needs no default: `pluginSetting($plugin, 'level')`, see [Declared settings](#declared-settings). |
| `pluginSettings($plugin)` | All of them: name => value. |
| `pluginSettingSave($plugin, 'greeting', $value)` | Saves it (`null` deletes it). `false` and nothing saved when the name is not lowercase letters, digits and `_`, or the value is longer than 64 KB. |
| `pluginSettingsDeclared($plugin)` | The settings the daemon side declares: name => `type` (`int`, `number` or `text`), `default`, and for a number `min` and `max`. Empty before that side ever started. |
| `pluginSettingInput($plugin, 'level')` | The field of a declared setting for a form, with what is saved in it: a number box between its bounds, a tick box for a switch, a text box. A second argument is added to it as it is: `'class="wide"'`. |
| `pluginSettingsSave($plugin, $_POST)` | Saves the declared settings a form posted, each between its bounds. A third argument names the ones the form has, when it does not have them all. |
| `pluginDaemon($plugin)` | How its side on the daemon is doing: `seen` (when it was last running, `0` if never), `problem`, `version`. |
| `pluginUser()` | The visitor: `id64` (the SteamID64 of who signed in with Steam, `''` for anyone else) and `admin` (an admin of HLstatsZ). |
| `pluginToken()`, `pluginTokenOk()` | The token of your forms, see [Forms](#forms). |
| `pluginDbVersion($plugin)` | The last change of your `update.php` that was made. |

`htmlspecialchars()` what you print that came from a player, a visitor or the database, and `$db->escape()` what you
put in a statement: your page is a page of the site.

On your page the content is in `<div class="hlstats-contents hello">`. Start the names in `style.css` with the name
of the plugin (`.hello-card`): the sheet shares the page with the site's own.


## Strings

`lang/us.json` holds the strings of the plugin, `lang/fr.json` the ones that are translated to French, and so on
for the languages of the site; a string that is not in the file of a language is shown in English.

```json
{
    "hello.nav":   "HELLO",
    "hello.title": "Hello",
    "hello.count": "{n} players said hello"
}
```

A string is named `<folder>.<name>`: others are left out, so two plugins never share one. `t()` gives them in PHP,
and in `script.js` too. The admin of a site can say any of them another way in the site's own
`lang/custom/<code>.json`, as for the strings of HLstatsZ.


## Settings

A setting is a value of a plugin (64 KB at most), kept by HLstatsZ for it. The pages of the site that are not the
plugin's own do not load them (but the page of a player, for your `player.php`), and the site never shows them: a key
or a password can be one. Its page is `admin.php`: what it prints is put in a form that posts back to it.

```php
<?php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

if (isset($_POST['greeting'])) {
    $saved = pluginSettingSave($plugin, 'greeting', trim($_POST['greeting']));
    message($saved ? 'success' : 'warning', $saved ? 'Saved.' : 'Not saved.');
}
?>
<div class="panel">
    Greeting: <input type="text" name="greeting" maxlength="128"
                     value="<?= htmlspecialchars(pluginSetting($plugin, 'greeting', 'Hello'), ENT_QUOTES) ?>">
    <input type="submit" value="Apply">
</div>
```

Only an admin of all of HLstatsZ gets to `admin.php`, and only with a form of this site: what was posted from
anywhere else is dropped before your file runs. If you print your own `<form>` there, put the token in it
([Forms](#forms)).

### Declared settings

A plugin with a side on the daemon says what its settings are **once**, there: what each is before one is saved,
and the least and the most a number can be (`HLZ::plugin(settings => { level => [2, 1, 5], bots => [1, 0, 1] })` in
its `.plib`, see the guide of the daemon). The daemon writes the list to the database when it loads the plugin,
and your pages read it: no default and no bounds are written here.

```php
<?php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

// (the daemon side says its settings when it starts: none before it ever did)
if (!pluginSettingsDeclared($plugin)) {
    message('warning', 'The settings show here once the daemon side of the plugin has started.');
    return;
}
if (isset($_POST['training_do'])) {
    $saved = pluginSettingsSave($plugin, $_POST);
    message($saved ? 'success' : 'warning', $saved ? 'Saved. HLstatsZ picks it up within a minute.' : 'Not saved.');
}
?>
<div class="panel">
    <input type="hidden" name="training_do" value="save">
    <label>Level <?= pluginSettingInput($plugin, 'level') ?></label>
    <label><?= pluginSettingInput($plugin, 'bots') ?> Against bots</label>
    <input type="submit" value="Apply">
</div>
```

- **`pluginSetting($plugin, 'level')`** is the number the daemon side works with: 2 until one is saved, between 1
  and 5 whatever was saved. On every page of the plugin, not only its settings.
- **`pluginSettingInput()`** gives a number its box with its bounds, a switch (a whole number that is 0 or 1) its
  tick box, a text its text box. The label, the unit and the layout are yours.
- **`pluginSettingsSave($plugin, $_POST)`** saves the declared settings the form posted. A number that is out of
  bounds is brought back in, what is no number is left as it was, and a switch is on when its box was ticked. A box
  that is not ticked is not sent: when the form does not have every setting, name the ones it has
  (`pluginSettingsSave($plugin, $_POST, array('level', 'bots'))`), or the switches it lacks would be switched off.
- **What is not in the list** is saved and read as before, with `pluginSettingSave()` and a default of your own: a
  list of servers, some JSON.
- **`"daemon": "Training.plib"` in `plugin.json`** has the admin panel say, above your settings, when the daemon
  side was never seen, when it stopped running, and what it reports (`HLZ::problem()`): nothing to write for it.


## Where a plugin writes

In its own tables (below), and its settings with `pluginSettingSave()`: nowhere else. The tables of HLstatsZ are
read as much as a plugin needs (players, servers, games), never written: not `hlstats_Options`, not
`hlstats_Players`. What a plugin does to the stats goes through the daemon, which counts it the way it counts the
rest (`HLZ::give_points()`). What HLstatsZ keeps of each plugin (on or off, where its database is, its settings,
where the admin put its part of the page of a player) is in `hlstats_Plugins` and `hlstats_Plugin_Settings`, which
the functions above write for it.


## Tables

`update.php` returns the changes of the plugin to the database, by number:

```php
<?php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

return array(
    1 => "CREATE TABLE IF NOT EXISTS hlstats_Hello (
              playerId int unsigned NOT NULL,
              said int unsigned NOT NULL DEFAULT 0,
              PRIMARY KEY (playerId)
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

    2 => array(
        "ALTER TABLE hlstats_Hello ADD COLUMN lastSaid int unsigned NOT NULL DEFAULT 0",
        "UPDATE hlstats_Hello SET lastSaid = UNIX_TIMESTAMP()",
    ),

    3 => function ($db, $plugin) {
        // anything a statement alone cannot do
    },
);
```

- A change is a statement, a list of statements, or a function.
- Each is made once, in the order of the numbers: when an admin switches the plugin on, and after a new release
  (an `update.php` that is not the one that was run) when an admin opens **Manage Plugins**.
- A release that needs a change adds a number. A change that was released is never edited.
- A change that fails stops there. The plugin stays off if it was being switched on. The admin is told why, and
  tries again from **Manage Plugins** when the file is fixed: that change is then made again from its start, so
  write it to run twice without harm (`CREATE TABLE IF NOT EXISTS`).
- Name your tables `hlstats_<Plugin>…`, so they are with the others in a backup.
- Switching a plugin off deletes nothing.
- **Uninstall** (Manage Plugins, a plugin that is off) deletes the tables your `update.php` makes, found by its
  `CREATE TABLE <name>` as written there, so write the name as it is, not in a variable. A table of HLstatsZ itself is
  never deleted, nor one that another installed plugin makes too (the admin is told it is kept). It also deletes your settings (`<mode>.*`) and the
  note of the changes that were made: switching on again starts from change 1.
- A table whose name is made in code (`"hlstats_Hello_$game"`) is not found that way: your `uninstall.php` takes it
  away. It returns what one change of `update.php` is, run before the tables are deleted:

```php
<?php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

return function ($db, $plugin) {
    $db->query("SHOW TABLES LIKE 'hlstats\\_Hello\\_%'");
    $tables = array();
    while ($row = $db->fetch_row()) {
        $tables[] = $row[0];
    }
    foreach ($tables as $table) {
        $db->query("DROP TABLE `$table`");
    }
};
```


## Forms

A form of your page posts to your page, and `actions.php` answers it before the page starts:

```php
<form method="post" action="<?= htmlspecialchars(pluginLink($plugin)) ?>">
    <input type="hidden" name="plugin_token" value="<?= pluginToken() ?>">
    <button type="submit" name="hello_do" value="say">Say hello</button>
</form>
```

```php
<?php   // actions.php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

if (($_POST['hello_do'] ?? '') === 'say' && pluginTokenOk()) {
    // ... do it ...
    header('Location: ' . pluginLink($plugin));
    exit;
}
```

`pluginTokenOk()` is true for a form of this site, sent by the visitor who was given it. Check it before you change
anything, and check `pluginUser()` when not everyone may.


## Under the top menu

On the page of a plugin, the bar under the top menu is what its `subnav.php` returns: its links, and menus of links.
A plugin whose page is about one game (`"game": true`) keeps the bar of the game there instead: its links are under
its name in the Hub menu, a menu of links as its label with its links under it.
A row `array(label, address, active)` is a link (`active`: the one shown, underlined); a row `array(label,
array(links…))` is a button that opens those links, lit when one of them is:

```php
<?php   // subnav.php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

$view = $_GET['view'] ?? '';
$nav  = array(
    array('Hello',   pluginLink($plugin),                             $view === ''),
    array('Friends', pluginLink($plugin, array('view' => 'friends')), $view === 'friends'),
);
if (pluginUser()['admin']) {
    $nav[] = array('Admin', array(
        array('Greetings', pluginLink($plugin, array('view' => 'greetings')), $view === 'greetings'),
        array('Settings',  pluginAdminLink($plugin),                          false),
    ));
}
return $nav;
```

The search field of the header finds players and clans on every page. On the page of a plugin with a `search.php`, it
finds what the plugin says (the HLZBans plugin: the bans of a player). The form opens the page of the plugin with
`q` (the query) and the `params` it returns:

```php
<?php   // search.php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

return array(
    'params'      => array('view' => 'search'),           // sent with q: hlstats.php?mode=hello&view=search&q=...
    'placeholder' => 'Find a hello',                      // in the empty field
    'value'       => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',   // the query, in the field
    'panel'       => '<p>A name, or a part of one.</p>',  // HTML under the field while it is open
);
```

It runs as `player.php` does (below): what it prints is not shown, what it throws is noted in the PHP error log and
the field finds players then. `placeholder` and `value` are text; `panel` is HTML.


## On the page of a player

`player.php` gives the plugin a part of the page of each player (his General tab). Where it goes is the admin's
choice, in **Manage Plugins**:

| Where | |
|---|---|
| Lines in Statistics Summary | A line or two at the end of Statistics Summary, in Player Information. Where it is until the admin chooses. |
| A card in Player Information | A card of its own, after Statistics Summary. |
| A card in Miscellaneous Statistics | A card of its own, after Forum Signature. |
| Not shown | |

The file has what your other files have (`$plugin`, `$db`, `$g_options`, `t()`…), and `$player`, the player of the
page (`playerId`, `game`, `lastName`, `skill`, `kills`, `deaths`, `hideranking`, `rank_position`…), `$game` (his) and
`$place`: `'summary'` for lines in Statistics Summary, `'card'` for a card. It returns its lines, or nothing to show
nothing on the page of that player:

```php
<?php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

$db->query("SELECT said FROM hlstats_Hello WHERE playerId = " . (int) $player['playerId']);
$said = (int) ($db->fetch_row()[0] ?? 0);
if (!$said) {
    return null;
}
$lines = array(
    array('Hello said', nf($said), 'since he first came'),   // label, value, tooltip
);
if ($place === 'summary') {
    return array('lines' => $lines);
}
return array(
    'title' => 'Hello',                                      // in a card: its title (the name of the plugin without it),
    'note'  => 'all games',                                  // a note next to it,
    'link'  => array('All', pluginLink($plugin)),            // and a button
    'lines' => $lines,
);
```

- A value is HTML: `htmlspecialchars()` what you put in it. The label, the tooltip, the title, the note and the label
  of the button are text, and the site escapes them.
- Three lines at most in Statistics Summary, twelve in a card. In Statistics Summary only the lines are shown, among
  the site's own: give them labels that say what they are (`ELO`, not `Rank`).
- What it prints is not shown, and when it throws nothing is shown in its place (the reason is in the PHP error
  log): the page of a player is never broken by a plugin. Never `exit` there.
- Your strings and your `style.css` are loaded on the page of a player while your part is shown there. Your card has
  the class `<folder>-player` (`.hello-player`).
- It runs each time the General tab of a player is shown: a query or two.
- **The same layout on every page.** A player who has nothing of the plugin yet, in a game the plugin is about, gets
  his part all the same, saying so (`No rated match in this season.`, with what gets him one): his page has it where
  the pages of the others have theirs. Nothing in a game the plugin is not about. `elo/player.php` and
  `kast/player.php` do so.

`elo/player.php` (a line, or a card with a button to the player on the ladder) and `example/player.php` are made
this way.

`standing.php` gives the player a chip of the plugin under his name, on all his tabs, next to his karma (*In good
standing*, or *Banned* by HLstatsZ): a pill, with a tooltip and a link. It gets what `player.php` gets, and
`$steamid64` (his SteamID64, `''` for a LAN player). It returns the chip, or nothing for none:

```php
<?php   // standing.php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

if ($steamid64 === '' || !hello_banned($steamid64)) {
    return null;
}
return array(
    'class' => 'red',                                     // red, orange or green
    'label' => 'Banned by Hello',
    'tip'   => 'Said hello too often',
    'url'   => pluginLink($plugin, array('view' => 'bans')),   // '' for no link
);
```

All of it is text: the site escapes it. In **Manage Plugins** the admin chooses, under the name of a player, whether
your chip *may change the karma* (the first choice: with a chip, *In good standing* is not shown; *Banned* by
HLstatsZ always is), stays *next to the karma*, or is *not shown*. `hlzbans/standing.php` (an active ban of SourceBans
or AMXBans on his Steam ID, linked to its details) is made this way. Your strings and your `style.css` are loaded on
the page of a player while your chip is shown there.


## On the page of a map

`mapinfo.php` gives the plugin a card of its own on the page of each map, under the card of the map (its picture): a
heatmap, say. **Manage Plugins** shows it there until the admin says *Not shown*. The file has what your other files
have, and `$map` (the name of the map), `$game` (its game) and `$realgame` (the real game of that game). It returns
the HTML of its card, or nothing to show nothing on the page of that map:

```php
<?php   // mapinfo.php
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

$db->query("SELECT x, y FROM hlstats_Hello_Spots WHERE game = '" . $db->escape($game) . "' AND map = '" . $db->escape($map) . "'");
$spots = array();
while ($row = $db->fetch_row()) {
    $spots[] = array((int) $row[0], (int) $row[1]);
}
if (!$spots) {
    return null;
}
return array(
    'title' => 'Where they say hello',                 // its title (the name of the plugin without it),
    'note'  => nf(count($spots)) . ' times',            // a note next to it,
    'link'  => array('All maps', pluginLink($plugin)),  // and a button
    'html'  => '<canvas class="hello-heatmap" data-spots="' . htmlspecialchars(json_encode($spots), ENT_QUOTES) . '"></canvas>'
             . '<script src="' . htmlspecialchars(pluginUrl($plugin, 'heatmap.js'), ENT_QUOTES) . '" defer></script>',
);
```

- `html` is HTML as you give it: `htmlspecialchars()` what you put in it. A script of yours is loaded from it
  (`pluginUrl()`), as above: your `script.js` is only on your own page. The title, the note and the label of the
  button are text, and the site escapes them.
- It can also return `lines`, as `player.php` does: twelve at most, under its HTML.
- What it prints is not shown, and when it throws nothing is shown in its place: the page of a map is never broken
  by a plugin. Never `exit` there.
- Your strings and your `style.css` are loaded on the page of a map while your card is shown there. Your card has
  the class `<folder>-map` (`.hello-map`).
- It runs each time the page of a map is shown, not when its table of players turns a page.


## With a plugin of the daemon

A plugin can have a side in the daemon (`plugins/hlstatsz/Training.plib` next to `hlstats.pl`: what happens in the
game) and a side here (`plugins/hlstatsz/training/`: what is shown). Matches is made this way: `matches/` here,
`Match.plib` there. They meet in the database:

- **Its name.** Both sides go by the name of the folder here (`training`). The daemon side says so when its name is
  another: `HLZ::plugin(name => 'Match', site => 'matches', ...)`; without it, its name in lowercase.
- **Settings.** What `pluginSettingSave($plugin, 'level', 2)` saves here, the daemon side reads with
  `HLZ::settings()->{level}`. What each is before one is saved, and its bounds, are said once, in the `.plib`:
  [Declared settings](#declared-settings).
- **Tables.** One side makes them. The daemon's (`HLZ::db_update()`) when the daemon needs them to run, as it
  starts without the website; this side's `update.php` when an admin sets the plugin up here before anything
  happens in the game (Matches), or when they are for the pages only.
- **On and off.** The daemon side reads whether an admin switched the plugin on here: `HLZ::enabled()`.
- **How it is doing.** The daemon says every minute that the daemon side is running, and the plugin says what keeps
  it from working with `HLZ::problem("no Steam key")` (`HLZ::problem('')` when nothing does). **Manage Plugins**
  shows both on its card, the admin panel above the settings of a plugin whose `plugin.json` names its daemon side
  (`"daemon": "Training.plib"`), and `pluginDaemon($plugin)` gives them to its pages.
- **Awards.** The awards the daemon side gives (`HLZ::player_action()`, `HLZ::daily_award()`, `HLZ::give_award()`)
  are on the award pages of the site, with the icon of the same code in `awards/` here: `awards/kast_mvp.png`,
  `awards/kast_assists.png`, `awards/elo_1.png`. One icon for every game, 64×64, `.png` (or `.svg`, `.jpg`, `.gif`).
  A game that has its own for that award shows its own, so an admin can give each game its icon: in
  `hlstatsimg/games/<game>/dawards/` (the Daily Awards, the awards of a player) and `gawards/` (the Global Awards),
  named like the others there, the type of the award and its code: `o_kast_mvp.png` for an award of an action,
  `d_kast_assists.png` for a daily award the plugin counts, `z_elo_1.png` for one it gives itself. Its real game's is
  taken when the game has none; a code without an icon anywhere shows `award.png`. A site that chose a set of icons
  (HLstats Settings › Award icons) looks in the set first: `hlstatsimg/awards/<set>/dawards/`. The icon stays when
  the plugin is switched off: the awards won stay too. The admin renames the daily awards of the plugins and the ones they give
  themselves, or takes them off, in Game Settings › Plugin Awards.
- **Ribbons.** The ribbons the daemon side adds (`HLZ::add_ribbon()`) have their picture in `ribbons/` here, by the
  name it gave each: `ribbons/kast_mvp_25.png` (64×64). A game that has a picture of that name in
  `hlstatsimg/games/<game>/ribbons/` shows its own; then its real game's; else `award.png`.
- **The icon of an award on your pages.** Take it the same way, and the icon an admin gave a game is on your pages
  too: `awardIcon($game, $realgame, 'Z', 'elo_1', 'gawards')`, or `array('gawards', 'dawards')` to look in both (the
  medals of ELO). The picture of a ribbon: `ribbonIcon($game, $realgame, 'kast_mvp_25.png')`.


## Good to know

- The link of a plugin is in the top menu at the position the admin gives it (Manage Plugins): `STATS` is always
  first (0), then the plugins and the site's own links (HLstats Settings › Top Menu Links) by their positions, the
  plugins first at the same one. A plugin put in the menu without one goes after the last one.
- When the links of the top menu do not fit on one line, the ones that do not, the last ones first, go under a hamburger.
- On the page of a plugin, the bar under the top menu is its `subnav.php`, or empty, and the search field of the
  header its `search.php`, or the site's.
- A plugin with `"game": true` is among the pages of a game: `hlstats.php?mode=<mode>&game=<game>`, with the links of that game
  above it, and its link in the Hub menu next to Sections (its `subnav.php` under its name there, on its page): of each
  game, or of the games its `games.php` returns, and on its own page.
- On the other pages of the site, a plugin that is on costs the reading of its `plugin.json`, of the label of its
  link and of its position in the menu, and none of its PHP runs; on the page of a player, its `player.php` and its
  `standing.php` when it has them there; on the page of a map, its `mapinfo.php`; on the pages of a game, its
  `games.php`.
- A few errors cannot be caught by anyone in PHP (a function declared twice, no memory left). The page of the
  plugin is then cut short instead of showing the message, and it is still that page only.
- A folder that cannot be used (no `plugin.json`, a name that cannot be an address, a plugin written for a newer
  API) is listed in **Manage Plugins** with the reason.
- `"api": 1` is a promise both ways: files and functions are added to the plugin API, never renamed or taken
  away, so a plugin written for API 1 keeps working.
