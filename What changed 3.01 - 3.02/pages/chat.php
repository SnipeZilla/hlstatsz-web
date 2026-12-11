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

// Global Server Chat History
	if (!$game) {
        error(t('error.no.game'));
	}
	$showserver = 0;
	if (isset($_GET['server_id'])) {
		$showserver = valid_request(strval($_GET['server_id']), true);
	}

	$filter = is_string($_REQUEST['filter'] ?? null) ? trim($_REQUEST['filter']) : '';

	if ($showserver == 0) {
		$whereclause = "hlstats_Servers.game='$game'";
	} else {
		$whereclause = "hlstats_Servers.game='$game' AND hlstats_Events_Chat.serverId=$showserver";
	}

if (!is_ajax()){

    ob_flush();
    flush();;

	$servername = ' - '.t('all.servers');
	
	if ($showserver != 0)
	{
		$result=$db->fetch_array
		(
			$db->query
			("
				SELECT
					hlstats_Servers.name
				FROM
					hlstats_Servers
				WHERE
					hlstats_Servers.serverId = ".$db->escape($showserver)."
			")
		);
		$servername = " - " . $result['name'];
	}

     printSectionTitle(t('title.server.chat') . $servername);

?>

		<form class="hlstats-filters" id="chatFilters" method="get" action="<?php echo $g_options['scripturl']; ?>">
			<input type="hidden" name="mode" value="chat" />
			<input type="hidden" name="game" value="<?php echo $game; ?>" />
			<select name="server_id"<?= $showserver ? ' class="is-set"' : '' ?> aria-label="<?= htmlspecialchars(rtrim(t('show.chat'), ' :'), ENT_QUOTES) ?>">
				<option value="0"><?= t('all.servers') ?></option>
				<?php

					$result = $db->query
					("
						SELECT
							hlstats_Servers.serverId,
							hlstats_Servers.name
						FROM
							hlstats_Servers
						WHERE
							hlstats_Servers.game='$game'
						ORDER BY
							hlstats_Servers.sortorder,
							hlstats_Servers.name,
							hlstats_Servers.serverId ASC
						LIMIT
							0,
							50
					");

					while ($rowdata = $db->fetch_array())
					{
						echo '
				<option value="'.$rowdata['serverId'].'"'.($showserver == $rowdata['serverId'] ? ' selected' : '').'>'.htmlspecialchars(html_entity_decode($rowdata['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_COMPAT).'</option>';
					}
				?>

			</select>
			<label class="hlstats-search<?= $filter !== '' ? ' is-set' : '' ?>">
				<input type="search" name="filter" value="<?= htmlspecialchars($filter, ENT_QUOTES) ?>" placeholder="<?= htmlspecialchars(t('filter.messages'), ENT_QUOTES) ?>" aria-label="<?= htmlspecialchars(t('filter.messages'), ENT_QUOTES) ?>" enterkeyhint="search" />
				<button type="submit" title="<?= t('view') ?>" aria-label="<?= t('view') ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M20 20l-4.8-4.8"/></svg></button>
			</label>
		</form>
		<script>
		(() => {
			// A server chosen shows its chat at once; the field emptied (its ×) shows every message again
			const form = document.getElementById('chatFilters');
			form.elements.server_id.addEventListener('change', () => form.submit());
			form.elements.filter.addEventListener('input', (e) => {
				if (e.target.value === '' && e.target.defaultValue !== '') form.submit();
			});
		})();
		</script>
<?php
}
			$whereclause2='';
			if($filter !== '')
			{
				$whereclause2="AND MATCH (hlstats_Events_Chat.message) AGAINST ('" . $db->escape($filter) . "' in BOOLEAN MODE)";
			}
			$surl = $g_options['scripturl'];






    $sortorder = $_GET['sortorder'] ?? '';
    $sort      = $_GET['sort'] ?? '';

    $col = array("eventTime","lastName","message","serverName","map");
    if (!in_array($sort, $col)) {
        $sort      = "eventTime";
        $sortorder = "DESC";
    }

    $sortorder = strtoupper($sortorder) === "ASC" ? "ASC" : "DESC";

    $start = isset($_GET['page']) ? ((int)$_GET['page'] - 1) * 30 : 0;



			$result = $db->query
			("
				SELECT
					hlstats_Events_Chat.eventTime AS eventTime,
					unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) as lastName,
					IF(hlstats_Events_Chat.message_mode=2, CONCAT('(Team) ', hlstats_Events_Chat.message), IF(hlstats_Events_Chat.message_mode=3, CONCAT('(Squad) ', hlstats_Events_Chat.message), hlstats_Events_Chat.message)) AS message,
					hlstats_Servers.name AS serverName,
					hlstats_Events_Chat.playerId,
					hlstats_Players.flag,
					hlstats_Events_Chat.map
				FROM
					hlstats_Events_Chat
				INNER JOIN
					hlstats_Players
				ON
					hlstats_Players.playerId = hlstats_Events_Chat.playerId
				INNER JOIN 
					hlstats_Servers
				ON
					hlstats_Servers.serverId = hlstats_Events_Chat.serverId
				WHERE
					$whereclause $whereclause2
				ORDER BY
					$sort $sortorder
				LIMIT
					30 OFFSET $start
            ");

			$db->query
			("
				SELECT
		 			count(*)
				FROM
					hlstats_Events_Chat
				INNER JOIN
					hlstats_Players
				ON
					hlstats_Players.playerId = hlstats_Events_Chat.playerId
				INNER JOIN 
					hlstats_Servers
				ON
					hlstats_Servers.serverId = hlstats_Events_Chat.serverId
				WHERE
					$whereclause $whereclause2
			");
			if ($db->num_rows() < 1) $numitems = 0;
			else 
			{
				list($numitems) = $db->fetch_row();
			}
			$db->free_result();	
            if (!is_ajax()) {
               echo '<div id="chats" tabindex="-1">';
            }
if ($numitems) {
?>
<div class="responsive-table">
  <table class="players-table">
    <tr>
        <th class="left<?= isSorted('eventTime',$sort,$sortorder) ?>"><?= headerUrl('eventTime', ['sort','sortorder'], 'chats') .t('th.date') ?></a></th>
        <th class="left<?= isSorted('lastName',$sort,$sortorder) ?>"><?= headerUrl('lastName', ['sort','sortorder'], 'chats') .t('player') ?></a></th>
        <th class="left<?= isSorted('message',$sort,$sortorder) ?>"><?= headerUrl('message', ['sort','sortorder'], 'chats') .t('th.message') ?></a></th>
        <?php if (!$showserver) { /* (the server of each message, when they are of all the servers) */ ?>
        <th class="<?= isSorted('serverName',$sort,$sortorder) ?>"><?= headerUrl('serverName', ['sort','sortorder'], 'chats') .t('th.server') ?></a></th>
        <?php } ?>
        <th class="hide<?= isSorted('map',$sort,$sortorder) ?>"><?= headerUrl('map', ['sort','sortorder'], 'chats') .t('th.map') ?></a></th>
    </tr>
    <?php

        while ($res = $db->fetch_array($result))
        {
            $html ='<tr>
                  <td class="date-time left">'.htmlspecialchars($res['eventTime']).'</td>
                  <td class="left">';
                    if ($g_options['countrydata']) {
                    $html .= '<span class="hlstats-flag"><img src="'.getFlag($res['flag']).'" alt="'.$res['flag'].'"></span>';
                    }
                    $html .= '<a href="?mode=playerinfo&amp;player='.$res['playerId'].'"><span class="hlstats-name">'.htmlspecialchars(html_entity_decode($res['lastName'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_COMPAT).'&nbsp;</span></a>
                  </td>
                  <td class="left">'.htmlspecialchars(stripslashes($res['message']), ENT_QUOTES).'</td>';
            if (!$showserver) {
                $html .= '<td class="">'.htmlspecialchars(html_entity_decode($res['serverName'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_COMPAT).'</td>';
            }
              $html .= '<td class="nowrap hide">'.htmlspecialchars($res['map']).'</td>
                </tr>';
              echo $html;
        }
   ?>
   </table></div>
   <?php
       echo Pagination($numitems, $_GET['page'] ?? 1, 30, 'page');
  if (is_ajax()) exit;
} else { echo '<p class="hlstats-no-data"><em>'.t('not.enough.data').'</em></p>'; }
  ?>
</div>
<script>
Fetch.ini('chats');
</script>
<?php if ($g_options['DeleteDays']) { ?>
<div class="hlstats-note">
    <?= t('items.deletedays.all', ["{DeleteDays}" => '<strong>'.$g_options['DeleteDays'].'</strong>']) ?>.
</div>
<?php } ?>