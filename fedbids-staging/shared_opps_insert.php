<?php
/*
 * List part of shared_opps.php (counterpart of agenda_insert.php): one row per shared bid.
 *
 * Agenda mode: the Agenda sections ($so_sections_html). Any filter or search: one flat, paged list
 * ($so_list_html, $total_results). Both show Shared On, Shared By (admin) and the number of partners.
 *
 * Set by shared_opps.php: $so_viewer, $so_scope (whose shares), $so_match (bids matching the share filters),
 * $so_filters (the other filters, values already escaped), $vehtype_sql, $urlmode, $order, $ascdesc, $urlsearch.
 */
$so_columns = "et.opportunity_id, et.title, et.response, et.released, et.proposal_due, et.proposal_timezone, et.contract_vehicle,
	et.contractveh_table, et.set_aside, et.business_entity, et.manager, et.decision, et.rfp_date, et.award_date, et.est_pop_start_date,
	et.creation_timestamp, et.is_addendum, et.addendum_count, et.addendum_seen, et.addendum_date, et.addendum_date_updated";

$so_date = function ($value, $format = 'm/d/Y') { return empty($value) ? '' : date($format, strtotime($value)); };
$so_attr = function ($value) { return htmlspecialchars(trim(strip_tags((string) $value)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false); };

$so_set_asides = array('8(a) Competed' => '8(a) C', 'Small Business' => 'SB', '8(a) Sole-Source' => '8(a) SS', 'Unrestricted' => 'UnR', 'Woman Owned' => 'WOSB');
$so_managers = array('Anthony Yount' => 'Anthony', 'Aditya Kumar' => 'Aditya', 'Mick Feldmeyer' => 'Mick', 'Holly Knouff' => 'Holly',
	'Kristian Willetts' => 'Kristian', 'Ron Hartke' => 'Ron', 'Rick Neetz' => 'Rick', 'Swarna Battula' => 'Swarna');

// Column key => heading, width. Header and rows are built from the same widths.
$so_cols = array(
	'sno' => array('#', 36), 'vehicle' => array('Vehicle', 95), 'released' => array('Release', 84), 'due' => array('Submission', 104),
	'prop_due' => array('Proposal Due', 116), 'rfp' => array('RFP Exp.Date', 118), 'award' => array('Award Date', 104), 'pop' => array('Est. PoP Start', 122),
	'created' => array('Bid added date', 110), 'type' => array('Type', 74), 'set_aside' => array('Set-Aside', 92), 'manager' => array('Manager', 86),
	'title' => array('Title', 330), 'entity' => array('Business Entity', 127), 'decision' => array('Decision', 100), 'incumbent' => array('Incumbent Name', 180),
	'shared_on' => array('Shared On', 98), 'shared_by' => array('Shared By', 98), 'partners' => array('Partners', 80),
);
$so_share_cols = $so_viewer['is_admin'] ? array('shared_on', 'shared_by', 'partners') : array('shared_on', 'partners');

// Values of one bid: key => array(html, sort value)
$so_cells = function ($row, $sno, $shares, $forced_vehicle) use ($so_date, $so_set_asides, $so_managers, $urlsearch) {
	$id = (int) $row['opportunity_id'];
	$sum = sop_summary($shares);

	$exp_veh = explode('|||', (string) $row['contractveh_table']);
	$vehicle = $forced_vehicle !== '' ? htmlspecialchars($forced_vehicle, ENT_QUOTES, 'UTF-8') : ((string) $row['contract_vehicle'] !== '' ? $row['contract_vehicle'] : $exp_veh[0]);
	$set_aside = isset($so_set_asides[$row['set_aside']]) ? $so_set_asides[$row['set_aside']] : (string) $row['set_aside'];
	$manager = str_replace(array('"', '[', ']', ','), array('', '', '', ', '), (string) $row['manager']);
	if (isset($so_managers[$manager])) { $manager = $so_managers[$manager]; }

	$title = str_ireplace('<BR>', ' ', (string) $row['title']);
	$title_html = $title;
	if ($urlsearch !== '' && ($pos = stripos($title, $urlsearch)) !== false) {
		$title_html = substr($title, 0, $pos) . "<span style='background-color:#f1b133;'>" . substr($title, $pos, strlen($urlsearch)) . "</span>" . substr($title, $pos + strlen($urlsearch));
	}
	if ($row['is_addendum'] && $row['addendum_count']) {
		$seen = json_decode((string) $row['addendum_seen']);
		$weight = (is_array($seen) && in_array($_SESSION['user_id'], $seen)) ? 'normal' : 'bold';
		$title_html .= "&nbsp;&nbsp;<span id='addendum$id' class='opp_container99' style='font-weight:$weight; font-size:14px; color:blue;'>A<sup>" . (int) $row['addendum_count'] . "</sup></span>";
	}
	if ($row['addendum_date_updated']) {
		$title_html .= "<span class='opp_container99' style='color:#ad00ff;'>&nbsp;&nbsp;" . $so_date($row['addendum_date']) . "</span>";
	}

	$tz = explode(' ', (string) $row['proposal_timezone']);
	$due = empty($row['proposal_due']) ? '' : $so_date($row['proposal_due'], 'm/d/Y H:i') . '&nbsp;' . (isset($tz[2]) ? $tz[2] : '');

	return array(
		'sno'       => array($sno, $sno),
		'vehicle'   => array($vehicle, $vehicle),
		'released'  => array($so_date($row['released']), $row['released']),
		'due'       => array($due, $row['proposal_due']),
		'prop_due'  => array($due, $row['proposal_due']),
		'rfp'       => array($so_date($row['rfp_date']), $row['rfp_date']),
		'award'     => array($so_date($row['award_date']), $row['award_date']),
		'pop'       => array($so_date($row['est_pop_start_date']), $row['est_pop_start_date']),
		'created'   => array($so_date($row['creation_timestamp']), $row['creation_timestamp']),
		'type'      => array($row['response'], $row['response']),
		'set_aside' => array($set_aside, $set_aside),
		'manager'   => array("<span id='managertitle$id'>$manager</span>", $manager),
		'title'     => array($title_html, $title),
		'entity'    => array($row['business_entity'], $row['business_entity']),
		'decision'  => array($row['decision'], $row['decision']),
		'shared_on' => array($so_date($sum['shared_on']), $sum['shared_on']),
		'shared_by' => array(htmlspecialchars($sum['shared_by'], ENT_QUOTES, 'UTF-8'), $sum['shared_by']),
		'partners'  => array($sum['partners'], $sum['partners']),
	);
};

// Rows for a result set. Each bid is one .so-item (row + details area), so sorting moves both together.
$so_rows = function ($result, $cols, $first_sno, $forced_vehicle = '') use ($mysqli_link, $so_scope, $so_viewer, $so_cols, $so_cells, $so_attr) {
	$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
	$shares = sop_shares($mysqli_link, $so_scope, array_column($rows, 'opportunity_id'));
	$html = '';
	foreach ($rows as $i => $row) {
		$id = (int) $row['opportunity_id'];
		$bid_shares = isset($shares[$id]) ? $shares[$id] : array();
		$cells = $so_cells($row, $first_sno + $i, $bid_shares, $forced_vehicle);
		$cells['incumbent'] = array(isset($row['incumbents']) ? $row['incumbents'] : '', '');
		$data = $tds = '';
		foreach ($cols as $c) {
			$data .= " data-$c='" . $so_attr($cells[$c][1]) . "'";
			$tds .= "<div class='so-cell so-c-$c' style='width:" . $so_cols[$c][1] . "px;'>" . $cells[$c][0] . "</div>";
		}
		$html .= "<div class='so-item'$data>
			<div class='div-table row' id='opportunity_container$id' onclick=\"showajaxopp($id)\">$tds</div>
			<template id='so_shares_$id'>" . sop_details_table($bid_shares, $so_viewer['is_admin']) . "</template>
			<div id='$id' style='display:none;'></div>
		</div>";
	}
	return array($html, count($rows));
};

$so_sections_html = '';
$so_list_html = '';
$total_results = 0;

if ($urlmode == 'Agenda') {
	// ---------- Agenda sections ----------
	$base = "SELECT $so_columns FROM excel_test et WHERE et.opportunity_id > 0 $so_match $so_filters";
	$sections = array(
		array('Agenda Item', "AND (et.dont_show_agenda = 0 OR et.dont_show_agenda IS NULL) AND et.status_value = 1 $vehtype_sql ORDER BY et.contract_vehicle, et.released",
			array('sno', 'vehicle', 'released', 'due', 'type', 'set_aside', 'manager', 'title', 'entity')),
		array('Current Proposal Workload', "AND et.status_value = 3 ORDER BY et.proposal_due",
			array('sno', 'prop_due', 'vehicle', 'type', 'set_aside', 'manager', 'title', 'entity')),
		array('RFP Tracking', "AND et.status_value = 4 ORDER BY (et.rfp_date IS NULL), et.rfp_date",
			array('sno', 'rfp', 'vehicle', 'type', 'set_aside', 'manager', 'title', 'entity')),
		array('Award Monitoring', "AND et.status_value = 5 ORDER BY (et.award_date IS NULL), et.award_date",
			array('sno', 'award', 'pop', 'vehicle', 'type', 'set_aside', 'manager', 'title', 'entity')),
		array('Under Review', "AND et.status_value = 7 ORDER BY et.proposal_due",
			array('sno', 'prop_due', 'vehicle', 'type', 'set_aside', 'manager', 'title', 'entity')),
		// Bids already listed in a section above are left out, so each bid appears once.
		array('Decision Pending', "AND et.decision = 'Decision Pending' AND COALESCE(et.status_value, 0) NOT IN (1, 3, 4, 5, 7) ORDER BY et.proposal_due",
			array('sno', 'prop_due', 'vehicle', 'type', 'set_aside', 'manager', 'title', 'entity')),
	);
	foreach ($sections as $n => $section) {
		list($name, $sql, $cols) = $section;
		$cols = array_merge($cols, $so_share_cols);
		$forced = ($n == 0) ? $so_vehtype : '';
		list($rows_html, $count) = $so_rows(mysqli_query($mysqli_link, "$base $sql LIMIT 300"), $cols, 1, $forced);

		$head = '';
		foreach ($cols as $c) {
			$head .= "<div class='so-cell so-c-$c sortable' data-col='$c' style='width:" . $so_cols[$c][1] . "px;'>" . $so_cols[$c][0] . "<span class='arrows'><span class='up'>&#9650;</span><span class='down'>&#9660;</span></span></div>";
		}
		$vehicle_form = '';
		if ($n == 0) {
			$vehicle_form = "<form name='vehpost' method='post' action='' style='display:inline; margin-left:6px;'>
				<select name='vehtype' onchange='this.form.submit()'><option value=''>All</option>$contract_vehicle_list</select></form>";
		}
		$so_sections_html .= "<div class='so-section'><div class='bp_label'" . ($n ? " style='margin-top:20px;'" : "") . ">" . ($n ? '' : $pwd_exp_float) . "$name&nbsp;($count)$vehicle_form" . ($n ? '' : $favtext) . "</div>
			<div class='title_bar'><div class='div-table header'>$head</div></div>
			<div class='so-body'>" . ($count ? $rows_html : "<div class='so-empty'>No shared opportunities.</div>") . "</div></div>";
	}
} else {
	// ---------- Flat search list ----------
	$total_records_per_page = 50;
	$where = "et.opportunity_id > 0 $so_match $so_filters";
	if ($so_incumbent_search) {
		$from = "excel_test et JOIN incumbents_test i ON i.opportunity_id = et.opportunity_id AND (i.incumbent_name LIKE '%$so_search_sql%' OR i.website LIKE '%$so_search_sql%')";
		$extra = ", GROUP_CONCAT(DISTINCT i.incumbent_name SEPARATOR ', ') AS incumbents";
		$group = "GROUP BY et.opportunity_id";   // one row per bid, also with several matching incumbents
	} else {
		$from = "excel_test et"; $extra = ''; $group = '';
	}
	$count_row = mysqli_fetch_row(mysqli_query($mysqli_link, "SELECT COUNT(DISTINCT et.opportunity_id) FROM $from WHERE $where"));
	$total_results = (int) $count_row[0];
	$page_no = min(max(1, $page_no), max(1, (int) ceil($total_results / $total_records_per_page)));
	$offset = ($page_no - 1) * $total_records_per_page;

	$order_sql = ($order == 'shared_on') ? "(SELECT MAX(so.shared_on) FROM shared_opportunities so WHERE so.opp_id = et.opportunity_id AND $so_scope)" : "et.$order";
	$result = mysqli_query($mysqli_link, "SELECT $so_columns $extra FROM $from WHERE $where $group ORDER BY $order_sql $ascdesc, et.opportunity_id DESC LIMIT $offset, $total_records_per_page");

	$flat_labels = array('released' => 'Release', 'due' => 'Due Date');
	$forecast = isset($_GET['type'][0]) && $_GET['type'][0] == 'Forecast';
	$cols = array_merge(array('sno'), $forecast ? array('rfp', 'created') : array('released', 'due'),
		array('vehicle', 'type', 'set_aside', 'manager', 'title', 'decision'), $so_incumbent_search ? array('incumbent') : array(), $so_share_cols);
	$sort_fields = array('released' => 'released', 'due' => 'proposal_due', 'rfp' => 'rfp_date', 'created' => 'creation_timestamp', 'vehicle' => 'contract_vehicle',
		'type' => 'response', 'set_aside' => 'set_aside', 'manager' => 'manager', 'title' => 'title', 'decision' => 'decision', 'shared_on' => 'shared_on');

	list($rows_html, $count) = $so_rows($result, $cols, $offset + 1);

	$head = '';
	foreach ($cols as $c) {
		$label = isset($flat_labels[$c]) ? $flat_labels[$c] : $so_cols[$c][0];
		if (isset($sort_fields[$c])) {
			$label = "<a href='?" . htmlspecialchars($srch_val, ENT_QUOTES) . "&amp;sort=" . $sort_fields[$c] . "&amp;ascdesc=$ascdesc'>$label <i class='fa fa-sort' aria-hidden='true'></i></a>";
		}
		$head .= "<div class='so-cell so-c-$c' style='width:" . $so_cols[$c][1] . "px;'>$label</div>";
	}
	$so_list_html = "<div class='bp_label' style='margin-left:-8px;'>Search Details$pwd_exp_float</div>
		<div class='title_bar'><div class='div-table header so-flat-head'>$head</div></div>
		<div class='so-body'>" . ($count ? $rows_html : "<div class='so-empty'>No shared opportunities match this search.</div>") . "</div>";
}
?>
