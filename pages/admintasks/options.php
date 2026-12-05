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

	// While the seasonal themes' days are typed (the script at the end): the dates they make, as the schedule reads them,
	// for every theme (name => the dates beside it), as the days of one can change which one shows today
	if (isset($_GET['season_days'])) {
		$seasons = array();
		foreach (array_keys(themeList(true)) as $name) {
			$days = array();
			foreach (array('on', 'from', 'to') as $field) {
				$value = $_GET[$field][$name] ?? '';
				$days[] = is_string($value) ? str_replace('|', '', $value) : '';
			}
			$seasons[$name] = themeSeason($name, implode('|', $days));
		}
		echo json_encode(array('days' => optionSeasonsDays($seasons, date('Y-m-d'))));
		exit;
	}

?>
	<div class="hlstats-admin-table-wrap hlstats-scrollbar panel">
<?php
message("warning","Options with an asterisk (*) beside them require a restart of the perl daemon to fully take effect.");
	class OptionGroup
	{
		var $title = '';
		var $options = array();

		function __construct($title)
		{
			$this->title = $title;
		}

		function draw ()
		{
			global $g_options;
?>

    <?php printSectionTitle($this->title); ?>
	<table>
		<?php
			foreach ($this->options as $opt)
			{
				$opt->draw();
			}
?>
	</table>
<?php
		}
		
		function update ()
		{
			global $db;
			
			foreach ($this->options as $opt)
			{
				if ($opt->type == 'themes') {
					// The switches post the themes turned on: the option keeps the others, never the site's theme
					$on = array_merge((array) ($_POST[$opt->name] ?? array()), array(themeName($_POST['style'] ?? '')));
					$optval = implode(';', array_diff(array_keys(themeList()), $on));
					if (strlen($optval) > 128) {
						message('warning', 'Too many themes switched off to save them all (128 characters): the style selector was left as it was.');
						continue;
					}
				} elseif ($opt->type == 'seasonal') {
					// By date (empty), off, or a seasonal theme whatever the date
					$value = themeName($_POST[$opt->name] ?? '');
					$optval = ($value === 'off' || isset(themeList(true)[$value])) ? $value : '';
				} elseif ($opt->type == 'awardsets') {
					// A set of award icons that is installed, or none: the icons of each game
					$value  = is_string($_POST[$opt->name] ?? null) ? $_POST[$opt->name] : '';
					$optval = isset(awardSets()[$value]) ? $value : '';
				} elseif ($opt->type == 'seasons') {
					optionSeasons();
					continue;
				} elseif ($opt->type == 'topnav') {
					optionTopnav();
					continue;
				} elseif ($opt->type == 'head') {
					// As written, its lines ending in \n: header.php adds it to the <head> of the site's pages. Not posted
					// (a page of HLstats Settings opened before the files were updated): left as it was
					if (!is_string($_POST[$opt->name] ?? null)) {
						continue;
					}
					$optval = trim(str_replace(array("\r\n", "\r"), "\n", $_POST[$opt->name]));
					optionSave($opt->name, $optval, $opt->opttype, $this->title, HEAD_CODE_MAX);
					continue;
				} elseif ($opt->type == 'logo') {
					// A full http(s) URL as typed (its & stays &), or the name of a file in /hlstatsimg/. Empty: HLstatsZ's
					$optval = trim((string) ($_POST[$opt->name] ?? ''));
					$what = strip_tags(explode('<br', $opt->title)[0]);
					if ($optval !== '' && preg_match('/^https?:\/\//i', $optval)) {
						if (!filter_var($optval, FILTER_VALIDATE_URL) || preg_match('/["\'<>\s]/', $optval)) {
							message('warning', "$this->title: $what: not a valid URL, it was left as it was.");
							continue;
						}
					} elseif ($optval !== '') {
						$optval = basename(str_replace('\\', '/', $optval));
						if (!preg_match('/^[A-Za-z0-9._\- ]+\.(png|jpe?g|gif|svg|webp|avif)$/i', $optval)) {
							message('warning', "$this->title: $what: an image file name (.png, .jpg, .gif, .svg, .webp) or a full URL, it was left as it was.");
							continue;
						}
						if (!is_file(IMAGE_PATH . '/' . $optval)) {
							message('warning', "$this->title: $what: <strong>" . htmlspecialchars($optval) . '</strong> is not in /hlstatsimg/ yet: the HLstatsZ logo shows until it is.');
						}
					}
				} elseif (($this->title == 'Fonts') || ($this->title == 'General') || str_contains($this->title, 'Links')) {
					// as typed (the links of the menu at the top and of the footer: valid_request() would make & &amp;)
					$optval = (string) ($_POST[$opt->name] ?? '');
					$search_pattern  = array('/script/i', '/;/', '/%/');
					$replace_pattern = array('', '', '');
					$optval = preg_replace($search_pattern, $replace_pattern, $optval);
				} else {
					$optval = valid_request($_POST[$opt->name] ?? '', false);
 	 			}
				
				optionSave($opt->name, $optval, $opt->opttype, $this->title . ': ' . strip_tags(explode('<br', $opt->title)[0]));
			}
		}
	}

	// An option's value: its row updated, or added when the install or an update did not create it (who reads it as
	// install.sql has it). $max characters at most: 128, as hlstats_Options.value took them before update 94, Code in
	// <head> HEAD_CODE_MAX. A longer one is left as it was, as is one longer than the database takes yet (not cut short)
	function optionSave($name, $value, $opttype = 2, $title = '', $max = 128)
	{
		global $db;
		$value = (string) $value;
		$what  = $title !== '' ? $title : htmlspecialchars($name);
		if (mb_strlen($value) > $max) {
			message('warning', "$what: longer than $max characters, it was not saved.");
			return;
		}
		if (mb_strlen($value) > 128 && mb_strlen($value) > ($width = optionsWidth())) {
			message('warning', "$what: not saved, the database takes $width characters until it is updated: Admin &rsaquo; Tools &rsaquo; Updater.");
			return;
		}
		$value = $db->escape($value);
		$result = $db->query("SELECT value FROM hlstats_Options WHERE keyname='$name'");
		if ($db->num_rows($result) == 1) {
			$db->query("UPDATE hlstats_Options SET value='$value' WHERE keyname='$name'");
		} else {
			$db->query("INSERT INTO hlstats_Options (keyname, value, opttype) VALUES ('$name', '$value', " . (int) $opttype . ")");
		}
	}

	// How many characters hlstats_Options.value takes: 128 until update 94 widens it to HEAD_CODE_MAX (text: all)
	function optionsWidth()
	{
		global $db;
		$column = $db->fetch_array($db->query("SHOW COLUMNS FROM hlstats_Options LIKE 'value'"));
		$type   = strtolower((string) ($column['Type'] ?? ''));
		return preg_match('/char\((\d+)\)/', $type, $width) ? (int) $width[1] : (str_contains($type, 'text') ? PHP_INT_MAX : 128);
	}

	// The site's own links of the top menu, as posted (topnav[<row>][pos|label|url|new], in the order of the rows): saved
	// as topnav_link1_label, _url, _new, _pos, topnav_link2..., in that order, the ones of before taken away
	// (topMenuLinks()). A row without a label and a URL is nothing; one with only one of them, a label longer than 64
	// characters or with < > ", or a URL siteUrlOk() does not take, is left out, and the admin is told. A link without
	// a position gets the one after the last one of the menu (the plugins' and the links'), as + does.
	function optionTopnav()
	{
		global $db;
		$links = array();
		$warn  = array();
		foreach (is_array($_POST['topnav'] ?? null) ? $_POST['topnav'] : array() as $row) {
			$label = is_array($row) ? trim((string) ($row['label'] ?? '')) : '';
			$url   = is_array($row) ? trim((string) ($row['url'] ?? '')) : '';
			$name  = '<b>' . htmlspecialchars($label !== '' ? $label : $url) . '</b>';
			if ($label === '' && $url === '') {
				continue;
			} elseif ($label === '' || $url === '') {
				$warn[] = "$name has no " . ($label === '' ? 'label' : 'URL');
			} elseif (mb_strlen($label) > 64 || preg_match('/[<>"]/', $label)) {
				$warn[] = "$name: a label is 64 characters at most, without &lt; &gt; or quotes";
			} elseif (!siteUrlOk($url)) {
				$warn[] = "$name: its URL is a full address (https://&hellip;) or one on this site (/forum/), without spaces or quotes, 128 characters at most";
			} elseif (count($links) >= TOPMENU_LINKS) {
				$warn[] = "$name: " . TOPMENU_LINKS . ' links at most';
			} else {
				$pos     = filter_var($row['pos'] ?? '', FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => TOPMENU_LAST)));
				$links[] = array('label' => $label, 'url' => $url, 'new' => empty($row['new']) ? '0' : '1', 'pos' => $pos === false ? 0 : $pos);
			}
		}
		$last = 0;
		foreach (array_merge(array_map('pluginMenuOrder', pluginsInMenu()), array_column($links, 'pos')) as $pos) {
			$last = max($last, $pos);
		}
		foreach ($links as $i => $link) {
			if (!$link['pos']) {
				$links[$i]['pos'] = $last = min($last + 1, TOPMENU_LAST);
			}
		}
		$db->query("DELETE FROM hlstats_Options WHERE keyname LIKE 'topnav\\_link%'");
		foreach ($links as $i => $link) {
			foreach ($link as $key => $value) {
				$db->query("INSERT INTO hlstats_Options (keyname, value, opttype) VALUES ('topnav_link" . ($i + 1) . "_$key', '" . $db->escape((string) $value) . "', 2)");
			}
		}
		if ($warn) {
			message('warning', 'Top Menu Links: left out, ' . implode('; ', $warn) . '.');
		}
	}

	// The rows of the site's own links of the top menu, as saved: position, label, URL and new window, a button to take
	// one away; + adds one (up to TOPMENU_LINKS), at the position after the last one. Under them the menu they make with
	// STATS and the links of the plugins (their positions are on their cards in Manage Plugins), as they are typed (the
	// script at the end).
	function optionTopnavDraw()
	{
		global $optiondata;
		$h    = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
		$row  = fn($i, $link) => '<div class="hlstats-topnav-row">'
			. '<input type="number" name="topnav[' . $i . '][pos]" value="' . ($link['pos'] ?: '') . '" min="1" max="' . TOPMENU_LAST . '" aria-label="Position">'
			. '<input type="text" name="topnav[' . $i . '][label]" value="' . $h($link['label']) . '" maxlength="64" placeholder="Label, or a key: link.donate" aria-label="Label">'
			. '<input type="text" name="topnav[' . $i . '][url]" value="' . $h($link['url']) . '" maxlength="128" placeholder="https://&hellip; or /forum/" aria-label="URL" spellcheck="false">'
			. '<label class="hlstats-switch"><input type="checkbox" name="topnav[' . $i . '][new]" value="1"' . ($link['new'] ? ' checked' : '') . '>'
			. '<span class="hlstats-switch-ui"></span>New window</label>'
			. '<button type="button" class="hlstats-btn is-small is-danger" data-topnav-remove aria-label="Take this link away">&times;</button></div>';
		$plugins = array();
		foreach (pluginsInMenu() as $plugin) {
			$plugins[] = array('label' => pluginNavLabel($plugin), 'pos' => pluginMenuOrder($plugin));
		}
		echo '<div class="hlstats-topnav-links" id="opt_topnav" data-max="' . TOPMENU_LINKS . '" data-last="' . TOPMENU_LAST . '" data-stats="' . $h(t('nav.contents')) . '" data-plugins="' . $h(json_encode($plugins)) . '">'
			. '<div class="hlstats-topnav-head" aria-hidden="true"><span>Position</span><span>Label</span><span>URL</span></div>'
			. '<div class="hlstats-topnav-rows">';
		// In the order of the menu (usort keeps the order of their numbers at the same position), those without one last
		$links = topMenuLinks($optiondata);
		usort($links, fn($a, $b) => ($a['pos'] ?: TOPMENU_LAST + 1) <=> ($b['pos'] ?: TOPMENU_LAST + 1));
		foreach ($links as $i => $link) {
			echo $row($i, $link);
		}
		echo '</div><template>' . $row('__row__', array('pos' => 0, 'label' => '', 'url' => '', 'new' => true)) . '</template>'
			. '<div class="hlstats-topnav-foot"><button type="button" class="hlstats-btn is-small" data-topnav-add>+ Add a link</button>'
			. '<span class="hlstats-topnav-count"></span></div>'
			. '<div class="hlstats-topnav-preview"><span class="hlstats-topnav-preview-title">The menu</span> <span class="hlstats-topnav-menu"></span></div>'
			. '</div>';
	}

	// The schedule of the seasonal themes (option season_<name>: on|first day|last day). A day that is the theme's own
	// is saved empty: a new version of the theme brings its days. A day that cannot be read keeps the one of before
	function optionSeasons()
	{
		global $g_options;
		$year = (int) date('Y');
		$on = (array) ($_POST['season_on'] ?? array());
		foreach (themeList(true) as $e => $ename) {
			$key = "season_$e";
			if (strlen($key) > 32) {
				continue;
			}
			$before = array_pad(explode('|', (string) ($g_options[$key] ?? '')), 3, '');
			$own = themeSeason($e)['own'];
			$days = array();
			foreach (array('from', 'to') as $i => $field) {
				$day = strtolower(trim(preg_replace('/\s+/', ' ', (string) ($_POST["season_$field"][$e] ?? ''))));
				$day = substr(preg_replace('#[^a-z0-9 /.,+-]#', '', $day), 0, 60);
				if ($day === strtolower($own[$i])) {
					$day = '';
				} elseif ($day !== '' && seasonDay($day, $year) === false) {
					message('warning', htmlspecialchars("$ename: \"$day\" is not a day it can read, the day of before is kept."));
					$day = $before[$i + 1];
				}
				$days[] = $day;
			}
			optionSave($key, (in_array($e, $on, true) ? '1' : '0') . "|$days[0]|$days[1]");
		}
	}

	// The dates beside each seasonal theme, name => html. $seasons: name => its days, as themeSeason() gives them
	function optionSeasonsDays($seasons, $today)
	{
		$showing = themeSeasonOn($today, $seasons);
		$html = array();
		foreach ($seasons as $name => $season) {
			$html[$name] = optionSeasonDays($name, $season, $today, $showing);
		}
		return $html;
	}

	// The dates of a theme's season now or next, for its row: 'Now · Nov 10 – Nov 12, 2026' on the one that shows
	// today By date; on another one whose days have today, the one that shows instead under them; or which of its days
	// cannot be read. $showing: the theme that shows today By date
	function optionSeasonDays($name, $season, $today, $showing)
	{
		$year = (int) substr($today, 0, 4);
		foreach (array('from' => 'first', 'to' => 'last') as $field => $which) {
			if (seasonDay($season[$field], $year) === false) {
				return "<span class=\"hlstats-admin-error\">Its $which day cannot be read</span>";
			}
		}
		list($first, $last) = optionSeasonNext($season, $today);
		if ($first === false) {
			return '<span class="hlstats-admin-error">Its days cannot be read</span>';
		}
		// Jul 3, 2027 for one day. A narrow row cuts the span between its dates, never in one: Dec 1, 2026 – / Jan 5, 2027
		$date = fn($day, $format) => str_replace(' ', '&nbsp;', date($format, strtotime($day)));
		$span = ($first === $last ? '' : $date($first, substr($first, 0, 4) !== substr($last, 0, 4) ? 'M j, Y' : 'M j') . ' &ndash; ')
			. $date($last, 'M j, Y');
		if (!$season['on'] || $first > $today || $showing === '') {
			return $span;
		}
		if ($showing === $name) {
			return '<strong>Now</strong>&nbsp;&middot; ' . $span;
		}
		return $span . '<span class="hlstats-season-instead">' . htmlspecialchars(themeList(true)[$showing] ?? $showing) . ' shows today</span>';
	}

	// The days of a theme's season now or next ('Y-m-d'), false, false when they cannot be read
	function optionSeasonNext($season, $today)
	{
		$year = (int) substr($today, 0, 4);
		foreach (array($year - 1, $year, $year + 1) as $y) {
			list($first, $last) = seasonDays($season, $y);
			if ($first === false) {
				break;
			}
			if ($last >= $today) {
				return array($first, $last);
			}
		}
		return array(false, false);
	}

	class Option
	{
		var $name;
		var $title;
		var $type;
		var $opttype;

		// $opttype: who reads the option, 0 the daemon, 1 the daemon and the web, 2 the web (hlstats.pl reads <= 1,
		// getOptions() >= 1)
		function __construct($name, $title, $type, $opttype = 2)
		{
			$this->name = $name;
			$this->title = $title;
			$this->type = $type;
			$this->opttype = (int) $opttype;
		}

		function draw()
		{
			global $g_options, $optiondata, $db;

			// The site's own links of the top menu: their rows under the title, the whole width
			if ($this->type == 'topnav') {
				echo '<tr><td class="hlstats-main-task left hlstats-topnav-cell" colspan="2">' . $this->title;
				optionTopnavDraw();
				echo '</td></tr>';
				return;
			}
			// The site's own scripts and meta tags: the code as saved, the whole width under the title
			if ($this->type == 'head') {
				$example = "<script async src=\"https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-…\" crossorigin=\"anonymous\"></script>\n"
					. "<meta name=\"google-site-verification\" content=\"…\">";
				echo '<tr><td class="hlstats-main-task left hlstats-head-cell" colspan="2">' . $this->title
					. "<textarea name=\"$this->name\" id=\"opt_$this->name\" class=\"hlstats-head-code\" rows=\"8\" maxlength=\"" . HEAD_CODE_MAX . '"'
					. ' spellcheck="false" autocomplete="off" aria-label="Code in &lt;head&gt;" placeholder="' . htmlspecialchars($example) . '">'
					. htmlspecialchars($optiondata[$this->name] ?? '') . '</textarea></td></tr>';
				return;
			}
?>
					<tr>
						<td class="hlstats-main-task left">
                        <?= $this->title ?>
						</td>
						<td class="right"><?php
			switch ($this->type)
			{
				case 'textarea':
					echo "<textarea name=\"$this->name\" cols=\"35\" rows=\"4\" wrap=\"virtual\">";
					echo htmlspecialchars(html_entity_decode($optiondata[$this->name] ?? ''));
					echo '</textarea>';
					break;
					
				case 'styles':
					echo "<select name=\"$this->name\" id=\"hlzSiteTheme\" style=\"width: 100%\">";
					foreach (themeList() as $e => $ename) {
						$sel = ($e == optionTheme()) ? ' selected="selected"' : '';
						echo "<option value=\"$e\"$sel>$ename</option>";
					}
					echo '</select>';
					break;

				// The icons of the awards and ribbons: of each game (empty), or one set for every game (awardSets())
				case 'awardsets':
					$saved = (string) ($optiondata[$this->name] ?? '');
					echo "<select name=\"$this->name\" style=\"width: 100%\">";
					echo '<option value="">Game folders</option>';
					foreach (awardSets() as $set) {
						$sel = ($set === $saved) ? ' selected="selected"' : '';
						echo '<option value="' . htmlspecialchars($set) . "\"$sel> " . htmlspecialchars($set) . '</option>';
					}
					echo '</select>';
					break;

				// On posts 1, off the hidden 0 before it
				case 'switch':
					$on = ($optiondata[$this->name] ?? '') == 1 ? ' checked' : '';
					echo "<input type=\"hidden\" name=\"$this->name\" value=\"0\">"
						. "<label class=\"hlstats-switch\"><input type=\"checkbox\" name=\"$this->name\" id=\"opt_$this->name\" value=\"1\"$on aria-label=\"" . htmlspecialchars(strip_tags(explode('<br', $this->title)[0])) . '">'
						. '<span class="hlstats-switch-ui"></span></label>';
					break;

				// A switch per theme: on = offered by the style selector. The site's theme is always on
				case 'themes':
					$hidden = explode(';', $optiondata[$this->name] ?? '');
					echo "<div class=\"hlstats-switch-list\" id=\"opt_$this->name\">";
					foreach (themeList() as $e => $ename) {
						$site = ($e == optionTheme());
						$on   = ($site || !in_array($e, $hidden)) ? ' checked' : '';
						echo "<label class=\"hlstats-switch\"><input type=\"checkbox\" name=\"{$this->name}[]\" value=\"$e\"$on" . ($site ? ' aria-disabled="true"' : '') . '>'
							. "<span class=\"hlstats-switch-ui\"></span>$ename</label>";
					}
					echo '</div>';
					break;

				// By date (empty): each seasonal theme on its days (the schedule, 'seasons'); off; or one whatever the date
				case 'seasonal':
					$value = (string) ($optiondata[$this->name] ?? '');
					$choices = array('' => '📅 By date', 'off' => 'Off');
					foreach (themeList(true) as $e => $ename) {
						$choices[$e] = "$ename, whatever the date";
					}
					echo "<select name=\"$this->name\" id=\"opt_$this->name\" style=\"width: 100%\">";
					foreach ($choices as $e => $ename) {
						$sel = ((string) $e === $value) ? ' selected="selected"' : '';
						echo '<option value="' . htmlspecialchars((string) $e) . "\"$sel>" . htmlspecialchars($ename) . '</option>';
					}
					echo '</select>';
					break;

				// The schedule: per seasonal theme, a switch (in By date), its first and last day (empty: the theme's
				// own, the placeholder) and the days they make, now or next
				case 'seasons':
					$list = themeList(true);
					$today = date('Y-m-d');
					$seasons = array();
					foreach ($list as $e => $ename) {
						$seasons[$e] = themeSeason($e, $optiondata["season_$e"] ?? '');
					}
					$dates = optionSeasonsDays($seasons, $today);
					echo "<div class=\"hlstats-season-list\" id=\"opt_$this->name\">";
					foreach ($list as $e => $ename) {
						$saved = array_pad(explode('|', (string) ($optiondata["season_$e"] ?? '')), 3, '');
						$season = $seasons[$e];
						$days = $dates[$e];
						$on = $season['on'] ? ' checked' : '';
						echo '<div class="hlstats-season">'
							. "<label class=\"hlstats-switch\"><input type=\"checkbox\" name=\"season_on[]\" value=\"$e\"$on><span class=\"hlstats-switch-ui\"></span>$ename</label>";
						foreach (array('from' => 'First day', 'to' => 'Last day') as $field => $what) {
							$i = $field === 'from' ? 0 : 1;
							echo "<input type=\"text\" name=\"season_{$field}[$e]\" value=\"" . htmlspecialchars(trim($saved[$i + 1])) . '"'
								. ' placeholder="' . htmlspecialchars($season['own'][$i]) . "\" maxlength=\"60\" aria-label=\"$ename: $what\" />";
						}
						echo "<span class=\"hlstats-season-days\">$days</span></div>";
					}
					echo $list ? '</div>' : 'None installed</div>';
					if ($list) {
						$year = (int) date('Y');
						$help = array(
							'december 1'                  => 'A date, its month in letters (<b>dec 1</b>, <b>1 december</b>)',
							'fourth thursday of november' => 'A weekday of a month: <b>first</b>, <b>second</b>, <b>third</b>, <b>fourth</b> or <b>last</b>',
							'easter'                      => 'Easter Sunday, a different day every year',
							'easter -7 days'              => 'Days or weeks before (<b>-</b>) or after (<b>+</b>) any of these',
							'july 4 +1 week'              => '',
						);
						echo '<div class="hlstats-season-help"><div class="hlstats-season-help-title">How to write a day</div><dl>';
						foreach ($help as $rule => $what) {
							echo "<dt>$rule</dt><dd>$what</dd><dd class=\"hlstats-season-help-date\">" . date('M j, Y', strtotime(seasonDay($rule, $year))) . '</dd>';
						}
						echo '</dl><p>Empty: the theme\'s own day, in grey. A last day before the first is in the next year: '
							. '<b>december 1</b> to <b>january 5</b>. The dates beside each theme change as you type.</p></div>';
					}
					break;

				// The signature's accent: a swatch per color (sigAccents(), by number), or random
				case 'accent':
					$value = (string) ($optiondata[$this->name] ?? '');
					$accents = sigAccents();
					if (!isset($accents[$value])) {
						$value = 'random';
					}
					echo "<div class=\"hlstats-accent-list\" id=\"opt_$this->name\" role=\"radiogroup\">";
					foreach ($accents + array('random' => '') as $n => $hex) {
						$on = ((string) $n === $value) ? ' checked' : '';
						$dot = $hex !== '' ? " style=\"background: #$hex\"" : '';
						echo "<label class=\"hlstats-accent\"><input type=\"radio\" name=\"$this->name\" value=\"$n\"$on>"
							. '<span class="hlstats-accent-dot' . ($hex !== '' ? '' : ' is-random') . "\"$dot></span>" . ($hex !== '' ? $n : 'Random') . '</label>';
					}
					echo '</div>';
					break;

				// The site's own logo: a file in /hlstatsimg/ or a full URL, and what it shows (siteLogo(), as the header has it)
				case 'logo':
					$value = html_entity_decode((string) ($optiondata[$this->name] ?? ''), ENT_QUOTES);
					echo "<input type=\"text\" name=\"$this->name\" id=\"opt_$this->name\" value=\"" . htmlspecialchars($value, ENT_QUOTES)
						. '" maxlength="128" placeholder="HLstatsZ logo" />';
					$src = siteLogo($this->name, $value);
					echo '<div class="hlstats-logo-preview">'
						. ($src !== '' ? '<img src="' . htmlspecialchars($src, ENT_QUOTES) . '" alt="" style="max-height: 45px; max-width: 100%; margin-top: 6px">'
						               : '<span class="hlstats-name">' . ($value === '' ? 'HLstatsZ logo' : 'Not found: the HLstatsZ logo shows') . '</span>')
						. '</div>';
					break;

				case 'select':
					echo "<select name=\"$this->name\">";
					$result = $db->query("SELECT `value`,`text` FROM hlstats_Options_Choices WHERE keyname='$this->name' ORDER BY isDefault desc");
					while ($rowdata = $db->fetch_array($result)) {
						if ($rowdata['value'] == ($optiondata[$this->name] ?? '')) {
							echo '<option value="'.$rowdata['value'].'" selected="selected">'.$rowdata['text'];
						} else {
							echo '<option value="'.$rowdata['value'].'">'.$rowdata['text'];
						}
					}
					echo '</select>';
					break;
					
				default:
					// a quote in the value stays in it; 128 characters, as hlstats_Options.value keeps
					echo "<input type=\"text\" name=\"$this->name\" value=\"";
					echo htmlspecialchars(html_entity_decode($optiondata[$this->name] ?? ''));
					echo '" maxlength="128" />';
			}
						?></td>
					</tr>
<?php
		}
	}

	// The site's theme as saved (themeSite() reads the options of before the save)
	function optionTheme()
	{
		global $optiondata;
		$name = themeName($optiondata['style'] ?? '');
		return isset(themeList()[$name]) ? $name : 'default';
	}

	$optiongroups = array();

	// The bans pages of SourceBans and AMXBans are a plugin, with their own settings (Plugins > HLZBans: where players
	// report a player and appeal a ban too); a forum is a link of the top menu (Top Menu Links, below)
	$optiongroups[0] = new OptionGroup('⚙️ Site Settings');
	$optiongroups[0]->options[] = new Option('sitename', '🌐 Site Name', 'text');
	$optiongroups[0]->options[] = new Option('siteurl', '🌐 Site URL', 'text');
	$optiongroups[0]->options[] = new Option('nav_globalchat', '🔗 Show Chat nav-link', 'select');
	$optiongroups[0]->options[] = new Option('nav_cheaters', '🔗 Show Banned Players nav-link', 'select');
	$optiongroups[0]->options[] = new Option('map_dlurl', '🔗 Map Download URL<br /><span class="hlstats-name">%GAME%</span> = gamecode (optional sub folder).<br>https://yoursite.com/fastdl/%GAME%/ &rarr; https://yoursite.com/fastdl/tf2/<br> Leave blank to suppress download link.', 'text');
	$optiongroups[0]->options[] = new Option('sigbackground', '🏛️ Default accent color of the forum signature<br />The card shows the banner art of the game; the accent is the color of the rank. Random: one of the 11, picked each time the card is drawn', 'accent');
	
	$optiongroups[30] = new OptionGroup('🤩 Visual style settings');
    if (isset($g_options['Language']))
	$optiongroups[30]->options[] = new Option('Language', '🔤 Languages Selection<br />Semicolon-separated list of language codes to enable (e.g. <strong>us;fr;es</strong>). Max 15.<br /> Leave blank for English only or write your preferred language.', 'text');
	$optiongroups[30]->options[] = new Option('style', '🎨 Site theme<br />What visitors see until they pick another one in the style selector', 'styles');
	$optiongroups[30]->options[] = new Option('display_style_selector', '🎨 Style selector<br />Visitors can pick their own theme in the header', 'switch');
	$optiongroups[30]->options[] = new Option('styles_hidden', '🎨 Themes in the style selector<br />A theme switched off is no longer offered. The site theme stays on', 'themes');
	$optiongroups[30]->options[] = new Option('style_seasonal', '🎃 Seasonal theme<br />Every visitor sees it, with a <strong>Seasonal theme</strong> switch in the footer to go back to their own theme. <strong>By date</strong>: each one on its days, below. Or one now, whatever the date', 'seasonal');
	$optiongroups[30]->options[] = new Option('seasons', '📅 Seasonal theme days<br />Its first and last day, every year (how to write them: below). A theme switched off is left out of <strong>By date</strong>. When two have the same day, the one that began last shows (the shorter one when they began the same day), then the other one again until its last day', 'seasons');
	$optiongroups[30]->options[] = new Option('bannerdisplay', '🖼️ Show Banner', 'select');
	$optiongroups[30]->options[] = new Option('bannerfile', '🖼️ Banner file name (in /hlstatsimg/) or full banner URL', 'text');
	$optiongroups[30]->options[] = new Option('show_server_load_image', '📈 Show load summaries from all monitored servers', 'select');
	$optiongroups[30]->options[] = new Option('display_gamelist', '🎮 Enable the game list navigation from the sub-menu navigation.', 'select');
	$optiongroups[30]->options[] = new Option('slider', '🎮 Collapse server for each game (only affects games with more than one server)', 'select');
	$optiongroups[30]->options[] = new Option('award_icons', '🏅 Award icons<br />The icons of the awards and ribbons. <strong>Game folders</strong>: each game has its own, in <span class="hlstats-name">/hlstatsimg/games/&lt;game&gt;/</span>. A <strong>set</strong>: one design for every game, a folder of <span class="hlstats-name">/hlstatsimg/awards/</span> with its <span class="hlstats-name">dawards/</span>, <span class="hlstats-name">gawards/</span> and <span class="hlstats-name">ribbons/</span>; an award the set has no icon for keeps the one of its game', 'awardsets');
	$optiongroups[30]->options[] = new Option('gamehome_show_awards', '🏆 Show daily award winners on Game Frontpage', 'select');

	// The site's own logos instead of HLstatsZ's (header.php, footer.php, siteLogo())
	$optiongroups[33] = new OptionGroup('🖼️ Logos');
	$optiongroups[33]->options[] = new Option('logo_top', '🖼️ Top logo<br />Instead of the HLstatsZ logo at the top left. A file name in <span class="hlstats-name">/hlstatsimg/</span> (<strong>mylogo.png</strong>) or a full URL (<strong>https://...</strong>). Shown 45px high at most (320px wide). Empty: the HLstatsZ logo', 'text');
	$optiongroups[33]->options[] = new Option('logo_top_mark', '📱 Top logo on narrow screens<br />Shown instead of the top logo on screens 600px wide or less, 36px high at most: a square icon fits best. Empty: the top logo above, scaled down (the HLstatsZ mark when the top logo is HLstatsZ\'s)', 'text');
	$optiongroups[33]->options[] = new Option('logo_footer', '🖼️ Footer logo<br />Instead of the HLZ logo at the bottom left, 45px high at most (240px wide). Empty: the HLZ logo', 'text');

	// The site's own links in the menu at the top, among the plugins' by their positions (topMenu(), header.php)
	$optiongroups[32] = new OptionGroup('🔗 Top Menu Links');
	$optiongroups[32]->options[] = new Option('topnav', 'Your own links in the menu at the top: <strong>Forum</strong>, <strong>Donate</strong>, <strong>Discord</strong>&hellip; up to ' . TOPMENU_LINKS . '. <strong>STATS</strong> is always first (0), then the links of the plugins and yours by their positions: the plugins first at the same one (their positions are on their cards in <a href="' . htmlspecialchars($g_options['scripturl'] . '?mode=admin&task=plugins') . '">Manage Plugins</a>). <strong>New window</strong>: the link opens in a new tab, for another site.<br />A label can be a translation key, shown in each visitor\'s language: <span class="hlstats-name">nav.forum</span>, <span class="hlstats-name">nav.sourcebans</span> (BANS), <span class="hlstats-name">link.donate</span>, <span class="hlstats-name">link.rules</span>, <span class="hlstats-name">link.store</span>, <span class="hlstats-name">link.support</span>, <span class="hlstats-name">link.join</span>, <span class="hlstats-name">link.website</span>. Your own keys: <span class="hlstats-name">lang/custom/us.json</span>, <span class="hlstats-name">fr.json</span>... (an update keeps them)', 'topnav');

	$optiongroups[31] = new OptionGroup('🔗 Footer Links');
	$optiongroups[31]->options[] = new Option('footer_link1_label', 'Link 1 &rarr; Label<br />A label can be a translation key, shown in each visitor\'s language: <span class="hlstats-name">link.donate</span>, <span class="hlstats-name">link.rules</span>, <span class="hlstats-name">link.store</span>, <span class="hlstats-name">link.support</span>, <span class="hlstats-name">link.join</span>, <span class="hlstats-name">link.website</span>. Your own keys: <span class="hlstats-name">lang/custom/us.json</span>, <span class="hlstats-name">fr.json</span>... (an update keeps them)', 'text');
	$optiongroups[31]->options[] = new Option('footer_link1_url',   'Link 1 &rarr; URL', 'text');
	$optiongroups[31]->options[] = new Option('footer_link2_label', 'Link 2 &rarr; Label', 'text');
	$optiongroups[31]->options[] = new Option('footer_link2_url',   'Link 2 &rarr; URL', 'text');
	$optiongroups[31]->options[] = new Option('footer_link3_label', 'Link 3 &rarr; Label', 'text');
	$optiongroups[31]->options[] = new Option('footer_link3_url',   'Link 3 &rarr; URL', 'text');

	// The site's own scripts and meta tags, in the <head> of its pages (header.php)
	$optiongroups[34] = new OptionGroup('📜 Code in &lt;head&gt;');
	$optiongroups[34]->options[] = new Option('head_code', 'Your own scripts and meta tags, added as they are to the &lt;head&gt; of every page of the site: <strong>Google AdSense</strong>, <strong>Google Analytics</strong>, a site verification&hellip; An update of HLstatsZ replaces <span class="hlstats-name">pages/header.php</span>, not this. They are left out of the admin panel, so a mistake here can always be fixed. On the site they run for every visitor: only code you trust. ' . HEAD_CODE_MAX . ' characters at most', 'head');

	$optiongroups[35] = new OptionGroup('🌍 GeoIP data & OpenStreetMap settings');
	$optiongroups[35]->options[] = new Option('show_google_map', '🗺️ Show World Map (OpenStreetMap)', 'select');
	$optiongroups[35]->options[] = new Option('countrydata', '🚩 Show features (flag and country) requiring GeoIP data', 'select');
	
	$optiongroups[40] = new OptionGroup('⚡Daemon Settings');
	$optiongroups[40]->options[] = new Option('Mode', '*Sets the player-tracking mode.<br><ul><LI><b>Steam ID</b>     - Recommended for public Internet server use. Players will be tracked by Steam ID.<LI><b>Player Name</b>  - Useful for shared-PC environments, such as Internet cafes, etc. Players will be tracked by nickname. <LI><b>IP Address</b>        - Useful for LAN servers where players do not have a real Steam ID. Players will be tracked by IP Address. </UL>', 'select', 1);
	$optiongroups[40]->options[] = new Option('AllowOnlyConfigServers', '*Allow only servers set up in admin panel to be tracked. Other servers will NOT automatically added and tracked! This is a big security thing', 'select', 0);
	$optiongroups[40]->options[] = new Option('MinActivity', "&rarr; hlstats-awards.pl<br>HLstats will show last player meter activity on the server.<br>No data will be deleted. This is only a nice visual indication (column 'Activity').<br>Default 28 days.", 'text');
	$optiongroups[40]->options[] = new Option('DeleteDays', '&rarr; hlstats-awards.pl<br>HLstats automatically removes older events, keeping only each player\'s most recent days of activity. This is important for performance reasons and common sense.<br>Recommended: 365 - 730 days<br/>🚨 &rarr; Setting to <strong>0</strong> will never delete any events with <a href="https://github.com/SnipeZilla/HLSTATS-2" target="_blank">HLstatsZ</a> ≥ 2.5.4<br>💡 &rarr; <a href="?mode=admin&task=tools_reset"><strong>Full / Partial Reset</strong></a> allows you to reset any events table', 'text', 1);
	$optiongroups[40]->options[] = new Option('Rcon', '*Allow HLstats to send Rcon commands to the game servers', 'select', 0);
	$optiongroups[40]->options[] = new Option('RconIgnoreSelf', '*Ignore (do not log) Rcon commands originating from the same IP as the server being rcon-ed (useful if you run any kind of monitoring script which polls the server regularly by rcon)<br>&rarr; BindIP in hlstats.conf', 'select', 0);
	$optiongroups[40]->options[] = new Option('RconRecord', '*Record Rcon commands to the Admin event table. This can be useful to see what your admins are doing, but if you run programs like PB <br>🚨 &rarr; It will fill your database up with a lot of useless junk', 'select', 0);
	$optiongroups[40]->options[] = new Option('UseTimestamp', '*If no (default), use the current time on the database server for the timestamp when recording events. If yes, use the timestamp provided on the log data.<br>Unless you are processing old log files on STDIN or your game server is in a different timezone than webhost, you probably want to set this to no.', 'select', 0);
	$optiongroups[40]->options[] = new Option('TrackStatsTrend', '*Save how many players, kills etc, are in the database each day and give access to graphical statistics', 'select', 0);
	$optiongroups[40]->options[] = new Option('GlobalBanning', '*Make player bans available on all participating servers. Players who were banned permanently are automatic hidden from rankings', 'select', 0);
	$optiongroups[40]->options[] = new Option('LogChat', '*Log player chat to database', 'select', 0);
	$optiongroups[40]->options[] = new Option('LogChatAdmins', '*Log admin chat to database', 'select', 0);
	$optiongroups[40]->options[] = new Option('GlobalChat', '*Broadcast chat messages through all particapting servers. To all, none, or admins only', 'select', 0);

	$optiongroups[50] = new OptionGroup('Ranking & Point calculation settings');
	$optiongroups[50]->options[] = new Option('rankingtype', '*Ranking type', 'select', 1);
	$optiongroups[50]->options[] = new Option('SkillMaxChange', '*Maximum number of skill points a player will gain from each frag. Default 25', 'text', 0);
	$optiongroups[50]->options[] = new Option('SkillMinChange', '*Minimum number of skill points a player will gain from each frag. Default 2', 'text', 0);
	$optiongroups[50]->options[] = new Option('PlayerMinKills', '*Number of kills a player must have before receiving regular points. (Before this threshold is reached, the killer and victim will only gain/lose the minimum point value) Default 50', 'text', 0);
	$optiongroups[50]->options[] = new Option('SkillRatioCap', '*Cap killer\'s gained skill with ratio using *XYZ*SaYnt\'s method "designed such that an excellent player will have to get about a 2:1 ratio against noobs to hold steady in points"', 'select', 0);

	$optiongroups[60] = new OptionGroup('Proxy Settings');
	$optiongroups[60]->options[] = new Option('Proxy_Key', '*Key to use when sending remote commands to Daemon, empty for disable', 'text', 1);
	$optiongroups[60]->options[] = new Option('Proxy_Daemons', '*List of daemons to send PROXY events from (used for <b>Daemon Control</b> and <b>proxy-daemon.pl</b>), <br>use "," as delimiter, eg &lt;ip&gt;:&lt;port&gt;,&lt;ip&gt;:&lt;port&gt;,... ', 'text');
    
	if (!empty($_POST))
	{
			foreach ($optiongroups as $og)
			{
				$og->update();
			}
			message('success', 'Options updated successfully.');
	}
	
	
	$result = $db->query("SELECT keyname, value FROM hlstats_Options");
	while ($rowdata = $db->fetch_row($result))
	{
		$optiondata[$rowdata[0]] = $rowdata[1];
	}
	
	foreach ($optiongroups as $og)
	{
		$og->draw();
	}
?>
<script>
(() => {
    // The site theme's switch stays on; the theme list only matters with the style selector
    const site     = document.getElementById('hlzSiteTheme');
    const selector = document.getElementById('opt_display_style_selector');
    const themes   = document.getElementById('opt_styles_hidden');
    // aria-disabled, not disabled: the previous site theme is still posted on when the site theme changes
    const lock = () => themes?.querySelectorAll('input').forEach(i => {
        if (i.value === site.value) {
            i.checked = true;
            i.setAttribute('aria-disabled', 'true');
        } else {
            i.removeAttribute('aria-disabled');
        }
    });
    themes?.addEventListener('click', e => {
        if (e.target.matches?.('input[aria-disabled]')) e.preventDefault();
    });
    const dim = () => themes?.classList.toggle('is-off', !selector.checked);
    site?.addEventListener('change', lock);
    selector?.addEventListener('change', dim);
    if (selector) dim();
    // The seasonal themes' days only matter By date
    const seasonal = document.getElementById('opt_style_seasonal');
    const seasons  = document.getElementById('opt_seasons');
    const dimSeasons = () => seasons?.classList.toggle('is-off', seasonal.value !== '');
    seasonal?.addEventListener('change', dimSeasons);
    if (seasonal) dimSeasons();

    // Top Menu Links: + adds a row (up to data-max) at the position after the last one, × takes one away. Under them
    // the menu they make, as the header shows it: STATS, then by position, the plugins first at the same one (topMenu())
    const topnav = document.getElementById('opt_topnav');
    if (topnav) {
        const rows    = topnav.querySelector('.hlstats-topnav-rows');
        const add     = topnav.querySelector('[data-topnav-add]');
        const max     = +topnav.dataset.max;
        const last    = +topnav.dataset.last;
        const plugins = JSON.parse(topnav.dataset.plugins || '[]');
        const html    = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const field   = (row, name) => row.querySelector(`[name$="[${name}]"]`);
        const item    = (pos, label, cls) => `<span class="hlstats-topnav-item${cls}"><b>${pos}</b>${html(label)}</span>`;
        let   added   = 0;
        const draw = () => {
            const links = [...rows.children].map(row => ({
                label: field(row, 'label').value.trim(),
                url:   field(row, 'url').value.trim(),
                pos:   parseInt(field(row, 'pos').value, 10),
            })).filter(link => link.label && link.url);
            const at   = entry => entry.pos >= 1 && entry.pos <= last ? entry.pos : last + 1;
            // (sort keeps the order of the ones it finds equal: the plugins, then the links)
            const menu = plugins.map(p => ({ label: p.label, pos: p.pos, plugin: true }))
                .concat(links.map(link => ({ label: t(link.label), pos: link.pos, plugin: false })))
                .sort((a, b) => at(a) - at(b));
            topnav.querySelector('.hlstats-topnav-menu').innerHTML = item(0, topnav.dataset.stats, ' is-stats')
                + menu.map(entry => item(at(entry) <= last ? entry.pos : '&ndash;', entry.label, entry.plugin ? ' is-plugin' : '')).join('');
            topnav.querySelector('.hlstats-topnav-count').textContent = `${rows.children.length} / ${max}`;
            add.disabled = rows.children.length >= max;
        };
        add.addEventListener('click', () => {
            if (rows.children.length >= max) return;
            rows.insertAdjacentHTML('beforeend', topnav.querySelector('template').innerHTML.replaceAll('__row__', 'new' + (++added)));
            const taken = plugins.map(p => p.pos).concat([...rows.children].map(row => parseInt(field(row, 'pos').value, 10) || 0));
            field(rows.lastElementChild, 'pos').value = Math.min(Math.max(0, ...taken) + 1, last);
            field(rows.lastElementChild, 'label').focus();
            draw();
        });
        rows.addEventListener('click', e => {
            if (e.target.closest('[data-topnav-remove]')) {
                e.target.closest('.hlstats-topnav-row').remove();
                draw();
            }
        });
        rows.addEventListener('input', draw);
        draw();
    }

    // The dates beside the themes, read by the schedule (season_days, at the top) as days are typed or a theme is
    // switched: all of them, as the days of one can change which one shows today
    seasons?.addEventListener('input', e => {
        if (!e.target.closest('.hlstats-season')) return;
        clearTimeout(seasons.timer);
        seasons.timer = setTimeout(async () => {
            const turn = seasons.turn = (seasons.turn || 0) + 1;
            const url  = new URL(seasons.closest('form')?.action || location.href, location.href);
            const rows = new Map();
            url.searchParams.set('season_days', '1');
            seasons.querySelectorAll('.hlstats-season').forEach(row => {
                const theme = row.querySelector('input[name="season_on[]"]');
                rows.set(theme.value, row);
                url.searchParams.set(`on[${theme.value}]`, theme.checked ? '1' : '0');
                url.searchParams.set(`from[${theme.value}]`, row.querySelector('input[name^="season_from"]').value);
                url.searchParams.set(`to[${theme.value}]`, row.querySelector('input[name^="season_to"]').value);
            });
            try {
                const res  = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await res.json();
                if (turn !== seasons.turn) return;
                rows.forEach((row, name) => {
                    if (typeof data.days?.[name] === 'string') row.querySelector('.hlstats-season-days').innerHTML = data.days[name];
                });
            } catch (err) {}
        }, 300);
    });
})();
</script>

</table>

<div class="hlstats-admin-apply">
  <input type="submit" value="Apply" class="submit">
</div>


</div>

