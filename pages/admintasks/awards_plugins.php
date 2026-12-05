<?php
/*
HLstatsZ - Real-time player and clan rankings and statistics
Awards (Plugins) admin — the awards of the plugins: the daily awards they count (HLZ::daily_award, awardType D) and
those they give themselves (HLZ::give_award, awardType Z). Direct SQL, no EditList dependency.
*/
if (!defined('IN_HLSTATS')) { die('Do not access this file directly'); }

if ($auth->userdata["acclevel"] < 80) {
	die("Access denied!");
}

// A plugin adds these awards: the daily ones it counts from its tables (hlstats-awards.pl gives them each day, from
// its queries), and those it gives itself (it says who holds them). Here they are renamed or taken off.
$awardTypes = "'D', 'Z'";
$gameSql    = $db->escape($gamecode);

// ── Process POST ──────────────────────────────────────────────────────────────
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

	$posted = $_POST['award'] ?? [];

	foreach ((array)$posted as $rawId => $data) {
		$aid = (int)$rawId;
		if ($aid <= 0 || !is_array($data)) continue;

		if (!empty($data['delete'])) {
			$db->query(
				"DELETE FROM hlstats_Awards
				 WHERE awardId='$aid'
				   AND game='$gameSql'
				   AND awardType IN ($awardTypes)",
				false
			);
			continue;
		}

		$name = trim((string)($data['name'] ?? ''));
		$verb = trim((string)($data['verb'] ?? ''));

		if ($name === '') { $errors[] = "Award #$aid: name is required."; continue; }

		$ok = $db->query(
			"UPDATE hlstats_Awards SET
				name='" . $db->escape($name) . "',
				verb='" . $db->escape($verb) . "'
			 WHERE awardId='$aid'
			   AND game='$gameSql'
			   AND awardType IN ($awardTypes)",
			false
		);
		if (!$ok) $errors[] = "Award #$aid: database error.";
	}

	if ($errors) {
		message("warning", implode("<br>", $errors));
	} else {
		message("success", "Operation successful.");
	}
}

// ── Load awards, and who holds each ───────────────────────────────────────────
$awards = [];
$result = $db->query(
	"SELECT a.awardId, a.awardType, a.code, a.name, a.verb, a.g_winner_count, p.lastName
	 FROM   hlstats_Awards AS a
	 LEFT JOIN hlstats_Players AS p ON p.playerId = a.g_winner_id
	 WHERE  a.game='$gameSql' AND a.awardType IN ($awardTypes)
	 ORDER  BY a.awardType ASC, a.code ASC"
);
while ($row = $db->fetch_array($result)) {
	$awards[] = $row;
}

$formAction = htmlspecialchars(
	$g_options['scripturl'] . '?mode=admin&task=awards_plugins&game=' . urlencode($gamecode)
);
?>
<form method="post" action="<?= $formAction ?>">
<div class="panel">

<div class="hlstats-admin-note">
<p>
  The awards of the plugins. A plugin adds them to the game (to each game it is for, from the start):<br>
  &bull; <b>Daily</b>: an award the plugin counts, the best of each day (KAST Assists: the most assists of the day).
  HLstatsZ gives it each night with its other daily awards, from what the plugin counted, while the plugin is on;
  Held By is who leads since the start.<br>
  &bull; <b>Given</b>: an award the plugin gives itself, when it decides: the ELO plugin gives the first three of a
  season their award when the season ends. It is on the Global Awards page and with the awards of its players, not on
  the Daily Awards page.<br>
  An award taken off comes back when its plugin adds it again (when HLstatsZ starts again; ELO also when a season ends):
  switch that off in the settings of the plugin.
</p>
</div>

<?php if (!$awards): ?>
<p>This game has none yet.</p>
<?php else: ?>
<div class="responsive-table">
<table class="responsive-task">
<thead>
<tr>
  <th class="left">Code</th>
  <th class="left">Kind</th>
  <th class="left">Award Name</th>
  <th class="left">Verb Plural</th>
  <th class="left">Held By</th>
  <th>Delete</th>
</tr>
</thead>
<tbody>
<?php foreach ($awards as $a):
	$aid    = (int)$a['awardId'];
	$base   = 'award[' . $aid . ']';
	$holder = $a['lastName'] !== null
		? htmlspecialchars(html_entity_decode($a['lastName'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_COMPAT)
		  . ' (' . (int)$a['g_winner_count'] . ' ' . htmlspecialchars($a['verb']) . ')'
		: '';
?>
<tr>
  <td data-label="Code"><?= htmlspecialchars($a['code']) ?></td>
  <td data-label="Kind"><?= $a['awardType'] === 'D' ? 'Daily' : 'Given' ?></td>
  <td data-label="Award Name">
    <input type="text" class="textbox"
           name="<?= $base ?>[name]"
           value="<?= htmlspecialchars($a['name']) ?>" size="25" maxlength="128">
  </td>
  <td data-label="Verb Plural">
    <input type="text" class="textbox"
           name="<?= $base ?>[verb]"
           value="<?= htmlspecialchars($a['verb']) ?>" size="20" maxlength="64">
  </td>
  <td data-label="Held By"><?= $holder ?></td>
  <td data-label="Delete" style="text-align:center">
    <input type="checkbox" name="<?= $base ?>[delete]" value="1">
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<div class="hlstats-admin-apply">
  <input type="submit" value="Apply" class="submit">
</div>
<?php endif; ?>

</div>
</form>
