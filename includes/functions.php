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

if (!defined('IN_HLSTATS')) {
	die('Do not access this file directly.');
}

/**
Secure Cookie
*/
function myCookie($name, $value, $lifetime)
{
    $path = dirname($_SERVER['SCRIPT_NAME']);
    if ($path === '.' || $path === '\\' || $path === '/') {
        $path = '/';
    } else {
        $path = rtrim($path, '/\\') . '/';
    }

    setcookie($name, $value, [
        'expires'  => $lifetime,
        'path'     => $path,
        'domain'   => "",
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

/**
 * getOptions()
 * 
 * @param bool $exit false: without options (no table, an empty one), return false instead of an error page
 * @return Array All the options from the options/perlconfig table
 */
function getOptions($exit = true)
{
	global $db;
	$options = array();
	$result  = $db->query("SELECT `keyname`,`value` FROM hlstats_Options WHERE opttype >= 1", $exit);
	while ($result && ($rowdata = $db->fetch_row($result)))
	{
		$options[$rowdata[0]] = $rowdata[1];
	}
	if ( !count($options) )
	{
		if (!$exit) {
			return false;
		}
		error('Warning: Could not find any options in table <b>hlstats_Options</b>, database <b>' .
			DB_NAME . '</b>. Check HLstats configuration.');
	}
	return $options;
}

/*
 * The site's own scripts and meta tags (HLstats Settings > Code in <head>, option head_code), which header.php adds to
 * the <head> of the site's pages: HEAD_CODE_MAX characters at most, as hlstats_Options.value takes them from update 94
 * (128 before it)
 */
const HEAD_CODE_MAX = 8192;

/**
 * Themes: styles/themes/<name>/<name>.css on top of hlstatsz.css, with an optional <name>.js; 'default' is
 * hlstatsz.css alone. Seasonal themes (Halloween, Noel...) are in styles/themes/seasonal/<name>/, with <name>.php (its
 * days: 'season'), and show for everybody on their days (option style_seasonal empty, the schedule: themeSeason()), or
 * one the admin switches on whatever the date; each visitor can switch it off from the footer (cookie seasonal_off).
 * Option styles_hidden lists the themes the style selector leaves out. (The graphs are drawn by Chart.js, in the text
 * color of the theme.)
 */
function themeName($value)
{
	$name = preg_replace('/\.css$/', '', (string) $value);
	return preg_match('/^[A-Za-z0-9_-]{1,32}$/', $name) ? $name : '';
}

// The themes installed, name => label: Default and the others in styles/themes, or with $seasonal the seasonal ones
function themeList($seasonal = false)
{
	static $lists = array();
	if (!isset($lists[$seasonal])) {
		$dir = $seasonal ? 'styles/themes/seasonal' : 'styles/themes';
		$themes = array();
		foreach (glob("$dir/*", GLOB_ONLYDIR) ?: array() as $path) {
			$name = basename($path);
			if (themeName($name) === $name && $name !== 'default' && is_file("$path/$name.css")) {
				$themes[$name] = ucwords(strtolower(str_replace('_', ' ', $name)));
			}
		}
		asort($themes);
		$lists[$seasonal] = $seasonal ? $themes : array('default' => 'Default') + $themes;
	}
	return $lists[$seasonal];
}

// The folder of an installed theme, '' for Default and for a theme that is not there
function themePath($name)
{
	$name = themeName($name);
	foreach (array(false, true) as $seasonal) {
		if ($name !== 'default' && isset(themeList($seasonal)[$name])) {
			return $seasonal ? "styles/themes/seasonal/$name" : "styles/themes/$name";
		}
	}
	return '';
}

// The site's theme (option style), Default when it is not installed
function themeSite()
{
	global $g_options;
	$name = themeName($g_options['style'] ?? '');
	return isset(themeList()[$name]) ? $name : 'default';
}

// The themes the style selector offers, name => label: the site's theme always
function themeAllowed()
{
	global $g_options;
	$hidden = array_diff(explode(';', $g_options['styles_hidden'] ?? ''), array(themeSite()));
	return array_diff_key(themeList(), array_flip($hidden));
}

// The seasonal theme on now, '' for none. Option style_seasonal: empty, the one whose days are today (the schedule);
// 'off', none; a seasonal theme, that one whatever the date
function themeSeasonal()
{
	global $g_options;
	static $seasonal = null;
	if ($seasonal === null) {
		$value = (string) ($g_options['style_seasonal'] ?? '');
		if ($value === '') {
			$seasonal = themeSeasonOn(date('Y-m-d'));
		} else {
			$name = themeName($value);
			$seasonal = isset(themeList(true)[$name]) ? $name : '';
		}
	}
	return $seasonal;
}

// The days of a seasonal theme in the schedule: 'on' (in the schedule), 'from' and 'to' (its first and last day, as
// seasonDay() reads them), 'own' (the days the theme comes with: 'season' in its <name>.php). The admin's are in
// option season_<name>, 'on|first day|last day', or in $saved: a day left empty is the theme's own
function themeSeason($name, $saved = null)
{
	global $g_options;
	static $own = array();
	if (!isset($own[$name])) {
		$theme = array();
		$file = "styles/themes/seasonal/$name/$name.php";
		if (themeName($name) === $name && is_file($file)) {
			include $file;
		}
		$own[$name] = array_pad(array_map('strval', array_slice((array) ($theme['season'] ?? array()), 0, 2)), 2, '');
	}
	$set = array_pad(explode('|', (string) ($saved ?? $g_options["season_$name"] ?? '')), 3, '');
	return array(
		'on'   => $set[0] !== '0',
		'from' => trim($set[1]) !== '' ? trim($set[1]) : $own[$name][0],
		'to'   => trim($set[2]) !== '' ? trim($set[2]) : $own[$name][1],
		'own'  => $own[$name],
	);
}

// The seasonal theme of a day ('Y-m-d'), '' for none: of the seasonal themes in the schedule, the one whose days have
// it. When two have it, the one that began last, or the one that ends first when they began the same day: the other
// one shows again after it. $seasons: name => its days as themeSeason() gives them, the saved schedule when null
function themeSeasonOn($date, $seasons = null)
{
	if ($seasons === null) {
		$seasons = array();
		foreach (array_keys(themeList(true)) as $name) {
			$seasons[$name] = themeSeason($name);
		}
	}
	$year = (int) substr($date, 0, 4);
	$on = $began = $ends = '';
	foreach ($seasons as $name => $season) {
		if (!$season['on']) {
			continue;
		}
		foreach (array($year - 1, $year) as $y) {
			list($first, $last) = seasonDays($season, $y);
			if ($first !== false && $first <= $date && $date <= $last
				&& ($first > $began || ($first === $began && $last < $ends))) {
				$on = $name;
				$began = $first;
				$ends = $last;
			}
		}
	}
	return $on;
}

// The first and last day ('Y-m-d') of a theme's season that begins in a year, false, false when a day cannot be read.
// A last day before the first is the next year's (december 1 to january 5)
function seasonDays($season, $year)
{
	$first = seasonDay($season['from'], $year);
	$last = seasonDay($season['to'], $year);
	if ($first === false || $last === false) {
		return array(false, false);
	}
	if ($last < $first) {
		$last = seasonDay($season['to'], $year + 1);
	}
	return array($first, $last);
}

// A day of a year ('Y-m-d'), false when it is not one of these (HLstats Settings shows them): a date, its month in
// letters ('december 1', 'dec 1st', '1 december'); a weekday of a month ('fourth thursday of november': first,
// second, third, fourth or last); Easter ('easter'); and any of them with days or weeks before or after ('easter
// -7 days', 'july 4 +1 week'). Nothing else: '12/01' is the 1st of December for some, the 12th of January for others
function seasonDay($rule, $year)
{
	static $months = array('jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6,
		'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12);
	$month = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sept?(?:ember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
	$rule = preg_replace('/\s+/', ' ', strtolower(trim((string) $rule)));

	// the days before or after, apart: strtotime() reads 'fourth thursday of november +3 days' but not -3 days
	$move = '';
	if (preg_match('/^(.+?) ?([+-]) ?(\d{1,3}) ?(days?|weeks?)$/', $rule, $m)) {
		$rule = $m[1];
		$move = $m[2] . $m[3] . ' ' . $m[4];
	}

	if ($rule === 'easter') {
		$day = strtotime(easterDay($year) . ' 12:00');
	} elseif (preg_match("/^(?:($month) (\\d{1,2})(?:st|nd|rd|th)?|(\\d{1,2})(?:st|nd|rd|th)? ($month))$/", $rule, $m)) {
		$n = $months[substr($m[1] !== '' ? $m[1] : $m[4], 0, 3)];
		$d = (int) ($m[2] !== '' ? $m[2] : $m[3]);
		if (!checkdate($n, $d, $year)) {
			return false;
		}
		$day = mktime(12, 0, 0, $n, $d, $year);
	} elseif (preg_match("/^(first|second|third|fourth|last|1st|2nd|3rd|4th) ((?:mon|tues|wednes|thurs|fri|satur|sun)day) of ($month)$/", $rule, $m)) {
		$nth = strtr($m[1], array('1st' => 'first', '2nd' => 'second', '3rd' => 'third', '4th' => 'fourth'));
		$day = strtotime("$nth $m[2] of $m[3]", mktime(12, 0, 0, 1, 1, $year));
	} else {
		return false;
	}
	if ($day !== false && $move !== '') {
		$day = strtotime($move, $day);
	}
	return $day === false ? false : date('Y-m-d', $day);
}

// Easter Sunday of a year ('Y-m-d'), Gregorian calendar (the anonymous algorithm: no calendar extension needed)
function easterDay($year)
{
	$a = $year % 19;
	$b = intdiv($year, 100);
	$c = $year % 100;
	$h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
	$l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
	$m = intdiv($a + 11 * $h + 22 * $l, 451);
	$month = intdiv($h + $l - 7 * $m + 114, 31);
	$day = ($h + $l - 7 * $m + 114) % 31 + 1;
	return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

// The theme of this visitor: the seasonal theme while one is on (unless they switched it off), else their pick in
// the style selector while the site shows the selector and offers that theme, else the site's theme
function themeCurrent()
{
	global $g_options;
	$seasonal = themeSeasonal();
	if ($seasonal !== '' && ($_COOKIE['seasonal_off'] ?? '') !== $seasonal) {
		return $seasonal;
	}
	$pick = themeName($_COOKIE['style'] ?? '');
	if (($g_options['display_style_selector'] ?? 0) == 1 && isset(themeAllowed()[$pick])) {
		return $pick;
	}
	return themeSite();
}

// Test if flags exists
/**
 * getFlag()
 *
 * @param string $flag
 * @param string $type
 * @return string Either the flag or default flag if none exists
 */
function getFlag($flag, $type='url')
{
	$image = getImage('/flags/'.strtolower($flag ?? ''));
	if ($image)
		return $image[$type];
	else
		return IMAGE_PATH.'/flags/0.png';
}

/**
 * valid_request()
 * 
 * @param string $str
 * @param boolean $numeric
 * @return mixed request
 */
function valid_request($str, $numeric = false)
{
	$search_pattern = array("/[^A-Za-z0-9\[\]*.,=()!\"$%&^`ґ':;ЯІі#+~_\-|<>\/\\\\@{}дцьДЦЬ ]/");
	$replace_pattern = array('');
	if (empty($search_pattern) || count($search_pattern) == 0) return '';
	$str = preg_replace($search_pattern, $replace_pattern, $str);

	if (!$numeric) {
		return htmlspecialchars($str, ENT_QUOTES);
	}

	if (is_numeric($str)) {
		return intval($str);
	}

	return -1;
}

/**
 * TimeStamp()
 * 
 * @param integer $timestamp
 * @return string Formatted Timestamp
 */
function TimeStamp($seconds)
{
    $hours   = floor((int)$seconds / 3600);
    $minutes = floor(((int)$seconds % 3600) / 60);
    $seconds = (int)$seconds % 60;
    return  sprintf("%d:%02d:%02d", $hours, $minutes, $seconds);
}

/**Safe number_format() wrapper */
function nf($value, int $decimals = 0, string $decPoint = '.', string $thousandsSep = ','): string
{
   if ($value === null || $value === '' || !is_numeric($value)) {
        return $decimals > 0
            ? number_format(0, $decimals, $decPoint, $thousandsSep)
            : '0';
   }
   return number_format((float)$value, $decimals, $decPoint, $thousandsSep);
}

/**
 * t()
 * Translate a key using the active language file from lang/<code>.json, over lang/us.json. A site's own strings (the
 * labels of its links, or any string it says another way) go in lang/custom/<code>.json: HLstatsZ does not ship that
 * folder, so an update leaves them, and a key only in lang/custom/us.json shows in every language.
 */
function loadLangStrings(): array
{
    static $strings = null;
    if ($strings === null) {
        global $g_options;
        $base = json_decode(file_get_contents(__DIR__ . '/../lang/us.json'), true) ?? [];
        // The strings of the plugins (includes/plugins.php), where HLstatsZ has none of that name
        $plugins = function_exists('pluginLangStrings');
        if ($plugins) {
            $base += pluginLangStrings('us');
        }

        $configured = !empty($g_options['Language']) ? trim($g_options['Language']) : '';
        if ($configured) {
            $langs = array_values(array_filter(
                array_slice(array_map('trim', explode(';', $configured)), 0, 15),
                fn($l) => preg_match('/^[a-z]{2}$/', $l)
            ));
            $cookie = isset($_COOKIE['lang']) ? preg_replace('/[^a-z]/', '', $_COOKIE['lang']) : '';
            $lang = in_array($cookie, $langs) ? $cookie : ($langs[0] ?? 'us');
        } else {
            $lang = 'us';
        }

        if ($lang !== 'us') {
            $file = __DIR__ . '/../lang/' . $lang . '.json';
            $overlay = file_exists($file)
                ? (json_decode(file_get_contents($file), true) ?? [])
                : [];
            if ($plugins) {
                $overlay += pluginLangStrings($lang);
            }
            $strings = array_merge($base, $overlay);
        } else {
            $strings = $base;
        }
        // The site's own strings (lang/custom/<code>.json): its English ones where the language says nothing else,
        // then the language's own
        foreach (array_unique(array('us', $lang)) as $code) {
            $file = __DIR__ . '/../lang/custom/' . $code . '.json';
            $own  = is_file($file) ? json_decode(file_get_contents($file), true) : null;
            if (is_array($own)) {
                $strings = array_merge($strings, $code === 'us' && $lang !== 'us' ? array_diff_key($own, $overlay) : $own);
            }
        }
    }
    return $strings;
}

function t(string $key, array $vars = []): string
{
    $str = loadLangStrings()[$key] ?? $key;
    return $vars ? strtr($str, $vars) : $str;
}

/**
 * formatDate()
 * Returns a fully localized date+time string using the active language's locale.
 * Requires the PHP intl extension; falls back to date() if not available.
 *
 * @param int    $timestamp       Unix timestamp
 * @param int    $dateStyle       IntlDateFormatter::FULL|LONG|MEDIUM|SHORT|NONE  (default FULL)
 * @param int    $timeStyle       IntlDateFormatter::FULL|LONG|MEDIUM|SHORT|NONE  (default SHORT)
 * @param string $fallbackPattern date() format string used when intl is unavailable
 * @return string
 */
function formatDate(
    int    $timestamp,
    int    $dateStyle       = IntlDateFormatter::FULL,
    int    $timeStyle       = IntlDateFormatter::SHORT,
    string $fallbackPattern = 'l j F Y H:i'
): string {
    if (!extension_loaded('intl')) {
        return date($fallbackPattern, $timestamp);
    }

    $locale = t('locale');
    $fmt = new IntlDateFormatter($locale, $dateStyle, $timeStyle);
    return $fmt->format($timestamp);
}

/**
 * error()
 * Formats and outputs the given error message. Optionally terminates script
 * processing.
 * 
 * @param mixed $message
 * @param bool $exit
 * @return void
 */
function error($message, $exit = true)
{
    global $g_options;
?>
    <table style="margin-top:15px;">
        <tr>
            <td class="errorhead">ERROR</td>
        </tr>
        <tr>
            <td class="errortext"><?php echo $message; ?></td>
        </tr>
    </table>
<?php
    if ($exit) {
        if (!is_ajax())
            pageFooter();
        exit;
    }
}


//
// string makeQueryString (string key, string value, [array notkeys])
//
// Generates an HTTP GET query string from the current HTTP GET variables,
// plus the given 'key' and 'value' pair. Any current HTTP GET variables
// whose keys appear in the 'notkeys' array, or are the same as 'key', will
// be excluded from the returned query string.
//

/**
 * makeQueryString()
 * 
 * @param mixed $key
 * @param mixed $value
 * @param mixed $notkeys
 * @return
 */
function makeQueryString($key, $value, $notkeys = array())
{
	if (!is_array($notkeys)) {
		$notkeys = array();
	}

	$querystring = '';
	foreach ($_GET as $k => $v) {
		$v = valid_request($v, false);
		if ($k && $k != $key && !in_array($k, $notkeys)) {
			$querystring .= urlencode($k) . '=' . rawurlencode($v) . '&amp;';
		}
	}

	$querystring .= urlencode($key) . '=' . urlencode($value);

	return $querystring;
}

//
// void pageHeader (array title, array location)
//
// Prints the page heading.
//

/**
 * pageHeader()
 * 
 * @param mixed $title
 * @param mixed $location
 * @return
 */
function pageHeader($title = '', $location = '')
{
	global $db, $g_options;
	if ( defined('PAGE') && PAGE == 'HLSTATS' )
		include (PAGE_PATH . '/header.php');
	elseif ( defined('PAGE') && PAGE == 'INGAME' )
		include (PAGE_PATH . '/ingame/header.php');
}


//
// void pageFooter (void)
//
// Prints the page footer.
//

/**
 * pageFooter()
 * 
 * @return
 */
function pageFooter()
{
	global $g_options;
	if ( defined('PAGE') && PAGE == 'HLSTATS' )
		include (PAGE_PATH . '/footer.php');
	elseif ( defined('PAGE') && PAGE == 'INGAME' )
		include (PAGE_PATH . '/ingame/footer.php');
}

/**
 * getSelect()
 * Returns the HTML for a SELECT box, generated using the 'values' array.
 * Each key in the array should be a OPTION VALUE, while each value in the
 * array should be a corresponding descriptive name for the OPTION.
 * 
 * @param mixed $name
 * @param mixed $values
 * @param string $currentvalue
 * @param string $id  the id of the SELECT, for a <label for>
 * @return The 'currentvalue' will be given the SELECTED attribute.
 */
function getSelect($name, $values, $currentvalue = '', $id = '')
{
	$select = "<select name=\"$name\"" . ($id !== '' ? " id=\"$id\"" : '') . ">\n";

	$gotcval = false;

	foreach ($values as $k => $v)
	{
		$select .= "\t<option value=\"$k\"";

		if ($k == $currentvalue)
		{
			$select .= ' selected="selected"';
			$gotcval = true;
		}

		$select .= ">$v</option>\n";
	}

	if ($currentvalue && !$gotcval)
	{
		// a value that is not in the list can come from the URL: escaped
		$current = htmlspecialchars((string) $currentvalue, ENT_QUOTES);
		$select .= "\t<option value=\"$current\" selected=\"selected\">$current</option>\n";
	}

	$select .= '</select>';

	return $select;
}

/**
 * getLink()
 * 
 * @param mixed $url
 * @param integer $maxlength
 * @param string $type
 * @param string $target
 * @return
 */
 
function getLink($url, $type = 'https://', $target = '_blank')
{
    $urld=parse_url($url, PHP_URL_PATH);
    $encoded_path = array_map('urlencode', explode('/', $path));
    $url = str_replace($path, implode('/', $encoded_path), $url);
    if (filter_var($url, FILTER_VALIDATE_URL)) {

       return sprintf('<a href="%s" target="%s">%s</a>',$url, $target, htmlspecialchars($url, ENT_COMPAT));
    }
    return false;
}

/**
 * getEmailLink()
 * 
 * @param string $email
 * @param integer $maxlength
 * @return string Formatted email tag
 */
function getEmailLink($email, $maxlength = 40)
{
	if (preg_match('/(.+)@(.+)/', $email, $regs))
	{
		if (strlen($email) > $maxlength)
		{
			$email_title = substr($email, 0, $maxlength - 3) . '...';
		}
		else
		{
			$email_title = $email;
		}

		$email = str_replace('"', urlencode('"'), $email);
		$email = str_replace('<', urlencode('<'), $email);
		$email = str_replace('>', urlencode('>'), $email);

		return "<a href=\"mailto:$email\">" . htmlspecialchars($email_title, ENT_COMPAT) . '</a>';
	}

	else
	{
		return '';
	}
}

/**
 * getImage()
 * 
 * @param string $filename
 * @return mixed Either the image if exists, or false otherwise
 */
function getImage($filename)
{
	preg_match('/^(.*\/)(.+)$/', $filename, $matches);
	$relpath = $matches[1];
	$realfilename = $matches[2];
	
	$path = IMAGE_PATH . $filename;
	$url = IMAGE_PATH . $relpath . rawurlencode($realfilename);

	// check if image exists
    if (file_exists($path . '.svg'))
	{
		$ext = 'svg';
	} elseif (file_exists($path . '.png'))
	{
		$ext = 'png';
	} elseif (file_exists($path . '.jpg'))
	{
		$ext = 'jpg';
	} elseif (file_exists($path . '.gif'))
	{
		$ext = 'gif';
	}
	else
	{
		$ext = '';
	}

	if ($ext)
	{
		// PHP before 8.5 reads no size from an SVG
		$size = @getImageSize("$path.$ext") ?: array(0, 0, 0, '');

		return array('url' => "$url.$ext", 'path' => "$path.$ext", 'width' => $size[0], 'height' => $size[1],
			'size' => $size[3]);
	}

    return false;
}

/**
 * awardSets()
 *
 * The sets of award icons that are installed: the folders of hlstatsimg/awards/ (letters, digits, _ and -), each
 * with its own dawards/, gawards/ and ribbons/. One design for every game: hlstatsimg/awards/default/dawards/w_ak47.svg.
 *
 * @return array name => name, sorted
 */
function awardSets()
{
	static $sets = null;
	if ($sets === null) {
		$sets = array();
		foreach (glob(IMAGE_PATH . '/awards/*', GLOB_ONLYDIR) ?: array() as $path) {
			$name = basename($path);
			if (preg_match('/^[A-Za-z0-9_-]{1,32}$/', $name)) {
				$sets[$name] = $name;
			}
		}
		ksort($sets);
	}
	return $sets;
}

/**
 * awardSet()
 *
 * The set of award icons the site uses (the option award_icons, HLstats Settings): '' for none, the icons of each
 * game as before, and for a set that is no longer there.
 *
 * @return string
 */
function awardSet()
{
	global $g_options;
	$set = (string) ($g_options['award_icons'] ?? '');
	return $set !== '' && isset(awardSets()[$set]) ? $set : '';
}

/**
 * awardIcon()
 *
 * The address of the icon of an award: with a set of icons chosen (awardSet()), the one of the set first
 * (hlstatsimg/awards/<set>/dawards/<type>_<code>; a global award takes the one of gawards/ there, else of dawards/,
 * so that a set needs one file an award). Then, and without a set, the one of its game (hlstatsimg/games/<game>/dawards/<type>_<code>, gawards
 * for the global awards), else of its real game, else the one the plugin that gives it has for every game (in its
 * folder: plugins/hlstatsz/<plugin>/awards/<code>, kast/awards/kast_mvp.png), else award.png. An .svg, .png, .jpg or
 * .gif, in that order, as getImage(). So an admin gives an award of a plugin an icon of its own in one game:
 * hlstatsimg/games/css/dawards/o_kast_mvp.png, hlstatsimg/games/cs2/gawards/z_elo_1.png.
 *
 * @param string $game     the code of the game
 * @param string $realgame its real game
 * @param string $type     the type of the award: W, O, P, V, D (a daily award a plugin counts) or Z (one a plugin
 *                         gives itself)
 * @param string $code     its code
 * @param string|array $kind 'dawards' (the daily awards, by default) or 'gawards' (the global ones); or a list of
 *                         them, each in its turn in the folder of the game, then in the one of its real game
 * @return string
 */
function awardIcon($game, $realgame, $type, $code, $kind = 'dawards')
{
	$name = strtolower((string) $type . '_' . (string) $code);
	if (($set = awardSet()) !== '' && preg_match('/^[a-z0-9_-]+$/', $name)) {
		foreach (array_unique(array_merge((array) $kind, array('dawards'))) as $awards) {
			if ($image = getImage("/awards/$set/$awards/$name")) {
				return $image['url'];
			}
		}
	}
	foreach (array_unique(array((string) $game, (string) $realgame)) as $folder) {
		foreach ((array) $kind as $awards) {
			if ($folder !== '' && ($image = getImage("/games/$folder/$awards/$name"))) {
				return $image['url'];
			}
		}
	}

	// The icons of the plugins, by the code of their awards (each plugin has its own codes): read once a page, from
	// every plugin folder there is, on or off, so that an award won keeps its icon
	static $plugins = null;
	if ($plugins === null) {
		$plugins = array();
		$dir = defined('PLUGIN_PATH') ? PLUGIN_PATH : './plugins/hlstatsz';
		$rank = array('svg' => 0, 'png' => 1, 'jpg' => 2, 'gif' => 3);
		foreach (is_dir($dir) ? (scandir($dir) ?: array()) : array() as $plugin) {
			if ($plugin[0] === '.' || !is_dir("$dir/$plugin/awards")) {
				continue;
			}
			$found = array();
			foreach (scandir("$dir/$plugin/awards") ?: array() as $file) {
				if (preg_match('/^([a-z0-9_]+)\.(svg|png|jpg|gif)$/', $file, $m) && (!isset($found[$m[1]]) || $rank[$m[2]] < $found[$m[1]][0])) {
					$found[$m[1]] = array($rank[$m[2]], $file);
				}
			}
			foreach ($found as $awardCode => list(, $file)) {
				// (the first plugin that has it, a new address when the file changes)
				$plugins[$awardCode] ??= "$dir/" . rawurlencode($plugin) . '/awards/' . rawurlencode($file) . '?' . filemtime("$dir/$plugin/awards/$file");
			}
		}
	}
	return $plugins[strtolower((string) $code)] ?? IMAGE_PATH . '/award.png';
}

/**
 * ribbonIcon()
 *
 * The address of the picture of a ribbon (hlstats_Ribbons.image, the name of a file): with a set of icons chosen
 * (awardSet()), the one of the set first (hlstatsimg/awards/<set>/ribbons/<image>); then, and without a set, the one of its game
 * (hlstatsimg/games/<game>/ribbons/<image>), else of its real game, else the one of that name the plugin that adds the
 * ribbon has for every game (in its folder: plugins/hlstatsz/<plugin>/ribbons/<image>, kast/ribbons/kast_mvp_25.png),
 * else award.png. So an admin gives a ribbon of a plugin a picture of its own in one game:
 * hlstatsimg/games/css/ribbons/kast_mvp_25.png.
 *
 * @param string $game     the code of the game
 * @param string $realgame its real game
 * @param string $image    the name of the file
 * @return string
 */
function ribbonIcon($game, $realgame, $image)
{
	$image = (string) $image;
	if ($image === '' || strpos($image, '..') !== false || strpos($image, '\\') !== false) {
		return IMAGE_PATH . '/award.png';
	}
	if (($set = awardSet()) !== '' && is_file(IMAGE_PATH . "/awards/$set/ribbons/$image")) {
		return IMAGE_PATH . "/awards/$set/ribbons/" . implode('/', array_map('rawurlencode', explode('/', $image)));
	}
	foreach (array_unique(array((string) $game, (string) $realgame)) as $folder) {
		if ($folder !== '' && is_file(IMAGE_PATH . "/games/$folder/ribbons/$image")) {
			return IMAGE_PATH . "/games/$folder/ribbons/" . implode('/', array_map('rawurlencode', explode('/', $image)));
		}
	}

	// The pictures of the plugins, by their names (each plugin has its own): read once a page, from every plugin
	// folder there is, on or off, so that a ribbon won keeps its picture
	static $plugins = null;
	if ($plugins === null) {
		$plugins = array();
		$dir = defined('PLUGIN_PATH') ? PLUGIN_PATH : './plugins/hlstatsz';
		foreach (is_dir($dir) ? (scandir($dir) ?: array()) : array() as $plugin) {
			if ($plugin[0] === '.' || !is_dir("$dir/$plugin/ribbons")) {
				continue;
			}
			foreach (scandir("$dir/$plugin/ribbons") ?: array() as $file) {
				if (preg_match('/^[A-Za-z0-9_-][A-Za-z0-9_.-]*\.(svg|png|jpg|gif)$/', $file)) {
					// (the first plugin that has it, a new address when the file changes)
					$plugins[$file] ??= "$dir/" . rawurlencode($plugin) . '/ribbons/' . rawurlencode($file) . '?' . filemtime("$dir/$plugin/ribbons/$file");
				}
			}
		}
	}
	return $plugins[$image] ?? IMAGE_PATH . '/award.png';
}

function getRealGame($game)
{
	global $db;
	$result = $db->query("SELECT realgame, name from hlstats_Games WHERE code='$game'");
	list($realgame, $realname) = $db->fetch_row($result);
    return [$realgame, $realname];
}

function printSectionTitle($title)
{
	echo "<h1>{$title}</h1>";
}

function getStyleText($style)
{
	return "\t<link rel=\"stylesheet\" type=\"text/css\" href=\"./css/$style.css\" />\n";
}

function getJSText($js)
{
	return "\t<script type=\"text/javascript\" src=\"".INCLUDE_PATH."/js/$js.js\"></script> \n";
}

if (!function_exists('file_get_contents')) {
      function file_get_contents($filename, $incpath = false, $resource_context = null)
      {
          if (false === $fh = fopen($filename, 'rb', $incpath)) {
              trigger_error('file_get_contents() failed to open stream: No such file or directory', E_USER_WARNING);
              return false;
          }
  
          clearstatcache();
          if ($fsize = @filesize($filename)) {
              $data = fread($fh, $fsize);
          } else {
              $data = '';
              while (!feof($fh)) {
                  $data .= fread($fh, 8192);
              }
          }
  
          fclose($fh);
          return $data;
      }
}

/**
 * Convert colors Usage:  color::hex2rgb("FFFFFF")
 * 
 * @author      Tim Johannessen <root@it.dk>
 * @version    1.0.1
 */
function hex2rgb($hexVal = '')
{
	$hexVal = preg_replace('[^a-fA-F0-9]', '', $hexVal);
	if (strlen($hexVal) != 6)
	{
		return 'ERR: Incorrect colorcode, expecting 6 chars (a-f, 0-9)';
	}
	$arrTmp = explode(' ', chunk_split($hexVal, 2, ' '));
	$arrTmp = array_map('hexdec', $arrTmp);
	return array('red' => $arrTmp[0], 'green' => $arrTmp[1], 'blue' => $arrTmp[2]);
}

function updateQueryKey(array $keys): string {

    $queryArray = [];

    if (!empty($_SERVER['QUERY_STRING'])) {
        parse_str($_SERVER['QUERY_STRING'], $queryArray);
    }

    if (array_key_exists("type", $queryArray)){
        unset($queryArray["type"]);
    }

    foreach ($keys as $key => $value) {
        if ($value == '' && array_key_exists($key, $queryArray)){
            unset($queryArray[$key]);
        }

        if ($value !== '') {
            $queryArray[$key] = $value;
        }
    }

    return http_build_query($queryArray);

}

function isSteamAdmin(?string $id64): bool
{
	if (!defined('STEAM_ADMIN') || empty(STEAM_ADMIN) || $id64 === null)
	{
		return false;
	}

	return in_array($id64, array_map('strval', (array) STEAM_ADMIN), true);
}

function clearAdminSession(bool $regenerate = true): void
{
	$keys = array('loggedin', 'username', 'password', 'authpasswordhash', 'acclevel', 'authsessionStart');

	foreach ($keys as $key)
	{
		unset($_SESSION[$key]);
	}

	if ($regenerate && session_status() === PHP_SESSION_ACTIVE)
	{
		session_regenerate_id(true);
	}
}

function startAdminSession(array $sessionData): void
{
	clearAdminSession(false);

	if (session_status() === PHP_SESSION_ACTIVE)
	{
		session_regenerate_id(true);
	}

	foreach ($sessionData as $key => $value)
	{
		$_SESSION[$key] = $value;
	}
}

function clearAuthSession(bool $regenerate = true): void
{
	clearAdminSession(false);
	unset($_SESSION['ID64']);

	if ($regenerate && session_status() === PHP_SESSION_ACTIVE)
	{
		session_regenerate_id(true);
	}
}

function Pagination($items, $currentPage, $perpage = 50, $page = 'page', $ajax = true, $id = null, $his = true) {
    // Validate inputs
    $perpage     = max(1, (int)$perpage);
    $totalPages  = max(1, ceil((int)$items / $perpage));
    $currentPage = max(1, min((int)$currentPage, $totalPages));
    $maxLinks    = 3;
    $maxEntries  = min((int)$items, $currentPage*$perpage);
    $entries     = min($maxEntries, (($currentPage-1)*$perpage)+1); 

    $idJs  = $id === null ? 'null' : "'".addslashes($id)."'";
    $hisJs = $his ? 'true' : 'false';

    $updatedQuery = $id ? updateQueryKey([ $page => '', 'ajax' => $id]) : updateQueryKey([ $page => '']);
    $baseUrl = $_SERVER['PHP_SELF'].'?'.$updatedQuery.'&amp;'.$page.'=';

    $html = '<div class="hlstats-pagination">'.
                 '<div class="hlstats-page hlstats-page-entries">'.
                    t('pagination',
                      ["{from}"  => $entries,
                       "{limit}" => $maxEntries,
                       "{total}" => $items]).
                 '</div>'.
                 '<div class="hlstats-page hlstats-pages">';

    // Previous button
    if ($currentPage > 1) {
        
        $html .= '<a href="' . $baseUrl . '1"'.($ajax? ' onclick="Fetch.run(\'' . $baseUrl . '1\','.$idJs.','.$hisJs.');return false;" ': '' ).'><button class="hlstats-page-nav">«</button></a>';
        $html .= '<a href="' . $baseUrl . ($currentPage - 1) . '"'.($ajax? ' onclick="Fetch.run(\'' . $baseUrl . ($currentPage - 1) . '\','.$idJs.','.$hisJs.');return false;" ': '' ).'><button class="hlstats-page-nav">‹</button></a>';
    } else {
        $html .= '<button class="hlstats-page-nav disabled">«</button>';
        $html .= '<button class="hlstats-page-nav disabled"><span>‹</span></button>';
    }

    // Calculate start and end page numbers
    $half = floor($maxLinks / 2);
    $start = max(1, $currentPage - $half);
    $end   = min($totalPages, $start + $maxLinks - 1);

    // Adjust start if we're near the end
    if ($end - $start + 1 < $maxLinks) {
        $start = max(1, $end - $maxLinks + 1);
    }

    // Show first page and ellipsis if needed
    if ($start > 1) {
        $html .= '<a href="' . $baseUrl . '1"'.($ajax? ' onclick="Fetch.run(\'' . $baseUrl . '1\','.$idJs.','.$hisJs.');return false;" ': '' ).'><button class="hlstats-page-button">1</button></a>';
        if ($start > 2) {
            $html .= '<button class="hlstats-page-button disabled"><span>…</span></button>';
        }
    }

    // Page number links
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $currentPage) {
            $html .= '<button class="hlstats-page-button current">' . $i . '</button>';
        } else {
            $html .= '<a href="' . $baseUrl . $i . '"'.($ajax? ' onclick="Fetch.run(\'' . $baseUrl . $i .'\','.$idJs.','.$hisJs.');return false;" ': '' ).'><button class="hlstats-page-button">' . $i . '</button></a>';
        }
    }

    // Show last page and ellipsis if needed
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<button class="hlstats-page-button disabled">…</button>';
        }
        $html .= '<a href="' . $baseUrl . $totalPages . '"'.($ajax? ' onclick="Fetch.run(\'' . $baseUrl . $totalPages .'\','.$idJs.','.$hisJs.');return false;" ': '' ).'><button class="hlstats-page-button">' . $totalPages . '</button></a>';
    }

    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $baseUrl . ($currentPage + 1) . '"'.($ajax? ' onclick="Fetch.run(\'' . $baseUrl . ($currentPage + 1) .'\','.$idJs.','.$hisJs.');return false;" ': '' ).'><button class="hlstats-page-nav">›</button></a>';
        $html .= '<a href="' . $baseUrl . $totalPages . '"'.($ajax? ' onclick="Fetch.run(\'' . $baseUrl . $totalPages .'\','.$idJs.','.$hisJs.');return false;" ': '' ).'><button class="hlstats-page-nav">»</button></a>';
    } else {
        $html .= '<button class="hlstats-page-nav disabled">›</button>';
        $html .= '<button class="hlstats-page-nav disabled">»</button>';
    }

    $html .= '</div></div>';
    return $html;
}

function isSorted($col, $sort, $sortorder) {
   $a = $col == $sort ? ' active' : '';
   $b = $a ? ( strtolower($sortorder) == 'desc' ? ' desc' : ' asc' ) : ' desc';
   return $a.$b;
}

function headerUrl($col, array $key, $id = null)
{
    global $sort, $sortorder;

    $a = (strtolower($sortorder) == 'asc') ? 'desc' : 'asc';
	$idJs  = $id === null ? 'null' : "'".addslashes($id)."'";
    $query = '?'.updateQueryKey([$key[0] => $col, $key[1] => $a, 'ajax' => $id]);
    return '<a href="'.$query.'" onclick="Fetch.run(\'' . $query . '\','.$idJs.');return false;">';
}

function is_ajax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function ToSteam2($steamID64) {
    if (!is_numeric($steamID64) || bccomp($steamID64, '76561197960265728') < 0) {
        return $steamID64;
    }

    $accountID = bcsub($steamID64, '76561197960265728');
    $Y = bcmod($accountID, '2');
    $Z = bcdiv(bcsub($accountID, $Y), '2');

    return "STEAM_0:$Y:$Z";
}

function getAddress() {

    $http = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') 
                || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
                ? "https://" 
                : "http://";

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';

    return $http . $host . $requestUri;
}

function active($modes, $current) {
    return in_array($current, (array)$modes) ? ' active' : '';
}

// 0. none
// 1. city, country
// 2. state, country
// 3. city, state, country
// 4. country
function Location($city='', $state='', $country='', $opt=0): string
{
    $location = [];

    if ($city && ($opt == 1 || $opt == 3) ) {
        $location[] = htmlspecialchars($city, ENT_COMPAT);
    }

    if ($state && ($opt == 2 || $opt == 3)) {
        $location[] = htmlspecialchars($state, ENT_COMPAT);
    }

    if ($country && $opt > 0) {
        $location[] = htmlspecialchars($country, ENT_COMPAT);
    }

    return !empty($location) ? implode(', ', $location) : '(Unknown)';
}

/**
 * A translated form label without its colon ("Kills:" -> "Kills", "Localisation :" -> "Localisation"),
 * for headings, tiles and tooltips.
 */
function tLabel(string $key, array $vars = []): string
{
    return preg_replace('/\s*:\s*$/u', '', t($key, $vars));
}

/**
 * Headline tiles: a grid of small cards, each [label, value, note] (the note may be ''); $class adds to the grid.
 */
function kpiTiles(array $tiles, string $class = ''): void
{
    echo '<div class="hlstats-cards-grid hlstats-kpis' . ($class !== '' ? ' ' . $class : '') . '">' . "\n";
    foreach ($tiles as list($label, $value, $note)) {
        echo '    <div class="hlstats-card hlstats-kpi">'
           . '<div class="hlstats-kpi-label">' . $label . '</div>'
           . '<div class="hlstats-kpi-value">' . $value . '</div>'
           . ($note !== '' ? '<div class="hlstats-kpi-note">' . $note . '</div>' : '')
           . "</div>\n";
    }
    echo "</div>\n";
}

/**
 * The Favorites card of a player or a clan: its most played server and map, and its most used weapon.
 * $fav: 'server_id', 'server_name', 'map', 'weapon' (code), 'weapon_name' (each may be empty);
 * $days: the days of events HLstatsZ keeps (DeleteDays), which the favorites come from.
 */
function profileFavorites(string $game, string $realgame, array $fav, int $days): void
{
    $rows = array();
    if (!empty($fav['server_id'])) {
        $rows[] = array('server', t('th.server'), 'hlstats.php?game=' . urlencode($game) . '&amp;mode=servers&amp;server_id=' . (int) $fav['server_id'],
            htmlspecialchars(html_entity_decode($fav['server_name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_COMPAT), '');
    }
    if (!empty($fav['map'])) {
        $rows[] = array('map', t('th.map'), 'hlstats.php?game=' . urlencode($game) . '&amp;mode=mapinfo&amp;map=' . urlencode($fav['map']),
            htmlspecialchars($fav['map'], ENT_COMPAT), '');
    }
    if (!empty($fav['weapon'])) {
        $image  = getImage('/games/' . $game . '/weapons/' . $fav['weapon']);
        if (empty($image)) {
            $image = getImage('/games/' . $realgame . '/weapons/' . $fav['weapon']);
        }
        $rows[] = array('target', t('th.weapon'), 'hlstats.php?mode=weaponinfo&amp;weapon=' . urlencode($fav['weapon']) . '&amp;game=' . urlencode($game),
            htmlspecialchars($fav['weapon_name'] ?: $fav['weapon'], ENT_COMPAT), $image ? $image['url'] : '');
    }
?>
<section class="hlstats-section hlstats-card">
    <div class="hlstats-card-head">
        <div class="hlstats-card-title"><?= t('favorites') ?></div>
<?php if ($days) { ?>
        <span class="hlstats-card-note"><?= t('last.activity.days', ['{activity}' => $days]) ?></span>
<?php } ?>
    </div>
<?php if (!$rows) { ?>
    <p class="hlstats-no-data center"><em><?= t('not.enough.data') ?></em></p>
<?php } else { ?>
    <div class="hlstats-profile-favs">
<?php foreach ($rows as list($icon, $label, $url, $name, $image)) { ?>
        <div class="hlstats-profile-fav">
            <span class="hlstats-profile-fav-icon"><?= svgIcon($icon, 20) ?></span>
            <span class="hlstats-profile-fav-text">
                <span class="hlstats-profile-fav-label"><?= $label ?></span>
                <a class="hlstats-profile-fav-value" href="<?= $url ?>"><?= $name ?></a>
            </span>
<?php if ($image) { ?>
            <img class="hlstats-profile-fav-image" src="<?= $image ?>" alt="" />
<?php } ?>
        </div>
<?php } ?>
    </div>
<?php } ?>
</section>
<?php
}

/**
 * Inline stroke icon drawn in the text color (24 px grid), for buttons and labels.
 */
function svgIcon(string $name, int $size = 16): string
{
    static $paths = [
        'pin'      => '<path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'copy'     => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
        'check'    => '<path d="m5 12 5 5 9-10"/>',
        'users'    => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0 0-6M21 20a6 6 0 0 0-4-5.6"/>',
        'shield'   => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'list'     => '<path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
        'history'  => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'medal'    => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14 7 22l5-3 5 3-1.5-8"/>',
        'chat'     => '<path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.4A8 8 0 1 1 21 12z"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'server'   => '<rect x="3" y="4" width="18" height="7" rx="1.5"/><rect x="3" y="13" width="18" height="7" rx="1.5"/><path d="M7 7.5h.01M7 16.5h.01"/>',
        'map'      => '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>',
        'target'   => '<circle cx="12" cy="12" r="8"/><path d="M12 2v4M12 18v4M2 12h4M18 12h4"/>',
        'pencil'   => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'x'        => '<path d="M6 6l12 12M18 6 6 18"/>',
        'alert'    => '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    ];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
         . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

function hlstatsSsl()
{
    static $ssl = null;
    if ($ssl !== null) {
        return $ssl;
    }
    $ssl  = array('verify_peer' => true, 'verify_peer_name' => true);
    $file = '';
    foreach (array(ini_get('openssl.cafile'), getenv('SSL_CERT_FILE')) as $given) {
        if (is_string($given) && $given !== '' && is_file($given) && is_readable($given)) {
            $file = $given;
            break;
        }
    }
    if ($file === '' && PHP_OS_FAMILY !== 'Windows') {
        $system = function_exists('openssl_get_cert_locations') ? openssl_get_cert_locations() : array();
        if (is_file((string) ($system['default_cert_file'] ?? '')) || is_dir((string) ($system['default_cert_dir'] ?? ''))) {
            return $ssl;
        }
    }
    $bundled = __DIR__ . '/../vendor/composer/ca-bundle/res/cacert.pem';
    if ($file === '' && is_file($bundled)) {
        $file = realpath($bundled);
    }
    if ($file !== '') {
        $ssl['cafile'] = $file;
    }
    return $ssl;
}

/**
 * The member list of a Steam Community group (SimpleXMLElement holding groupDetails), or null when Steam never gave one.
 * Asked every 5 minutes and kept in cache/hlstatsz_sc_<md5 of the slug>.xml. Only a real member list is kept: when Steam
 * does not answer with one (time out, 429, an error page), what it said last time is used, and Steam is asked again
 * 5 minutes later.
 */
function steamGroupData($slug)
{
    $file = './cache/hlstatsz_sc_' . md5($slug) . '.xml';
    $read = function () use ($file) {
        $xml = is_file($file) ? @simplexml_load_string((string) @file_get_contents($file)) : false;
        return ($xml && isset($xml->groupDetails)) ? $xml : null;
    };
    if (is_file($file) && (time() - filemtime($file)) < 300 && ($xml = $read())) {
        return $xml;
    }
    $url = 'https://steamcommunity.com/groups/' . urlencode($slug) . '/memberslistxml/?xml=1';
    $ctx = stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true, 'user_agent' => 'HLstatsZ/1.0'], 'ssl' => hlstatsSsl()]);
    $raw = @file_get_contents($url, false, $ctx);
    $xml = $raw ? @simplexml_load_string($raw) : false;
    if ($xml && isset($xml->groupDetails)) {
        if (!is_dir('./cache')) @mkdir('./cache', 0755, true);
        @file_put_contents($file, $raw, LOCK_EX);
        return $xml;
    }
    $xml = $read();
    if ($xml) {
        @touch($file);
    }
    return $xml;
}

// The accent colors of the forum signature (sig.php), by their number: background=1..11
function sigAccents(): array
{
    return array(1 => '4aa3df', '9cb36b', 'a4c639', 'e64e4e', '3f8fd8', 'f7a531', 'e0533d', 'ff7a2e', 'cbb89a', 'd9443c', '5fb3b3');
}

/**
 * The address players connect a server by (steam://connect/...), from its public address.
 */
function serverConnectAddress($publicaddress, $address, $port)
{
    $public = trim((string) $publicaddress);
    if ($public === '') {
        return $address . ':' . $port;
    }
    // "ip:port" or "host:port" already has its port
    if (preg_match('/^[^:]+:\d+$/', $public)) {
        return $public;
    }
    return $public . ':' . $port;
}

/**
 * The address for a steam://connect/
 */
function serverConnectUrl($addr, $fallback = '')
{
    $addr = trim((string) $addr);
    $fallback = $fallback !== '' ? $fallback : $addr;
    if (preg_match('/^(\d{1,3}(?:\.\d{1,3}){3})(:\d+)?$/', $addr, $m)) {
        return filter_var($m[1], FILTER_VALIDATE_IP) ? $addr : $fallback;
    }
    if (!preg_match('/^((?:[A-Za-z0-9-]+\.)+[A-Za-z][A-Za-z0-9-]*)(:\d+)?$/', $addr, $m)) {
        return $fallback;
    }
    $ip = serverResolveHost($m[1]);
    return $ip !== '' ? $ip . ($m[2] ?? '') : $fallback;
}

// How long the IP of a host name is kept (cache/hlstatsz_dns.json) before it is looked up again: a day, so a new IP
if (!defined('DNS_CACHE_TTL')) define('DNS_CACHE_TTL', 86400);

/**
 * The IP of a host name, looked up once and kept in cache/hlstatsz_dns.json for every request after
 */
function serverResolveHost($host)
{
    static $cache = null;
    $file = './cache/hlstatsz_dns.json';
    // Still good: a name that resolved for DNS_CACHE_TTL seconds, one that did not for an hour
    $fresh = function ($entry) {
        return is_array($entry) && time() - (int) ($entry['time'] ?? 0) < (!empty($entry['ok']) ? DNS_CACHE_TTL : 3600);
    };
    if ($cache === null) {
        $cache = json_decode((string) @file_get_contents($file), true);
        $cache = is_array($cache) ? $cache : array();
    }
    $host  = strtolower($host);
    $entry = (isset($cache[$host]) && is_array($cache[$host]) ? $cache[$host] : array())
           + array('ip' => '', 'ok' => false, 'time' => 0);
    if ($fresh($entry)) {
        return (string) $entry['ip'];
    }

    $ip = gethostbyname($host);   // the name itself when it does not resolve
    $ok = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    $cache[$host] = array('ip' => $ok ? $ip : (string) $entry['ip'], 'ok' => $ok, 'time' => time());

    // Only the names still good are saved: one that expired and was not asked for again (a server removed, or its
    // address changed) drops out. This request keeps it, for its last IP should its new lookup fail.
    $saved = array_filter($cache, $fresh);
    if (!is_dir('./cache')) @mkdir('./cache', 0755, true);
    $tmp = $file . '.' . uniqid('', true) . '.tmp';
    if (@file_put_contents($tmp, json_encode($saved, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false
        || !@rename($tmp, $file)) {
        @unlink($tmp);
    }
    return $cache[$host]['ip'];
}

/**
 * The address shown for a server: its public address, else address:port.
 * Link it to serverConnectAddress(), which has the port.
 */
function serverDisplayAddress($publicaddress, $address, $port)
{
    $public = trim((string) $publicaddress);
    return $public !== '' ? $public : $address . ':' . $port;
}

/**
 * The same as serverDisplayAddress(), as an SQL expression: "... AS addr_text".
 */
function serverDisplayAddressSql($alias = '')
{
    $t = $alias !== '' ? "$alias." : '';
    return "IF(TRIM(IFNULL({$t}publicaddress, '')) = '', CONCAT({$t}address, ':', {$t}port), TRIM({$t}publicaddress))";
}

/**
 * The same as serverConnectAddress(), as an SQL expression for the columns publicaddress, address and port 
 */
function serverConnectAddressSql($alias = '')
{
    $t = $alias !== '' ? "$alias." : '';
    return "CASE
                WHEN TRIM(IFNULL({$t}publicaddress, '')) = '' THEN CONCAT({$t}address, ':', {$t}port)
                WHEN TRIM({$t}publicaddress) REGEXP '^[^:]+:[0-9]+$' THEN TRIM({$t}publicaddress)
                ELSE CONCAT(TRIM({$t}publicaddress), ':', {$t}port)
            END";
}

/*
 * The top menu: STATS first, always (its position, 0), then the links of the plugins an admin put in it (Admin >
 * Plugins > Manage Plugins) and the site's own links (HLstats Settings > Top Menu Links), by their positions, 1 to
 * TOPMENU_LAST; at the same position the plugins first (in their order: pluginsInMenu()), then the site's links (in
 * theirs). One without a position comes after the others. The site has TOPMENU_LINKS links of its own at most.
 */
const TOPMENU_LAST  = 99;
const TOPMENU_LINKS = 10;

/**
 * The site's own links of the top menu, in their order (hlstats_Options: topnav_link<n>_label, _url, _new and _pos,
 * n from 1): array('label' => as typed, a text or a translation key; 'url'; 'new' => whether it opens in a new window,
 * as the links of before update 94 did; 'pos' => its position, 0 when it has none). A link is there when it has both
 * a label and a URL. From $options, the site's options ($g_options) without.
 */
function topMenuLinks(?array $options = null)
{
	global $g_options;
	$options ??= $g_options;
	$links   = array();
	for ($n = 1; $n <= TOPMENU_LINKS; $n++) {
		$label = trim(html_entity_decode((string) ($options["topnav_link{$n}_label"] ?? ''), ENT_QUOTES));
		$url   = trim(html_entity_decode((string) ($options["topnav_link{$n}_url"] ?? ''), ENT_QUOTES));
		$pos   = (int) ($options["topnav_link{$n}_pos"] ?? 0);
		if ($label !== '' && $url !== '') {
			$links[] = array('label' => $label, 'url' => $url, 'new' => ($options["topnav_link{$n}_new"] ?? '1') === '1',
			                 'pos' => $pos >= 1 && $pos <= TOPMENU_LAST ? $pos : 0);
		}
	}
	return $links;
}

/**
 * The links of the top menu after STATS, in their order: array('label' => its text, 'url', 'new' => whether it opens in
 * a new window, 'pos' => its position (0: none), 'plugin' => the mode of its plugin, '' for a link of the site's own).
 * The label of a plugin is its nav (pluginNavLabel()), the one of a link the string of its key, or its text.
 * $options: the options its links are read from, when not $g_options (the updater's, read again after it wrote them).
 */
function topMenu(?array $options = null)
{
	$menu = array();
	foreach (function_exists('pluginsInMenu') ? pluginsInMenu() : array() as $plugin) {
		$menu[] = array('label' => pluginNavLabel($plugin), 'url' => pluginLink($plugin), 'new' => false, 'pos' => pluginMenuOrder($plugin), 'plugin' => $plugin['mode']);
	}
	foreach (topMenuLinks($options) as $link) {
		$menu[] = array('label' => t($link['label']), 'url' => $link['url'], 'new' => $link['new'], 'pos' => $link['pos'], 'plugin' => '');
	}
	// (usort keeps the order of the ones it finds equal: the plugins, then the links)
	$at = fn($entry) => $entry['pos'] ?: TOPMENU_LAST + 1;
	usort($menu, fn($a, $b) => $at($a) <=> $at($b));
	return $menu;
}

/**
 * The position after the last one of the top menu: the one of a link put in it without one.
 */
function topMenuNext()
{
	$last = 0;
	foreach (topMenu() as $entry) {
		$last = max($last, $entry['pos']);
	}
	return min($last + 1, TOPMENU_LAST);
}

/**
 * Whether a URL is one a link of the site can have: a full address (http, https, steam, mailto, ts3server, mumble) or
 * one on this site (/forum/, ?mode=players, #top, forum/), 128 characters at most, without spaces, quotes or < >.
 */
function siteUrlOk($url)
{
	$url = (string) $url;
	return $url !== '' && strlen($url) <= 128 && !preg_match('/[\s"\'<>\\\\]/', $url) && strncmp($url, '//', 2) !== 0
		&& (preg_match('#^(https?://[^/?\#]|(steam|ts3server|mumble)://.|mailto:.)#i', $url) || !preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url));
}

function siteLogo($name, $value = null)
{
	global $g_options;
	$value = trim(html_entity_decode((string) ($value ?? $g_options[$name] ?? ''), ENT_QUOTES));
	if ($value === '') {
		return '';
	}
	if (preg_match('/^https?:\/\//i', $value)) {
		return filter_var($value, FILTER_VALIDATE_URL) ? $value : '';
	}
	$file = basename($value);
	return is_file(IMAGE_PATH . '/' . $file) ? IMAGE_PATH . '/' . rawurlencode($file) : '';
}

?>
