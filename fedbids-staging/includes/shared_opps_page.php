<?php
/*
 * Helpers for the Shared Opps page (shared_opps.php + shared_opps_insert.php).
 *
 * Who sees what: a user sees only the shares they sent (shared_opportunities.shared_user_id);
 * admins see everyone's shares and can filter by user. The rule lives in sop_viewer() / sop_scope_sql()
 * and is applied to every query on the page.
 */
include_once(__DIR__ . '/shared_opportunities.php');   // so_partner_name()

/** Logged-in user: array('user_id' => int, 'is_admin' => bool). The role is read from the users table on every load. */
function sop_viewer($link)
{
	$user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
	$role = '';
	$stmt = $link->prepare("SELECT user_role FROM users WHERE user_id = ?");
	$stmt->bind_param('i', $user_id);
	$stmt->execute();
	$stmt->bind_result($role);
	$stmt->fetch();
	$stmt->close();
	return array('user_id' => $user_id, 'is_admin' => in_array(strtolower(trim((string) $role)), array('admin', 'superadmin'), true));
}

/** SQL condition on alias "so" for the shares the viewer may see. $user_filter (admin only): one user's shares, 0 = all. */
function sop_scope_sql($viewer, $user_filter = 0)
{
	if (!$viewer['is_admin']) {
		return "so.shared_user_id = " . (int) $viewer['user_id'];
	}
	return $user_filter > 0 ? "so.shared_user_id = " . (int) $user_filter : "1 = 1";
}


/** Options for the Partner filter: array(partner_id => company name), only partners in the viewer's shares. */
function sop_partner_options($link, $scope_sql)
{
	$options = array();
	$res = mysqli_query($link, "SELECT DISTINCT so.partner_id, so.partner_email, pl.company_name, pl.contact_person
		FROM shared_opportunities so LEFT JOIN partners_list pl ON pl.partner_id = so.partner_id
		WHERE $scope_sql");
	while ($row = mysqli_fetch_assoc($res)) {
		$options[(int) $row['partner_id']] = so_partner_name($row['company_name'], $row['contact_person'], $row['partner_email']);
	}
	natcasesort($options);
	return $options;
}

/** Options for the admin's Shared By filter: array(user_id => name), only users who have shared something. */
function sop_user_options($link)
{
	$options = array();
	$res = mysqli_query($link, "SELECT DISTINCT so.shared_user_id, TRIM(CONCAT(IFNULL(u.firstname,''), ' ', IFNULL(u.lastname,''))) AS name, u.user_email
		FROM shared_opportunities so LEFT JOIN users u ON u.user_id = so.shared_user_id ORDER BY name");
	while ($row = mysqli_fetch_assoc($res)) {
		$options[(int) $row['shared_user_id']] = sop_user_name($row['name'], $row['user_email'], $row['shared_user_id']);
	}
	return $options;
}

function sop_user_name($name, $email, $user_id)
{
	if (trim((string) $name) !== '') { return $name; }
	return trim((string) $email) !== '' ? $email : 'User #' . (int) $user_id;
}

/** All shares of the given bids the viewer may see: array(opp_id => array(share rows, newest first)). */
function sop_shares($link, $scope_sql, $opp_ids)
{
	$shares = array();
	$opp_ids = array_unique(array_map('intval', $opp_ids));
	if (!$opp_ids) { return $shares; }
	$res = mysqli_query($link, "SELECT so.tab_id, so.opp_id, so.partner_id, so.shared_user_id, so.partner_email, so.shared_on,
			pl.company_name, pl.contact_person, cv.vehicle_name, d.domain_name,
			TRIM(CONCAT(IFNULL(u.firstname,''), ' ', IFNULL(u.lastname,''))) AS shared_by, u.user_email
		FROM shared_opportunities so
		LEFT JOIN partners_list pl ON pl.partner_id = so.partner_id
		LEFT JOIN contract_vehicles cv ON cv.vehicle_id = so.vehicle_id
		LEFT JOIN domains d ON d.domain_id = so.domain_id
		LEFT JOIN users u ON u.user_id = so.shared_user_id
		WHERE $scope_sql AND so.opp_id IN (" . implode(',', $opp_ids) . ")
		ORDER BY so.shared_on DESC, so.tab_id DESC");
	while ($row = mysqli_fetch_assoc($res)) {
		$row['shared_by'] = sop_user_name($row['shared_by'], $row['user_email'], $row['shared_user_id']);
		$shares[(int) $row['opp_id']][] = $row;
	}
	return $shares;
}

/** Number of different partners in a bid's share rows (a partner can be sent the same bid more than once). */
function sop_partner_count($rows)
{
	return count(array_unique(array_column($rows, 'partner_id')));
}

/** Row summary of one bid's shares: last shared date, sharers and number of partners. */
function sop_summary($rows)
{
	$by = array();
	foreach ($rows as $r) {
		$by[$r['shared_user_id']] = $r['shared_by'];
	}
	return array(
		'shared_on' => $rows ? $rows[0]['shared_on'] : '',
		'shared_by' => implode(', ', $by),
		'partners'  => sop_partner_count($rows),
	);
}

/** Share details table shown above the bid details when a row is opened. */
function sop_details_table($rows, $show_user)
{
	$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };

	$n = sop_partner_count($rows);   // the table lists every send, newest first
	$html = "<div class='so-details'><div class='so-details-title'>Shared with " . $n . ($n == 1 ? " partner" : " partners") . "</div>
		<table><tr><th>Partner</th><th>Contact</th><th>Vehicle / Domain</th>" . ($show_user ? "<th>Shared By</th>" : "") . "<th>Shared On</th></tr>";
	foreach ($rows as $r) {
		$td = "<td>";
		$html .= "<tr>$td<b>" . $h(so_partner_name($r['company_name'], $r['contact_person'], $r['partner_email'])) . "</b></td>
			$td" . $h($r['contact_person']) . "<br>" . $h($r['partner_email']) . "</td>
			$td" . $h($r['vehicle_name']) . ($r['domain_name'] !== null ? " / " . $h($r['domain_name']) : "") . "</td>"
			. ($show_user ? $td . $h($r['shared_by']) . "</td>" : "") . "
			$td" . date('m/d/Y', strtotime($r['shared_on'])) . "</td></tr>";
	}
	return $html . "</table></div>";
}
