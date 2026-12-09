<?php
/*
 * Shared Opps: the Agenda page limited to bids shared with partners (shared_opportunities), with share details.
 * Users see the bids they shared; admins see everyone's and can filter by user (includes/shared_opps_page.php).
 * Copied from agenda.php; the rows are built in shared_opps_insert.php.
 */
session_start();
include("./includes/connect_portal123.php");
include_once("./includes/shared_opps_page.php");
if(empty($_SESSION['loggedIn']) || empty($_SESSION['user_id'])) { header("Location: $login");  exit();}

$this_page_name="Shared Opps";
$so_viewer = sop_viewer($mysqli_link);
$stmt = $mysqli_link->prepare("SELECT firstname,lastname,user_role,myfav_bids,password_updated_date FROM users WHERE user_id = ?");
$stmt->bind_param('i', $so_viewer['user_id']);
$stmt->execute();
$getusrdet = $stmt->get_result()->fetch_array();
$stmt->close();
$logged_user_name = $getusrdet[0].' '.$getusrdet[1];
$userRole = $getusrdet[2];

// ---------- Request values ----------
// Lists must be arrays of text and everything else text; anything else in the URL is dropped.
foreach (array('vehicle', 'type', 'set_aside', 'decision') as $k) {
	if (isset($_GET[$k])) {
		$_GET[$k] = is_array($_GET[$k]) ? array_values(array_filter($_GET[$k], function ($v) { return is_string($v) && $v !== ''; })) : array();
		if (!$_GET[$k]) { unset($_GET[$k]); }
	}
}
foreach (array('search', 'dualsearch', 'datesearch', 'sdate', 'edate', 'archived', 'submitted', 'sub_and_can', 'favlist', 'favshow', 'sort', 'ascdesc', 'page_no', 'share_partner', 'share_user') as $k) {
	$_GET[$k] = (isset($_GET[$k]) && is_string($_GET[$k])) ? trim($_GET[$k]) : '';
}
$srch_val = http_build_query(array_filter(array_diff_key($_GET, array('page_no' => 1, '_mode' => 1)), function ($v) { return $v !== ''; }), '', '&');
$h   = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$esc = function ($s) use ($mysqli_link) { return mysqli_real_escape_string($mysqli_link, (string) $s); };

$page_no = max(1, (int) $_GET['page_no']);
$sortable = array('released', 'proposal_due', 'rfp_date', 'creation_timestamp', 'contract_vehicle', 'response', 'set_aside', 'manager', 'title', 'decision', 'shared_on');
$order = in_array($_GET['sort'], $sortable, true) ? $_GET['sort'] : 'shared_on';
$ascdesc = strtoupper($_GET['ascdesc']) == 'DESC' ? 'ASC' : 'DESC';   // the heading links send the current direction, which flips it

// ---------- Share filters ----------

$share_partner = (int) $_GET['share_partner'];
$share_user    = $so_viewer['is_admin'] ? (int) $_GET['share_user'] : 0;
$user_options    = $so_viewer['is_admin'] ? sop_user_options($mysqli_link) : array();
$so_scope        = sop_scope_sql($so_viewer, $share_user);
$partner_options = sop_partner_options($mysqli_link, sop_scope_sql($so_viewer));

// Dates for the date filter (Proposal due / Release / Shared date)
$date_types = array('PD' => 'Proposal Due Date', 'RD' => 'Release Date', 'SD' => 'Shared Date');
$datesearch = isset($date_types[$_GET['datesearch']]) ? $_GET['datesearch'] : '';
$sdate = strtotime($_GET['sdate']) ? date('Y-m-d', strtotime($_GET['sdate'])) : '2014-01-01';
$edate = strtotime($_GET['edate']) ? date('Y-m-d', strtotime($_GET['edate'])) : date('Y-m-d');

// Bids with at least one visible share that matches all share filters
$so_match = " AND et.opportunity_id IN (SELECT so.opp_id FROM shared_opportunities so WHERE $so_scope"

	. ($share_partner > 0 ? " AND so.partner_id = $share_partner" : "")
	. ($datesearch == 'SD' ? " AND DATE(so.shared_on) BETWEEN '$sdate' AND '$edate'" : "") . ")";

// ---------- Agenda filters ----------
$urlsearch = $_GET['search'];
$so_search_sql = $esc($urlsearch);
$so_incumbent_search = ($_GET['dualsearch'] == 'IS');
$so_filters = "";
$searching_for = array();

if ($urlsearch !== '') {
	$searching_for[] = "<strong>" . ($so_incumbent_search ? "Incumbent Text" : "Text") . " : </strong>" . $h($urlsearch);
	if (!$so_incumbent_search) {
		$like = array();
		foreach (array('bidopp', 'response', 'requestor', 'title', 'pop', 'synopsis', 'recruiting', 'decision', 'opportunity_id', 'contractveh_table') as $f) { $like[] = "et.$f LIKE '%$so_search_sql%'"; }
		$so_filters .= " AND (" . implode(' OR ', $like) . ")";
	}
}
$list_filters = array(   // key => array(label, SQL per value)
	'vehicle'   => array('Vehicle(s)', "et.contractveh_table LIKE '%%%s%%'"),
	'type'      => array('Type(s)', "et.response = '%s'"),
	'set_aside' => array('Set-Aside(s)', "et.contractveh_table LIKE '%%%s%%'"),
	'decision'  => array('Decision(s)', "et.decision = '%s'"),
);
foreach ($list_filters as $k => $f) {
	if (empty($_GET[$k])) { continue; }
	$or = array();
	foreach ($_GET[$k] as $v) { $or[] = sprintf($f[1], $esc($v)); }
	$so_filters .= " AND (" . implode(' OR ', $or) . ")";
	$searching_for[] = "<strong>{$f[0]} : </strong>" . $h(implode(' , ', $_GET[$k]));
}
$vehicles_selected   = isset($_GET['vehicle']) ? count($_GET['vehicle']) : 0;
$selected_type_count = isset($_GET['type']) ? count($_GET['type']) : 0;
$set_aside_selected  = isset($_GET['set_aside']) ? count($_GET['set_aside']) : 0;
$decision_selected   = isset($_GET['decision']) ? count($_GET['decision']) : 0;

$phases = array();
if ($_GET['archived'] == 'Archived')    { $phases[] = 'Archived';  $so_filters .= " AND et.status = 'Archived'"; }
if ($_GET['submitted'] == 'Submitted')  { $phases[] = 'Submitted'; $so_filters .= " AND et.is_submitted = 'true'"; }
if ($_GET['sub_and_can'] == 'Archived') { $phases[] = 'Submitted & Cancelled'; $so_filters .= " AND et.is_submitted = 'true' AND et.is_archived = 'Cancelled'"; }
$phase_selected = count($phases);
if ($phases) { $searching_for[] = "<strong>Phase : </strong>" . $h(implode(' & ', $phases)); }

if ($datesearch == 'PD') { $so_filters .= " AND DATE(et.proposal_due) BETWEEN '$sdate' AND '$edate'"; }
if ($datesearch == 'RD') { $so_filters .= " AND DATE(et.released) BETWEEN '$sdate' AND '$edate'"; }
if ($datesearch != '') { $searching_for[] = "<strong>{$date_types[$datesearch]} : </strong>" . date('m/d/Y', strtotime($sdate)) . " <strong>To</strong> " . date('m/d/Y', strtotime($edate)); }


if ($share_partner > 0)   { $searching_for[] = "<strong>Partner : </strong>" . $h(isset($partner_options[$share_partner]) ? $partner_options[$share_partner] : "#$share_partner"); }
if ($share_user > 0)      { $searching_for[] = "<strong>Shared By : </strong>" . $h(isset($user_options[$share_user]) ? $user_options[$share_user] : "#$share_user"); }

// Any filter or search shows the flat list, as on Agenda; otherwise the sections.
$urlmode = ($searching_for || $so_incumbent_search) ? 'Opportunities' : 'Agenda';

// My Favorites keeps the sections and shows only favorite bids.
$favtext = ''; $checked = '';
if ($_GET['favlist'] != '') {
	$fav_ids = array_map('intval', array_keys((array) json_decode((string) $getusrdet['myfav_bids'], TRUE)));
	$so_filters .= " AND et.opportunity_id IN (" . ($fav_ids ? implode(',', $fav_ids) : '0') . ")";
	$favtext = "<div style='padding-left:400px; font-size:18px; color:#3c4db0'>" . ($fav_ids ? "Favorite List" : "Favorite List is Empty.") . "</div>";
	$checked = "checked='checked'";
}

// Vehicle dropdown in the Agenda Item section
$so_vehtype = (isset($_POST['vehtype']) && is_string($_POST['vehtype'])) ? $_POST['vehtype'] : '';
$vehtype_sql = $so_vehtype !== '' ? " AND et.contractveh_table LIKE '%" . $esc($so_vehtype) . "%'" : "";

// ---------- Filter checkboxes ----------
$vehicle_checkboxes = "";
$contract_vehicle_list = "";
$vehicle_result = mysqli_query($mysqli_link, "SELECT vehicle_name FROM contract_vehicles WHERE vehicle_show=1 ORDER BY vehicle_name");
while ($row = mysqli_fetch_row($vehicle_result)) {
	$v = $h($row[0]);
	$on = (isset($_GET['vehicle']) && in_array($row[0], $_GET['vehicle'])) ? " checked" : "";
	$vehicle_checkboxes .= "<input type='checkbox' id='vehicle$v' name='vehicle[]' value='$v'$on> <label for='vehicle$v'> $v</label><br>";
	$contract_vehicle_list .= "<option value='$v'" . ($so_vehtype === $row[0] ? " selected" : "") . ">$v</option>";
}
$decision_checkboxes = "";
$decision_result = mysqli_query($mysqli_link, "SELECT decision_name FROM decision WHERE decision_show=1 ORDER BY decision_id");
while ($row = mysqli_fetch_row($decision_result)) {
	$v = $h($row[0]);
	$on = (isset($_GET['decision']) && in_array($row[0], $_GET['decision'])) ? " checked" : "";
	$decision_checkboxes .= "<input type='checkbox' id='decision$v' name='decision[]' value='$v'$on> <label for='decision$v'> $v</label><br>";
}
$on = function ($key, $value) { return (isset($_GET[$key]) && in_array($value, $_GET[$key])) ? "checked='checked'" : ""; };
$IDChecked = $on('type', 'Industry Day'); $RFIChecked = $on('type', 'RFI'); $DRFPChecked = $on('type', 'Draft RFP');
$RFPChecked = $on('type', 'RFP'); $RFQChecked = $on('type', 'RFQ'); $ForecastChecked = $on('type', 'Forecast');
$aChecked = $on('set_aside', '8(a) Competed'); $assChecked = $on('set_aside', '8(a) Sole-Source'); $HZChecked = $on('set_aside', 'HUBZone');
$WOChecked = $on('set_aside', 'Woman Owned'); $URChecked = $on('set_aside', 'Unrestricted'); $SBChecked = $on('set_aside', 'Small Business'); $SDVOSBChecked = $on('set_aside', 'SDVOSB');
?>
<!DOCTYPE html>
<html 'en-US'>
<head>
<title><?php print $this_page_name; ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="styles/modal.css">
<link rel="stylesheet" href="styles/1.css">
<link rel="stylesheet" href="styles/rcs.css">
<link rel="stylesheet" href="styles/pagination.css">
<link rel="stylesheet" href="fonts/fonts.css">
<link rel="stylesheet" href="styles/search.css">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
<style type="text/css">
<?php include("includes/inline-styles.php"); ?>
.bid_edit { display:none; }
.bid_show { display:block; }
.light_grey_fade2 {
    background: #ffffff;
    background: -moz-linear-gradient(top,  #ffffff 0%, #f1f1f1 50%, #e1e1e1 51%, #f6f6f6 100%);
    background: -webkit-linear-gradient(top,  #ffffff 0%,#f1f1f1 50%,#e1e1e1 51%,#f6f6f6 100%);
    background: linear-gradient(to bottom,  #ffffff 0%,#f1f1f1 50%,#e1e1e1 51%,#f6f6f6 100%);
    filter: progid:DXImageTransform.Microsoft.gradient( startColorstr='#ffffff', endColorstr='#f6f6f6',GradientType=0 );
}

.opp_container:hover { background-color: #3b51b1; color: #fff; } .opp_container99:hover { background-color: #3b51b1; color: #fff; }
.active_bar { background-color: #3b51b1 !important; color: #fff !important; font-weight: 700; font-size: 12px; }
.opp_container { font-size: 12px; border-bottom: 1px solid #efeff1; /*#848484;*/
    /*border-top: 1px solid #c4c5c8;*/
    border-left: 1px solid #c4c5c8;
    border-right: 2px solid #848484; cursor: pointer;}
.bidbuttonhighlight { background: linear-gradient(#3093e7, #173a85); }
.bidbuttonhighlight2 { background: linear-gradient(#FFF, #f0f0f0); }
.bidbuttonhighlight:hover { background: linear-gradient(#3198ef, #1d56d0); }

.div-table:hover div .opp_container99 {
    color: #fff !important;
}
.div-table3:hover div .opp_container99 {
    color: #fff !important;
}
.div-table1:hover div .opp_container99 {
    color: #fff !important;
}
.div-table2:hover div .opp_container99 {
    color: #fff !important;
}
.div-table4:hover div .opp_container99 {
    color: #fff !important;
}

/*---------------------------- Added for sorting purpose Starts Here. ------------------------------------*/
.arrows {
    display: inline-flex;
    flex-direction: column;
    margin-left: 4px;
    line-height: 10px;
    font-size: 11px;
}
.arrows span {
    color: rgba(255,255,255,0.4); /* inactive */
}

.sortable {
    cursor: pointer;
    position: relative;
}
.sortable.asc .up {
    color: #fff;
}
.sortable.desc .down {
    color: #fff;
}

.sortable1 {
    cursor: pointer;
    position: relative;
}
.sortable1.asc .up {
    color: #fff;
}
.sortable1.desc .down {
    color: #fff;
}

.sortable2 {
    cursor: pointer;
	position: relative;
}
.sortable2.asc .up {
    color: #fff;
}

.sortable2.desc .down {
    color: #fff;
}

.sortable3 {
    cursor: pointer;
	position: relative;
}
.sortable3.asc .up {
    color: #fff;
}

.sortable3.desc .down {
    color: #fff;
}

.sortable4 {
    cursor: pointer;
	position: relative;
}
.sortable4.asc .up {
    color: #fff;
}

.sortable4.desc .down {
    color: #fff;
}

.sortable5 {
    cursor: pointer;
	position: relative;
}
.sortable5.asc .up {
    color: #fff;
}

.sortable5.desc .down {
    color: #fff;
}

.sortable6 {
    cursor: pointer;
	position: relative;
}
.sortable6.asc .up {
    color: #fff;
}

.sortable6.desc .down {
    color: #fff;
}

.div-table {
    display: flex;
    border-bottom: 1px solid #ddd;
    padding: 8px;
}
.div-table.header {
    background: #3c3cb3;
    color: white;
    font-weight: bold;
}

.div-table.row {
    background: #fff;
	color:#000;
}
.div-table.row:hover { background-color: #3b51b1; color: #fff; cursor: pointer; }


.div-table1 {
    display: flex;
    border-bottom: 1px solid #ddd;
    padding: 8px;
}
.div-table1.header {
    background: #3c3cb3;
    color: white;
    font-weight: bold;
}
.div-table1.row {
    background: #fff;
	color:#000;
}
.div-table1.row:hover { background-color: #3b51b1; color: #fff; cursor: pointer; }

.div-table2 {
    display: flex;
    border-bottom: 1px solid #ddd;
    padding: 8px;
}
.div-table2.header {
    background: #3c3cb3;
    color: white;
    font-weight: bold;
}
.div-table2.row {
    background: #fff;
	color:#000;
}
.div-table2.row:hover { background-color: #3b51b1; color: #fff; cursor: pointer; }

.div-table3 {
    display: flex;
    border-bottom: 1px solid #ddd;
    padding: 8px;
}
.div-table3.header {
    background: #3c3cb3;
    color: white;
    font-weight: bold;
}
.div-table3.row {
    background: #fff;
	color:#000;
}
.div-table3.row:hover { background-color: #3b51b1; color: #fff; cursor: pointer; }

.div-table4 {
    display: flex;
    border-bottom: 1px solid #ddd;
    padding: 8px;
}
.div-table4.header {
    background: #3c3cb3;
    color: white;
    font-weight: bold;
}
.div-table4.row {
    background: #fff;
	color:#000;
}
.div-table4.row:hover { background-color: #3b51b1; color: #fff; cursor: pointer; }

.div-table5 {
    display: flex;
    border-bottom: 1px solid #ddd;
    padding: 8px;
}
.div-table5.header {
    background: #3c3cb3;
    color: white;
    font-weight: bold;
}
.div-table5.row {
    background: #fff;
	color:#000;
}
.div-table5.row:hover { background-color: #3b51b1; color: #fff; cursor: pointer; }

.div-table6 {
    display: flex;
    border-bottom: 1px solid #ddd;
    padding: 8px;
}
.div-table6.header {
    background: #3c3cb3;
    color: white;
    font-weight: bold;
}
.div-table6.row {
    background: #fff;
	color:#000;
}
.div-table6.row:hover { background-color: #3b51b1; color: #fff; cursor: pointer; }

.col {
    flex: 1;
}
/*---------------------------- Added for sorting purpose Ends Here. --------------------------------------*/
/* Added for blinking Starts here. */
.blink {
  animation: blink-animation 1s linear 45;
  animation-fill-mode: forwards; 
}

@keyframes blink-animation {
  50% {
    opacity: 0;
  }
}
/* Added for blinking ends here. */

/* Shared Opps list */
.so-cell { flex: 0 1 auto; min-width: 0; box-sizing: border-box; padding-right: 8px; overflow-wrap: anywhere; }
.so-c-title { flex: 1 1000 auto; min-width: 160px; }   /* Title takes the spare width and gives way first on small screens */
.div-table.header .so-cell { white-space: nowrap; }
.so-c-released, .so-c-shared_on, .so-c-rfp, .so-c-award, .so-c-pop, .so-c-created { flex-shrink: 0; }
.title_bar { padding-left: 0 !important; }
.so-flat-head a { color: #fff; }
.so-body { border-left: 1px solid #c4c5c8; border-right: 2px solid #848484; }
.so-item { background: #fff; box-shadow: 0 3px 6px 0 rgba(0,0,0,0.35); }
.so-item > .div-table.row { margin: 0; }
.so-empty { background: #fff; color: #888; font-style: italic; padding: 10px; }
.so-badge { display: inline-block; margin: 0 4px 2px 0; padding: 1px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; white-space: nowrap; }
.so-accepted { background: #e3f4e8; color: #1e7b3c; }
.so-rejected { background: #fdecea; color: #b03a2e; }
.so-none { background: #e8eaf0; color: #4b5060; }
.so-details { background: #fff; color: #333; padding: 12px 14px; border-bottom: 1px solid #d5d9e4; font-size: 12px; }
.so-details-title { font-weight: 700; color: #354b9b; font-size: 14px; margin-bottom: 8px; }
.so-details table { width: 100%; border-collapse: collapse; }
.so-details th { background: #eef1fa; color: #354b9b; text-align: left; }
.so-details th, .so-details td { border: 1px solid #d5d9e4; padding: 6px 8px; vertical-align: top; overflow-wrap: anywhere; }
.so-details .so-note { min-width: 160px; }
.so-loading { background: #fff; color: #888; font-style: italic; padding: 10px 14px; }
.so-filters { clear: both; padding: 6px 0 6px 2px; color: #c6c7d8; font-size: 12px; font-weight: 700; }
.so-filters label { margin: 0 18px 0 0; font-weight: 700; }
.so-filters select { margin-left: 5px; height: 22px; max-width: 220px; color: #000; font-weight: normal; }
</style>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.js"></script>
<link rel="stylesheet" href="<?php echo $baseurl; ?>/styles/style.css">
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.3/themes/base/jquery-ui.css">
</head>
<body>
<?php 
if (isset($profile_first_name)) { $login_name=$profile_first_name; } else { $login_name="Login"; }
//include("includes/header.php"); 
				$lastPasswordDate = new DateTime(date($getusrdet[4]));
				$currentDate	  = new DateTime(date('Y-m-d'));
				$interval = $currentDate->diff($lastPasswordDate);
				if(($interval->days > 23)  and ($interval->days <= 29)) {
					$pwd_exp_string = "Your password expires in ".(30-$interval->days)." day(s).";
				}else{
					$pwd_exp_string = "";
				}
				// Shown at the right of the first list heading (shared_opps_insert.php), above the table.
				$pwd_exp_style = "font-size:15px; font-weight:700; color:#d00000; font-family:'Segoe UI', Arial, sans-serif;";
				$pwd_exp_float = $pwd_exp_string !== "" ? "<span id='pwd_exp_string_id' style=\"float:right; margin-left:20px; $pwd_exp_style\">$pwd_exp_string</span>" : "";
?>
<div style="position:fixed; width:100%; z-index:2; height:134px;" class="topnav" id="myTopnav"> 
	  <div style="display: inline;top:9px; left:20px; position:relative; float:left; font-family:'Segoe UI';">
	  <span style="font-size:15px; font-weight:700; color:#fff;"><a href="<?php echo $baseurl; ?>/agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review">BidPortal V2.0</a></span>&nbsp;&nbsp;&nbsp;

	  <a class="default-btn" href="<?php echo $baseurl; ?>/agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review">Agenda</a>&nbsp;&nbsp;

	  <a class="default-btn" href="<?php echo $baseurl; ?>/agenda_addendums.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review">Addenda</a>&nbsp;&nbsp;

	  <a class="default-btn" href="<?php echo $baseurl; ?>/agenda_addendums_uniform_headers.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review">Addenda uniform headers</a>&nbsp;&nbsp;

	  <a class="default-btn" href="<?php echo $baseurl; ?>/fc_agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review">8(a) Opportunities</a> 

	  <a class="default-btn" href="<?php echo $baseurl; ?>/directed_8a_agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review">8(a) Directed</a> 

	  <a class="default-btn" href="<?php echo $baseurl; ?>/contract_vehicles.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review">Contract Vehicles</a>&nbsp;

	  <a class="default-btn active1" href="<?php echo $baseurl; ?>/shared_opps.php">Shared Opps</a>
	   </div>
</div>
<div style="z-index:3; margin-left:25%; position:fixed; right: 27px; top:9px;">
  		<div style="display: inline; float: right; position:relative; font-size:15px; font-weight:700; color:#fff; font-family:'Segoe UI">
		<?php
		if($_SESSION['access_level']=='103') { ?>
		<a href="#" onclick="switchToTab2(); return false;" style="color:#fff; text-decoration: none;">Switch to State</a>&nbsp;|&nbsp;<?php } echo $logged_user_name; ?></div>
</div>
<form id="bidportal" action="" method="get" style="margin:0px; padding:0px;">
<div style="height:42px;"></div>
<div id='menu_group' style="width: 96%;
    margin-left: 2%;
    z-index: 2;
    padding: 1px 10px;
    background-color: rgba(0,0,0,0.1);
    position: fixed;
    -webkit-box-shadow: inset 0px 0px 17px -1px rgba(0,0,0,.7);
    -moz-box-shadow: inset 0px 0px 17px -1px rgba(0,0,0,.7);
    box-shadow: inset 0px 0px 17px -1px rgba(0,0,0,.7);">
    <div class="btn-group">
        <?php
		$getmngr = mysqli_query($mysqli_link,"SELECT manager_name FROM managers"); ?>
		<div class="btn-group" style='float:left; font-size:15px; font-weight:700; padding-top: 10px; padding-left: 2px;'>
			<ul id="nav">
				<li>
				<button type="button" class="collapsible"><img src="<?php echo $baseurl; ?>/images/menu-ico.png" style="margin-right: 10px; margin-top: 7px;"></button>

			<div class="content">
			<ul>
			<?php if($userRole == 'admin') {?>
				<li><a href="<?php echo $baseurl;?>/add_contract_vehicle.php" target="_blank">Add Contract Vehicle</a></li>
				<li><a href="<?php echo $baseurl;?>/add_business_entity.php" target="_blank">Add Business Entity</a></li>
				<li><a href="<?php echo $baseurl;?>/add_manager.php" target="_blank">Add Manager</a></li>
			<?php } ?>
				<li><a href="<?php echo $baseurl;?>/addrole_add_opportunity.php" target="_blank">Manage Ops</a></li>
			<?php if(mysqli_num_rows($getmngr) > 0) { ?>
			  <li><a href="<?php echo $baseurl; ?>/agenda.php?search=&_mode=Agenda&mngr=rusvk54m">Assigned List</a></li>
			  <?php } ?>
			  <li><a href="<?php echo $baseurl; ?>/agenda.php?search=&_mode=Agenda&favlist=jklms27v">Favorite List</a></li>
			  <li><a href="<?php echo $baseurl;?>/advanced_search.php" target="_blank">Advanced Search</a></li>
			  <li><a href="<?php echo $baseurl;?>/changepwd.php">Change Password</a></li>
			  <li><a href="<?php echo $baseurl;?>/addrole_8a_direct_add_opportunity.php" target="_blank">8(a) Directed</a></li>
			  <li><a href="<?php echo $baseurl;?>/logout.php">Logout</a></li>
			</ul>
			</li>
		</ul></div>
        <div style="display:inline-block;"> 
            <div class="btn-group" style='float:left;'>
				<div style='text-align:center; color:#fff; font-size:12px; color:#c6c7d8; margin-left:-4px;'>
					<select name="dualsearch" id="dualsearch">
						<option value="">Search text&nbsp;.&nbsp;.&nbsp;.&nbsp;.&nbsp.</option>
						<option value="IS"<?php if($_GET['dualsearch']=='IS') { echo " selected"; }  ?>>Search incumbent</option>
					</select>
				</div>
				<div style='color:#fff; font-size:12px; color:#c6c7d8; padding-top:5px;'>
					<input type="text" name="search" id="search" placeholder="Search text&nbsp;.&nbsp;.&nbsp;.&nbsp;.&nbsp;." autocomplete="off" style="width:96%;" value="<?php echo $h($_GET['search']); ?>">
<!--				<input type="text" name="incumbent_search" id="incumbent_search" placeholder="Search incumbent&nbsp;.&nbsp;.&nbsp;.&nbsp;.&nbsp;." autocomplete="off" style="width:96%;" value="<?php //if(($_GET['incumbent_search'] != "")) {echo $_GET['incumbent_search'];} else{ echo ""; } ?>">   -->
				</div>
			</div>

            <div class="btn-group" style='float:left;'> 
                <div style='text-align:left; font-weight:700; color:#fff; font-size:12px; color:#c6c7d8; padding-top:4px;'>Contract Vehicle</div>
                <div class="dropdown">
                <div name="_status2" id="_status2" onclick="dropvehicle()" class="dropbtnopen" style='width: 120px;
    margin-right: 10px; display: inline-block; background: #fff; padding-left: 4px;
    border: 1px solid #2a2d3a; padding-bottom: 1px; margin-top:2px;'>
                <?php print ($vehicles_selected . " Selected" ); ?>
                </div>
                  <div id="myDropdown4" class="dropdown-content" style="top:26px; left:-1px; padding-left:5px; padding-top:4px; font-size:12px; background-color:#fff; min-width: 131px;">
                  		<?php print $vehicle_checkboxes; ?>
    					<!-- <input type="submit" class='select_color' style="float: right; 
    margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="Apply"> -->
                       <input type="button" onclick="select_all_boxes();" class='select_color' style="float: left; 
    margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="All">
                        <input type="button" onclick="select_no_boxes();" class='select_color' style="float: left; 
    margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="None">	
                  </div>
                </div>
        	</div>
<!------------------------------- Type Filter Starts Here. --------------------------------------->
<div class="btn-group" style='float:left;'> 
<div style='text-align:left; font-weight:700; color:#fff; font-size:12px; color:#c6c7d8; padding-top:4px;'>Opportunity Type</div>
<div class="dropdown">
<div name="_status8" id="_status8" onclick="droptype()" class="dropbtnopen" style='width: 120px;
margin-right: 10px; display: inline-block; background: #fff; padding-left: 4px;
border: 1px solid #2a2d3a; padding-bottom: 1px;  margin-top:2px;'>
<?php print ($selected_type_count. " Selected"); ?>
</div>
  <div id="myDropdown8" class="dropdown-content" style="top:26px; left:-1px; padding-left:5px; padding-top:4px; font-size:12px; background-color:#fff; min-width: 131px">
		<input type='checkbox' id='Industry Day' name='type[]' value='Industry Day' <?php echo  $IDChecked;?> ><label for='Industry Day'>&nbsp;Industry Day</label><br>
		<input type='checkbox' id='RFI' name='type[]' value='RFI' <?php echo $RFIChecked;?>>
							  <label for='RFI'>RFI</label><br>
		<input type='checkbox' id='Draft RFP' name='type[]' value='Draft RFP' <?php echo $DRFPChecked;?>><label for='Draft RFP'>&nbsp;Draft RFP</label><br>
		<input type='checkbox' id='RFP' name='type[]' value='RFP' <?php echo $RFPChecked;?>>
							  <label for='RFP'>RFP</label><br>
		<input type='checkbox' id='RFQ' name='type[]' value='RFQ' <?php echo $RFQChecked;?>>
							  <label for='RFQ'>RFQ</label><br>
		<input type='checkbox' id='Forecast' name='type[]' value='Forecast' <?php echo $ForecastChecked;?>>
							  <label for='Forecast'>Forecast</label><br>
		<input type="button" onclick="select_all_type_boxes();" class='select_color' style="float: left; 
margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="All">
		<input type="button" onclick="select_no_type_boxes();" class='select_color' style="float: left; 
margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="None">	
  </div>
  </div></div>
<!-------------------------------------- Type Filter Ends Here. ------------------------------------>
<!------------------------------- Set Aside Filter Starts Here. --------------------------------------->
<div class="btn-group" style='float:left;'> 
<div style='text-align:left; font-weight:700; color:#fff; font-size:12px; color:#c6c7d8; padding-top:4px;'>Set-Aside</div>
<div class="dropdown">
<div name="_status9" id="_status9" onclick="dropsetaside()" class="dropbtnopen" style='width: 120px;
margin-right: 10px; display: inline-block; background: #fff; padding-left: 4px;
border: 1px solid #2a2d3a; padding-bottom: 1px;  margin-top:2px;'>
<?php print ($set_aside_selected. " Selected"); ?>
</div>
  <div id="myDropdown9" class="dropdown-content" style="top:26px; left:-1px; padding-left:5px; padding-top:4px; font-size:12px; background-color:#fff; min-width: 131px">
		<input type='checkbox' id='8(a) Competed' name='set_aside[]' value='8(a) Competed' <?php echo $aChecked;?>>
			<label for='8(a) Competed'>8(a) Competed</label><br>
		<input type='checkbox' id='8(a) Sole-Source' name='set_aside[]' value='8(a) Sole-Source' <?php echo $assChecked;?>>
			<label for='8(a) Sole-Source'>8(a) Sole-Source</label><br>
		<input type='checkbox' id='HUBZone' name='set_aside[]' value='HUBZone' <?php echo $HZChecked;?>>
			<label for='HUBZone'>HUBZone</label><br>
		<input type='checkbox' id='Woman Owned' name='set_aside[]' value='Woman Owned' <?php echo $WOChecked;?>>
			<label for='Woman Owned'>Woman Owned</label><br>
		<input type='checkbox' id='Unrestricted' name='set_aside[]' value='Unrestricted' <?php echo $URChecked;?>>
			<label for='Unrestricted'>Unrestricted</label><br>
		<input type='checkbox' id='Small Business' name='set_aside[]' value='Small Business' <?php echo $SBChecked;?>>
			<label for='Small Business'>Small Business</label><br>
		<input type='checkbox' id='SDVOSB' name='set_aside[]' value='SDVOSB' <?php echo $SDVOSBChecked;?>>
			<label for='Small Business'>SDVOSB</label><br>
		<input type="button" onclick="select_all_set_aside_boxes();" class='select_color' style="float: left; 
margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="All">
		<input type="button" onclick="select_no_set_aside_boxes();" class='select_color' style="float: left; 
margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="None">	
  </div>
  </div></div>
<!-------------------------------------- Set Aside Filter Ends Here. ------------------------------------>
<!-- Decision filter -->
<div class="btn-group" style='float:left;'> 
<div style='text-align:left; font-weight:700; color:#fff; font-size:12px; color:#c6c7d8; padding-top:4px;'>Decision</div>
<div class="dropdown">
<div name="_status3" id="_status3" onclick="dropdecision()" class="dropbtnopen" style='width: 120px;
margin-right: 10px; display: inline-block; background: #fff; padding-left: 4px;
border: 1px solid #2a2d3a; padding-bottom: 1px;  margin-top:2px;'>
<?php print ($decision_selected . " Selected" ); ?>
</div>
  <div id="myDropdown5" class="dropdown-content" style="top:26px; left:-1px; padding-left:5px; padding-top:4px; font-size:12px; background-color:#fff; min-width: 153px">
		<?php print $decision_checkboxes; ?>
		<!-- <input type="submit" class='select_color' style="float: right; 
margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="Apply"> -->
		<input type="button" onclick="select_dec_all_boxes();" class='select_color' style="float: left; 
margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="All">
		<input type="button" onclick="select_dec_no_boxes();" class='select_color' style="float: left; 
margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="None">	
  </div>
</div>
</div>
<!-- Decision filter -->
<!-- Archived filter -->
<div class="btn-group" style='float:left;'> 
<div style='text-align:left; font-weight:700; color:#fff; font-size:12px; color:#c6c7d8; padding-top:5px;'>Phase</div>
<div class="dropdown">
<div name="_status4" id="_status4" onclick="dropPhase()" class="dropbtnopen" style='width: 120px;
 display: inline-block; background: #fff; padding-left: 4px;
border: 1px solid #2a2d3a; padding-bottom: 1px;  margin-top:2px;'>
<?php print ($phase_selected . " Selected" ); ?>
</div>

<div id="myDropdown6" class="dropdown-content" style="top:26px; left:-1px; padding-left:5px; padding-top:4px; font-size:12px; background-color:#fff; min-width: 145px">
		<input type="checkbox" id="archived" name="archived" value="Archived" <?php if($_GET['archived'] == 'Archived') {echo "checked='checked'";}?>>
		<label for='archived'>Archived</label><br/>
		<input type="checkbox" id="submitted" name="submitted" value="Submitted" <?php if($_GET['submitted'] == 'Submitted') {echo "checked='checked'";}?>>
		<label for='submitted'>Submitted</label> <br/>
		<input type="checkbox" id="sub_and_can" name="sub_and_can" value="Archived" <?php if($_GET['sub_and_can'] == 'Archived') {echo "checked='checked'";}?>>
		<label for='sub_and_can'>Submitted & Cancelled</label>
</div>
<!--	
<select name="bnpphase" style="height:23px">
	<option value="">Select</option>
	<option value="Archived"<?php //if($_GET['bnpphase']=='Archived') { echo "selected"; }  ?>>Archived</option>
	<option value="Submitted"<?php //if($_GET['bnpphase']=='Submitted') { echo "selected"; }  ?>>Submitted</option>
	<option value="Archived & Submitted"<?php //if($_GET['bnpphase']=='Archived & Submitted') { echo "selected"; }  ?>>Archived & Submitted</option>
</select> -->
		<!-- <input type="submit" class='select_color' style="float: right; 
margin-right: 4px; margin-bottom: 4px; border-radius: 5px; font-size: 12px; padding-bottom:2px;" value="Apply"> -->
</div>
</div>
<!--
<div class="btn-group" style='float:left;'> 
<div style='text-align:left; font-weight:700; color:#fff; font-size:12px; color:#c6c7d8; padding-top:5px;'>Archived</div>
<div class="dropdown">
 <input style="width:45px; height:22px;" type="checkbox" name="bnpphase" id="bnpphase" value="Archived" <?php //if($_GET['bnpphase']=='Archived') { echo "checked"; }  else { echo ""; }?> >
</div>
</div> -->
<!-- Date filter -->
<div class="btn-group" style='float:left;'> 
<div style='text-align:center; color:#fff; font-size:12px; color:#c6c7d8;'>
<select name="datesearch" id="datesearch" style='margin-left: 4px;'>
<option value="">Select date type</option>
<option value="PD"<?php if($_GET['datesearch']=='PD') { echo " selected"; }  ?>>Proposal due date</option>
<option value="RD"<?php if($_GET['datesearch']=='RD') { echo " selected"; }  ?>>Release date</option>
<option value="SD"<?php if($_GET['datesearch']=='SD') { echo " selected"; }  ?>>Shared date</option>
</select> &nbsp;
<input type="checkbox" name="favourite_bids" id="favourite_bids" style="width: 15px; height: 15px;" <?php echo $checked;?>><span id="fav_bids_span" style="color:#ffff00">&nbsp;My Favorites</span>&nbsp;
<!-- <input type="checkbox" name="fc_bids" id="fc_bids" style="width: 15px; height: 15px;" <?php //echo $checked;?>><span id="fc_bids_span" style="color:#ffff00"><label for='fc_bids' style="cursor: pointer;">Upcoming Opportunities</label></span> -->
</div>
<div style="top:26px; left:-1px; padding-left:5px; padding-top:4px; font-size:12px;">
<input type="date" name="sdate" id="sdate" value="<?php echo $h($_GET['sdate']); ?>" >&nbsp;<input type="date" name="edate" id="edate" value="<?php echo $h($_GET['edate']); ?>">
<input type="submit" name="datesubmit" class='select_color' style=" 
border-radius: 5px; font-size: 12px; padding-bottom:2px; font-weight: bold; margin-left: 5px;" value="Submit">

<input type="button" name="clearFilters" class='select_color' style=" 
border-radius: 5px; font-size: 12px; padding-bottom:2px; font-weight: bold; margin-left: 3px;" value="Clear" onClick="clearFilterFields();">
</div>
</div>
</div>

<!-- Checkbox for Favorite Bids. -->

<!--
<a style="cursor:pointer;" href="<?php //echo $baseurl;?>/agenda.php?search=&_mode=Agenda&favlist=jklms27v"> <font color="#FFFF" style="margin-left: 225px;">My Favorite Bids</font> 
<img src="images/star-gray.gif" border="0" title="Click to See Your Favourites" style="width:18px; width: 27px; margin-top: -20px; height: 27px; margin-bottom: 5px;"> 
</a> -->
</div> 
<!-- Share filters -->
<div class="so-filters">

	<label>Partner <select name="share_partner"><option value="">All</option>
		<?php foreach ($partner_options as $value => $label) { echo "<option value='$value'" . ($share_partner === $value ? " selected" : "") . ">" . $h($label) . "</option>"; } ?></select></label>
	<?php if ($so_viewer['is_admin']) { ?>
	<label>Shared By <select name="share_user"><option value="">All users</option>
		<?php foreach ($user_options as $value => $label) { echo "<option value='$value'" . ($share_user === $value ? " selected" : "") . ">" . $h($label) . "</option>"; } ?></select></label>
	<?php } ?>
</div>
</div>

<div id="so_menu_space" style="clear:both; height:102px;"></div>
<script>
// The filter bar is fixed and can wrap to more lines on small screens: keep its background and the space below it in step.
function soFitMenu() {
	var bottom = Math.ceil(document.getElementById("menu_group").getBoundingClientRect().bottom);
	document.getElementById("myTopnav").style.height = bottom + "px";
	document.getElementById("so_menu_space").style.height = (bottom - 32) + "px";
}
soFitMenu();
window.addEventListener("load", soFitMenu);
window.addEventListener("resize", soFitMenu);
</script>
</form>
<?php include("includes/share_screen.php"); ?>
<?php
include("shared_opps_insert.php");

if ($urlmode == 'Agenda') {
	echo "<div style='padding-bottom:30px;'><div class='clearfix' style='display:inline-block; vertical-align:top; width:96%; margin-left:2%;'>$so_sections_html</div></div>";
} else {
	// Page links and "Displaying" text, shown above and below the flat list (50 bids per page).
	$total_no_of_pages = max(1, (int) ceil($total_results / $total_records_per_page));
	$page_link = function ($n, $label) use ($srch_val, $h) { return "<li><a href='?" . $h($srch_val) . "&amp;page_no=$n'>$label</a></li>"; };
	$links = $page_no > 1 ? $page_link($page_no - 1, 'Previous') : "<li class='disabled'><a>Previous</a></li>";
	$last_shown = 0;
	for ($n = 1; $n <= $total_no_of_pages; $n++) {
		if ($n > 2 && $n < $total_no_of_pages - 1 && abs($n - $page_no) > 2) { continue; }
		if ($n > $last_shown + 1) { $links .= "<li><a>...</a></li>"; }
		$links .= $n == $page_no ? "<li class='active'><a>$n</a></li>" : $page_link($n, $n);
		$last_shown = $n;
	}
	$links .= $page_no < $total_no_of_pages ? $page_link($page_no + 1, 'Next') . $page_link($total_no_of_pages, 'Last &rsaquo;&rsaquo;') : "<li class='disabled'><a>Next</a></li>";
	$from = $total_results ? ($page_no - 1) * $total_records_per_page + 1 : 0;
	$to = min($page_no * $total_records_per_page, $total_results);
	$pager = "<div style='display:flex; margin:6px 2%; align-items:center; font-weight:700; color:#464758;'>
		<div style='width:18%;'>Page $page_no of $total_no_of_pages</div>
		<div style='width:64%; text-align:center;'><ul class='pagination'>$links</ul></div>
		<div style='width:18%; text-align:right;'>Displaying&nbsp;:&nbsp; $from - $to &nbsp;of&nbsp; $total_results</div></div>";

	echo "<div style='display:flex; justify-content:space-between; margin:0 2%;'>
			<div class='bp_label' style='width:auto;'>Searching for :: " . implode('&nbsp;&nbsp;', $searching_for) . "</div>
			<div class='text1' style='font-weight:bold;'><a class='hometext1' href='$baseurl/shared_opps.php'><i class='fa fa-home' aria-hidden='true'></i> Shared Opps Home</a></div>
		</div>
		$pager
		<div class='clearfix' style='width:96%; margin-left:2%;'>$so_list_html</div>
		$pager";
}
?>
<div style="clear:both"></div>

<!-- Footer -->
<?php include("includes/footer.php"); ?>
<script>
function myFunction() {
  var x = document.getElementById("myTopnav");
  if (x.className === "topnav") {
    x.className += " responsive";
  } else {
    x.className = "topnav";
  }
}
</script>

<script>
function dropdownshow2() {
  document.getElementById("myDropdown2").classList.toggle("show");
}

window.onclick = function(event) {
	if (!event.target.matches('.dropbtn')) {
		var dropdowns = document.getElementsByClassName("dropdown-content");
		var i;
		for (i = 0; i < dropdowns.length; i++) {
		  var openDropdown = dropdowns[i];
		  if (openDropdown.classList.contains('show')) {
			openDropdown.classList.remove('show');
		  }
		}
	}
}

/*function hidevehicle() {
	alert('test');
document.getElementById("myDropdown4").classList.toggle("show");
}*/

function dropvehicle() {
	document.getElementById("myDropdown4").classList.toggle("show");
	//document.getElementById('search').value = '';
	document.getElementById("_mode").value = "Opportunities";
	document.getElementById("ur").checked = false;
	var ele=document.getElementsByName('status[]');  
	for(var i=0; i<ele.length; i++)
	{  
		   if(ele[i].type=='checkbox')
		   {  
				//if (i == 1) { ele[i].checked=true; }  else { ele[i].checked=false; }
				if (ele[i].value == 'Undecided') { ele[i].checked=true; }  else { ele[i].checked=false; }
		   }
	} 
}
/*document.getElementById("myDropdown4").addEventListener("onmouseout", function(event) {
	document.getElementById("myDropdown4").classList.remove("show");
});*/


function droptype() {
	document.getElementById("myDropdown8").classList.toggle("show");
	//document.getElementById('search').value = '';
	document.getElementById("_mode").value = "Opportunities";
	document.getElementById("ur").checked = false;
	var ele=document.getElementsByName('type[]');  
	for(var i=0; i<ele.length; i++)
	{  
		   if(ele[i].type=='checkbox')
		   {  
				//if (i == 1) { ele[i].checked=true; }  else { ele[i].checked=false; }
				if (ele[i].value == 'Undecided') { ele[i].checked=true; }  else { ele[i].checked=false; }
		   }
	} 
}

function dropsetaside() {
	document.getElementById("myDropdown9").classList.toggle("show");
	//document.getElementById('search').value = '';
	document.getElementById("_mode").value = "Opportunities";
	document.getElementById("ur").checked = false;
	var ele=document.getElementsByName('type[]');  
	for(var i=0; i<ele.length; i++)
	{  
		   if(ele[i].type=='checkbox')
		   {  
				//if (i == 1) { ele[i].checked=true; }  else { ele[i].checked=false; }
				if (ele[i].value == 'Undecided') { ele[i].checked=true; }  else { ele[i].checked=false; }
		   }
	} 
}

function dropdecision() {
	document.getElementById("myDropdown5").classList.toggle("show");
	//document.getElementById('search').value = '';
	document.getElementById("_mode").value = "Opportunities";
	document.getElementById("ur").checked = false;
	var ele=document.getElementsByName('status[]');  
	for(var i=0; i<ele.length; i++)
	{  
		   if(ele[i].type=='checkbox')
		   {  
				//if (i == 1) { ele[i].checked=true; }  else { ele[i].checked=false; }
				if (ele[i].value == 'Undecided') { ele[i].checked=true; }  else { ele[i].checked=false; }
		   }
	} 
}

function dropPhase(){
	document.getElementById("myDropdown6").classList.toggle("show");
	document.getElementById("_mode").value = "Opportunities";
	/*document.getElementById("ur").checked = false;
	var ele=document.getElementsByName('phase[]');  
	for(var i=0; i<ele.length; i++)
	{  
		   if(ele[i].type=='checkbox')
		   {  
				//if (i == 1) { ele[i].checked=true; }  else { ele[i].checked=false; }
				if (ele[i].value == 'Undecided') { ele[i].checked=true; }  else { ele[i].checked=false; }
		   }
	} */
}

window.onclick = function(event) {
  if (!event.target.matches('.dropbtnopen')) {
    var dropdowns = document.getElementsByClassName("dropdown-content");
    var i;
    for (i = 0; i < dropdowns.length; i++) {
      var openDropdown = dropdowns[i];
      if (openDropdown.classList.contains('show')) {
      }
    }
  }
}
</script>

<script>
$(document).ready(function(){
	//$("#search").prop("style","display:block");
	//$("#incumbent_search").prop("style","display:none");
	
	$("#dualsearch").change(function(){
		var selectedValue = '';
		 selectedValue = $('#dualsearch').val();
			if(selectedValue == 'IS') {
				$("#search").val('');
				$("#search").prop('placeholder', 'Search Incumbent . . . . . ');
				$("#search").prop('autocomplete', 'on');

// Auto Search For Incumbents Starts Here.		
				$("#search").autocomplete({
					source: function( request, response ) {
						$.ajax({
							url		: 'ajax_get_incumbent_names.php',
							dataType: "JSON",
							method	: 'post',
							data: {
								search_string: request.term,
							},
							success: function( data ) {
								response( $.map( data, function( item ) {
									return {
										label: item,
										value: item,
									}
								}));
							}
						});
					},
			autoFocus: true,	      	
			minLength: 1,
			select: function( event, ui ) {}	
		});
// Auto Search For Incumbents Ends Here.					
			}else{
				$("#search").val('');
				$("#search").prop('placeholder', 'Search Text . . . . . ');
			}
	});

/*	$("#dualsearch").change(function(){
		var selectedValue = '';
		 selectedValue = $('#dualsearch').val();
		if(selectedValue == '') {
			$("#search").show();
			$("#incumbent_search").hide();
			$("#incumbent_search").val('');
		}else if(selectedValue == 'IS') {
			$("#incumbent_search").show();
			$("#search").hide();
			$("#search").val('');
		}
	});

/*	$("#bidportal").submit(function(){
		var searchVal		   = $("#search").val();
		var IncumbentSearchVal = $("#incumbent_search").val();
alert("Search Value Is :: "+searchVal);
alert("Incumbent Search Value Is :: "+IncumbentSearchVal);
		if(searchVal != ""){
			$("#search").prop("style","display:block");
		}else{
			$("#incumbent_search").prop("style","display:none");
		}
		
		if(IncumbentSearchVal != ""){
			$("#incumbent_search").prop("style","display:block");
		}else{
			$("#search").prop("style","display:none");
		}
	});
*/
	$("#sdate,#edate").click(function(){
		var datetype = $("#datesearch").val();
		if(datetype == ''){
			alert("Please select date type.");
		}
	});
	
	$("#datesearch").change(function(){
		var datetype = this.value;
		if(datetype != '')
		 {
			$("#sdate").attr("readonly", false);
			$("#edate").attr("readonly", false);
		 }
		 else
		 {
			$("#sdate").attr("readonly", true);
			$("#edate").attr("readonly", true);
			$("#sdate").val('');
			$("#edate").val('');
		 }
		});
		$("#datesearch").trigger("change");

//JQuery code to toggle fav bids starts here.
	$("#favourite_bids").click(function() {
		var status = $("#favourite_bids").is(':checked');
		if(status){	
			window.location.href= "<?php echo $baseurl; ?>"+"/shared_opps.php?favlist=1";
		}else{	
			window.location.href = "<?php echo $baseurl; ?>"+"/shared_opps.php";
		}
	});
//JQuery code to toggle fav bids ends here.
//JQuery code to toggle Forecast bids starts here.
	$("#fc_bids").click(function() {
		var fc_status = $("#fc_bids").is(':checked');
		if(fc_status){	
			window.open("<?php echo $baseurl; ?>"+"/fc_agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review", "_blank");
		}else{	
			window.location.href = "<?php echo $baseurl; ?>"+"/shared_opps.php";
		}
	});
//JQuery code to toggle Forecast bids ends here.


/*	$("#archived").change(function() {
		var ischecked = $(this).is(':checked');
		if(ischecked)
		  $("#sub_and_can").prop('disabled',true);
		else
		  $("#sub_and_can").prop('disabled',false);
    }); 

	$("#submitted").change(function() {
		var ischecked = $(this).is(':checked');
		if(ischecked)
		  $("#sub_and_can").prop('disabled',true);
		else
		  $("#sub_and_can").prop('disabled',false);
    }); */
	
	$("#submitted,#archived").change(function() {
		var sub_checked  = $('#submitted').is(':checked');
		var arch_checked = $('#archived').is(':checked');

		if(sub_checked || arch_checked) {
		  $("#sub_and_can").prop('disabled',true);
		  $("#sub_and_can").prop('checked',false);
		}else{
		  $("#sub_and_can").prop('disabled',false);
		  $("#sub_and_can").prop('checked',false);
		}
    });


	$("#sub_and_can").change(function() {
		var ischecked = $(this).is(':checked');
		if(ischecked){
		  $("#archived").prop('disabled',true);
		  $("#submitted").prop('disabled',true);
		  $("#submitted").prop('checked',false);
		  $("#archived").prop('checked',false);
		}else{
		  $("#archived").prop('disabled',false);
		  $("#submitted").prop('disabled',false);
		}
    }); 

	$(document).on('click', '.Btn_showView', function() {
		var oppid = $(this).val();
		$("#oppdet_view_"+oppid).show();
		$("#oppdet_"+oppid).hide();
	});

	$(document).on('click', '.Btn_showEdit', function() {
		var oppid = $(this).val();
		$("#oppdet_view_"+oppid).hide();
		$("#oppdet_"+oppid).show();
	});
});
// opportunity update details in agenda
function submitoppform($opp_id)
{
	var formData = $('#oppdet_'+$opp_id).serialize();
	$.ajax({
		type: 'POST',
		url: 'ajax_oppdet_update.php',
		data: formData,
		success: function(response) {
			//alert(response);
			location.reload();
		}
	});
}

/*function submitform()
{
var formData = $('#proposalarea').serialize();
$.ajax({
type: 'POST',
url: 'ajax_status_update.php',
data: formData,
success: function(response) {
	//alert(response);
    location.reload();
}
});
}*/

function validateReasonText(idc){
	var decisionValue = document.getElementById("decision_edit" + idc).value;
	var reasonText = document.getElementById("reason" + idc).value;
	if((decisionValue == 'No Bid') || (decisionValue == "Ineligible")){	
		if(reasonText == ''){	
			document.getElementById('reason' + idc).style.borderWidth = 'medium';
			document.getElementById('reason' + idc).style.borderColor = 'red';
			document.getElementById('reasonError').innerHTML = 'Please provide reason for No Bid.';
			document.getElementById('reasonError').style.display = 'block';
			return false;
		}
	}
}
var is_fav_page = "<?php echo $_GET['favshow']; ?>";
function blurfunction(namea,valueb,idc) {
	var namea = namea;
	var valueb = valueb;
	var idc = idc;
    var returnValue = '';
	//var whichphase = document.getElementById("opp_status" + idc).value;
	//var submittedcheckbox = document.getElementById('is_submitted' + idc).checked; 
	//var archivedcheckbox  = document.getElementById('is_archived' + idc).checked;
	if (namea=='decision') {
		if ((valueb == "Bid") || (valueb == "Bid")) { 
			document.getElementById("opp_status" + idc).value = "Current Proposal Workload";
			document.getElementById("is_submitted" + idc).disabled = false;

	//	Added for Business Entity Field Starts Here.  		
			document.getElementById('business_entity_edit' + idc).style.display = 'block';
			document.getElementById('be' + idc).style.display = 'block';
			document.getElementById('business_entity_edit' + idc).setAttribute('required', '');
    // Added for Business Entity Field Ends Here.  
		}
		if ((valueb == "Review") || (valueb == "Review")) {
			document.getElementById("opp_status" + idc).value = "Under Review";	
			document.getElementById("is_submitted" + idc).disabled = false;
	//	Added for Business Entity Field Starts Here.  		
			/*document.getElementById('business_entity_edit' + idc).style.display = 'none';
			document.getElementById('be').style.display = 'none';
			document.getElementById("business_entity_edit" + idc).removeAttribute('required');*/
    // Added for Business Entity Field Ends Here.  
		}
		if ((valueb == "Cancelled") || (valueb == "Cancelled")) {
			document.getElementById("opp_status" + idc).value = "Archived";	
//			document.getElementById("is_awarded" + idc).value = "Cancelled";	
//			document.getElementById("is_submitted" + idc).disabled = true;
//			document.getElementById('is_archived' + idc).checked = true; 
	 // Added for Business Entity Field Starts Here.  
			/*document.getElementById('business_entity_edit' + idc).style.display = 'none';
			document.getElementById('be'+ idc).style.display = 'none';
			document.getElementById("business_entity_edit" + idc).removeAttribute('required');*/
	 // Added for Business Entity Field Ends Here.  
		}
// Added for Decision Pending.
		if ((valueb == "Decision Pending") || (valueb == "Decision Pending")) { 
			document.getElementById("opp_status" + idc).value = "Decision Pending";
	 // Added for Business Entity Field Starts Here.  
			/*document.getElementById('business_entity_edit' + idc).style.display = 'none';
			document.getElementById('be').style.display = 'none';
			document.getElementById("business_entity_edit" + idc).removeAttribute('required');*/
	 // Added for Business Entity Field Ends Here.  
		}
// Ends Here.		
		if (valueb == "") {
			document.getElementById("submitbtn" + idc).disabled = true;	
		}
		else
		{
			document.getElementById("submitbtn" + idc).disabled = false;	
		}
		if((valueb == "No Bid") || (valueb == "Ineligible") || (valueb == "Cancelled")) {
			document.getElementById('is_archived' + idc).checked = true;
			document.getElementById("opp_status" + idc).value = "Archived";	
			document.getElementById("is_submitted" + idc).disabled = true;
	//		document.getElementById("reason" + idc).setAttribute('required', '');
	 // Added for Business Entity Field Starts Here.  		
			/*document.getElementById('business_entity_edit' + idc).style.display = 'none';
			document.getElementById('be').style.display = 'none';
			document.getElementById("business_entity_edit" + idc).removeAttribute('required');*/
	 // Added for Business Entity Field Ends Here.  
		}
		else{
			document.getElementById('reason' + idc).style.borderColor = 'black';
			document.getElementById('reasonError').innerHTML = '';
			document.getElementById('reasonError').style.display = 'none';
			document.getElementById('reason' + idc).style.borderWidth = 'thin';
//			document.getElementById("reason" + idc).removeAttribute('required');
			document.getElementById('is_archived' + idc).checked = false;
///			document.getElementById("is_submitted" + idc).disabled = false;
		}
	}
	else
	{
		document.getElementById("decision_edit" + idc).disabled = false;
	}
  if (namea=='manager') { 
  //alert("manager " + idc); 
	document.getElementById("managertitle" + idc).innerHTML=valueb;
  }
}
/* favourite code starts here */
function blurfavsubmitted(chkval,idc) {
 	if(chkval == true || chkval == 'true'){
		$('#div_fav_'+idc).html("<a class='od-icon-btn' role='button' onclick='blurfavsubmitted(false, "+idc+")'><img src='images/star-on.svg' alt='' title='Click to remove from Favourite' /></a>");
				$('#div_favcommnt_'+idc).show();
				$('#div_favreason_'+idc).show();

	}
	else if(chkval == false || chkval == 'false'){
	$.ajax({
		type: "get",
		url: "ajax_favbid_add.php?oppid=" + idc + "&unflag=1", 
		success: function(result){
			alert('Removed from Favorites.');
			$("span.favtext").text("Add to my favorites");
			document.getElementById("txtarea_fav_reason_" + idc).value = '';
			if(is_fav_page == 'yes')
			location.reload();
		}
	});	
		$('#div_fav_'+idc).html("<a class='od-icon-btn' role='button' onclick='blurfavsubmitted(true, "+idc+")'><img src='images/star-off.svg' alt='' title='Click to add to Favourite' /></a>");
				$('#div_favcommnt_'+idc).hide();
				$('#div_favreason_'+idc).hide();

	}
}

function favsubmitted(idc) {
	//var id = idc;
	var reason = document.getElementById("txtarea_fav_reason_" + idc).value;
	$.ajax({
		type: "get",
		url: "ajax_favbid_add.php?oppid=" + idc + "&reason=" + reason, 
		success: function(result){
		if(result == true || result == 'true'){
			$('#div_fav_'+idc).html("<a class='od-icon-btn' role='button' onclick='blurfavsubmitted(false, "+idc+")'><img src='images/star-on.svg' alt='' title='Click to remove from Favorites.' /></a>");
			alert('Added to the Favorites.');
			$("span.favtext").text("Remove from my favorites");
		}
		else if(result == false || result == 'false'){
			$('#div_fav_'+idc).html("<a class='od-icon-btn' role='button' onclick='blurfavsubmitted(true, "+idc+")'><img src='images/star-off.svg' alt='' title='Click to add to Favorites.' /></a>");
		}
  }});
}
/* favourite code ends here */
function blursubmitted(namea,valueb,idc) {
	var namea = namea;
	var valueb = valueb;
	var idc = idc;
	var whichphase = 0;
	var thisajaxurl = "ajax_status_update.php?oppid=";
	valuedecision = document.getElementById('decision_edit' + idc).value;
	valueopptype = document.getElementById('opptypeedit' + idc).value;
	if (namea=='is_submitted') { valuesubmitted = document.getElementById('is_submitted' + idc).checked; valueb=valuesubmitted; 
	//	Added for Business Entity Field Starts Here.  		
	//  alert(valueb);  
	/*	if(valueb == true){
			document.getElementById('business_entity_edit' + idc).style.display = 'block';
			document.getElementById('be').style.display = 'block';
			document.getElementById('business_entity_edit' + idc).setAttribute('required', '');
		}
		if(valueb == false){
			document.getElementById('business_entity_edit' + idc).style.display = 'none';
			document.getElementById('be').style.display = 'none';
			document.getElementById("business_entity_edit" + idc).removeAttribute('required');

		} */
    //  Added for Business Entity Field Ends Here.
	}
	if (namea=='is_archived') { valuearchived = document.getElementById('is_archived' + idc).checked; valueb=valuearchived; }
	if ((namea=='is_submitted') && (valuedecision=='Bid') && (valuesubmitted==true)) 
		{ //alert ("Type " + valueopptype + " valueb " + valueb + " namea " + namea);
			thisajaxurl = "ajax_phase_update.php?oppid=";
			if ((valueopptype=='RFI') || (valueopptype=='Draft RFP')) { whichphase=1; document.getElementById("opp_status" + idc).value = "RFP Tracking"; }
			if ((valueopptype=='RFP') || (valueopptype=='RFQ')) { whichphase=2; document.getElementById("opp_status" + idc).value = "Award Monitoring";}
			if (whichphase==1) { namea = "phase1";  } 
			if (whichphase==2) { namea = "phase2";  } 
		} 
}
//SELECT BLUR UPDATE STATUS
function blurfunctiondecision(namea,valueb,idc) {
	var namea = namea;
	var valueb = valueb;
	var idc = idc;
	$.ajax({
		type: "get",
		url: "ajax_decision_update.php?oppid=" + idc + "&oppfield=" + namea + "&oppvalue=" + valueb, 
		success: function(result){
		//$("#ajaxevent").html(result);
		//alert("Ready DECISION");
		//alert("ajax_events_update.php?eventid=" + idc + "&eventfield=" + namea + "&eventvalue=" + valueb);
		}
	});
}
</script>
<script>
var coll = document.getElementsByClassName("collapsible_bid");
var i;
for (i = 0; i < coll.length; i++) {
  coll[i].addEventListener("click", function() {
	  //alert("FIX");
    this.classList.toggle("active_bid");
    var content = this.nextElementSibling;
    if (content.style.display === "block") {
      content.style.display = "none";
    } else {
      content.style.display = "block";
    }
  });
}
</script>
<script>
/*function bidportalchange(){ 
  document.getElementById('bidportal').submit(); 
}*/ 
</script>
<script>
function select_all_boxes(){ 
//alert("All");
var ele=document.getElementsByName('vehicle[]');  
for(var i=0; i<ele.length; i++)
{  
   if(ele[i].type=='checkbox')
   {  
		ele[i].checked=true;  
   }
}  
} 
function select_no_boxes(){ 
//alert("None");
	var ele=document.getElementsByName('vehicle[]');  
	for(var i=0; i<ele.length; i++)
	{  
	   if(ele[i].type=='checkbox')
	   {  
			ele[i].checked=false;  
	   }
	}
}

function select_all_type_boxes(){ 
	var ele=document.getElementsByName('type[]');  
	for(var i=0; i<ele.length; i++)
	{  
	   if(ele[i].type=='checkbox')
	   {  
			ele[i].checked=true;  
	   }
	}  
} 
function select_no_type_boxes(){ 
	var ele=document.getElementsByName('type[]');  
	for(var i=0; i<ele.length; i++)
	{  
	   if(ele[i].type=='checkbox')
	   {  
			ele[i].checked=false;  
	   }
	}
}

function select_all_set_aside_boxes(){ 
	var ele=document.getElementsByName('set_aside[]');  
	for(var i=0; i<ele.length; i++)
	{  
	   if(ele[i].type=='checkbox')
	   {  
			ele[i].checked=true;  
	   }
	}  
} 
function select_no_set_aside_boxes(){ 
	var ele=document.getElementsByName('set_aside[]');  
	for(var i=0; i<ele.length; i++)
	{  
	   if(ele[i].type=='checkbox')
	   {  
			ele[i].checked=false;  
	   }
	}
}

function select_dec_all_boxes() { 
//alert("All");
	var ele=document.getElementsByName('decision[]');  
	for(var i=0; i<ele.length; i++)
	{  
	   if(ele[i].type=='checkbox')
	   {  
			ele[i].checked=true;  
	   }
	}  
} 
function select_dec_no_boxes(){ 
//alert("None");
	var ele=document.getElementsByName('decision[]');  
	for(var i=0; i<ele.length; i++)
	{  
	   if(ele[i].type=='checkbox')
	   {  
			ele[i].checked=false;  
	   }
	}
}
</script>
<script>
var coll = document.getElementsByClassName("collapsiblehistory");
var i;
for (i = 0; i < coll.length; i++) {
  coll[i].addEventListener("click", function() {
    this.classList.toggle("activehistory");
    var content = this.nextElementSibling;
    if (content.style.display === "block") {
      content.style.display = "none";
    } else {
      content.style.display = "block";
    }
  });
}
</script>
<script>
  function toggleHistory(element) {
    var content = element.querySelector('.collapsible-content-history');
    content.classList.toggle('active-history');
  }
</script>
<script>
  function toggleDocuments(element) {
    var content = element.querySelector('.collapsible-content-documents');
    content.classList.toggle('active-documents');
  }
</script>
<script>
var coll = document.getElementsByClassName("collapsible");
var i;
for (i = 0; i < coll.length; i++) {
  coll[i].addEventListener("click", function() {
    this.classList.toggle("active");
    var content = this.nextElementSibling;
    if (content.style.display === "block") {
      content.style.display = "none";
    } else {
      content.style.display = "block";
    }
  });
}

var expanded = false;
function showCheckboxes(opp_id) { 
  var checkboxes = document.getElementById("selectMultipleManagers" + opp_id);
  if (!expanded) {
    checkboxes.style.display = "block";
    expanded = true;
  } else {
    checkboxes.style.display = "none";
    expanded = false;
  }
}  
</script>
<script> 
	function clearFilterFields(){
	window.location.href = "<?php echo $baseurl; ?>/shared_opps.php";
	}
</script>

<script>
// Open / close a bid: the share details (already on the page) first, then the normal bid details.
function showajaxopp(x) {
	var box = document.getElementById(x);
	var bar = document.getElementById("opportunity_container" + x);
	bar.classList.toggle("active_bar");
	bar.querySelectorAll(".opp_container99").forEach(function (span) { span.classList.toggle("active_bar"); });

	if (box.style.display === "block") { box.style.display = "none"; return; }
	box.style.display = "block";

	var shares = document.getElementById("so_shares_" + x).innerHTML;
	box.innerHTML = shares + "<div class='so-loading'>Loading opportunity details...</div>";
	$.get("opportunity_details.php", { bp: x, search: document.getElementById("search").value })
		.done(function (html) {
			box.innerHTML = shares + html;
			$("#accordion").accordion();
		})
		.fail(function () { box.innerHTML = shares + "<div class='so-loading'>Could not load the opportunity details.</div>"; });

	var addendum = document.getElementById("addendum" + x);
	if (addendum) { addendum.style.fontWeight = "normal"; }
}

// Sort a section by clicking a column heading. Each .so-item holds the row and its details, so both move together.
document.querySelectorAll(".so-section .sortable").forEach(function (header) {
	header.addEventListener("click", function () {
		var section = header.closest(".so-section"), body = section.querySelector(".so-body"), col = header.dataset.col;
		var dir = header.classList.contains("asc") ? -1 : 1;
		section.querySelectorAll(".sortable").forEach(function (h) { h.classList.remove("asc", "desc"); });
		header.classList.add(dir === 1 ? "asc" : "desc");
		Array.from(body.querySelectorAll(":scope > .so-item"))
			.sort(function (a, b) {
				var x = a.getAttribute("data-" + col) || "", y = b.getAttribute("data-" + col) || "";
				if (x === "" || y === "") { return (x === "") - (y === ""); }   // empty values last
				return dir * x.localeCompare(y, undefined, { numeric: true });
			})
			.forEach(function (item) { body.appendChild(item); });
	});
});
</script>

<script>
window.name = "TAB_ONE";
function switchToTab2() {
    var tab2 = window.open("https://ardentinc.com/statebids-dev/agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review", "TAB_TWO");

    if (tab2 && !tab2.closed) {
        tab2.focus();
    }
}
</script>

</body>
</html>