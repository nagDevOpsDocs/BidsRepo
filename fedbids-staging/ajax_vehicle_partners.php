<?php
/*
 * Data for the Select Partners screen (includes/share_screen.php), as JSON:
 *   title, subject   bid title and email subject (plain text)
 *   content          email part from Overview to Submission Requirements (HTML) for the editor
 *   vehicles         [{id, name}]  every visible vehicle (contract_vehicles.vehicle_show = 1)
 *   domains          {domain_id: name}
 *   partners         {partner_id: {name, contact, email, shared, company}}  every partner with an email or a link, for the search box too;
 *                    shared = text when this bid was already shared with them, else ''
 *   links            [[vehicle_id, domain_id, partner_id]]  active vehicle_partners rows; domain_id 0 = linked directly to the vehicle
 *   bid              {vehicles: [vehicle_id], domains: [domain_id]}  the bid's own vehicles and domains
 * The screen lists every partner with an email and saves each share with the partner's link that best matches "bid"
 * (vehicles, domains and links are also used by the Add Partner window).
 */
ini_set('display_errors', '0');   // a notice would break the JSON
session_start();
include("./includes/connect_portal123.php");
include_once("./includes/shared_opportunities.php");
include_once("./includes/opportunity_email.php");

/** Ids of the given names ($options = id => name); upper / lower case does not matter. */
function vp_ids($names, $options)
{
	$key  = function ($name) { return mb_strtolower(trim((string) $name), 'UTF-8'); };
	$want = array_filter(array_map($key, $names), 'strlen');
	return array_keys(array_filter($options, function ($name) use ($key, $want) { return in_array($key($name), $want, true); }));
}

function vp_error($code, $message)
{
	http_response_code($code);
	header('Content-Type: text/plain; charset=UTF-8');
	exit($message);
}

if (empty($_SESSION['loggedIn'])) {
	vp_error(403, 'Your session has expired. Please log in again.');
}
$opp_id = isset($_GET['opp_id']) ? (int) $_GET['opp_id'] : 0;
$email  = $opp_id > 0 ? opportunity_email_data($mysqli_link, $opp_id) : null;
if (!$email) {
	vp_error(404, 'This opportunity could not be found.');
}
$shared = so_shared_partners($mysqli_link, $opp_id);

// Same order as the Contract Vehicle filter.
$vehicles = array();
$res = mysqli_query($mysqli_link, "SELECT vehicle_id, vehicle_name FROM contract_vehicles WHERE vehicle_show = 1 ORDER BY vehicle_name");
while ($row = mysqli_fetch_assoc($res)) {
	$vehicles[] = array('id' => (int) $row['vehicle_id'], 'name' => $row['vehicle_name']);
}

$domains    = array();
$partners   = array();
$links      = array();
$linked     = array();   // partner_id => true
$res = mysqli_query($mysqli_link,
	"SELECT DISTINCT vp.vehicle_id, vp.domain_id, d.domain_name, pl.partner_id, pl.company_name, cv.vehicle_name
	 FROM vehicle_partners vp
	 JOIN contract_vehicles cv ON cv.vehicle_id = vp.vehicle_id AND cv.vehicle_show = 1
	 JOIN partners_list pl ON pl.partner_id = vp.partner_id
	 LEFT JOIN domains d ON d.domain_id = vp.domain_id
	 WHERE vp.status = '1'
	 ORDER BY cv.vehicle_name, d.domain_name, pl.company_name");
while ($row = mysqli_fetch_assoc($res)) {
	$domain_id  = max(0, (int) $row['domain_id']);
	$partner_id = (int) $row['partner_id'];
	if ($domain_id > 0) {
		$name = trim((string) $row['domain_name']);
		$domains[$domain_id] = $name !== '' ? $name : "Domain #$domain_id";
	}
	$linked[$partner_id] = true;
	$links[] = array((int) $row['vehicle_id'], $domain_id, $partner_id);
}

$res = mysqli_query($mysqli_link, "SELECT partner_id, company_name, contact_person, contact_person_email FROM partners_list");
while ($row = mysqli_fetch_assoc($res)) {
	$partner_id = (int) $row['partner_id'];
	$address    = trim((string) $row['contact_person_email']);
	if ($address === '' && !isset($linked[$partner_id])) { continue; }
	$note = '';
	if (isset($shared[$partner_id])) {
		$s = $shared[$partner_id];
		$note = 'Shared on ' . date('m/d/Y h:i A', strtotime($s['shared_on'])) . ($s['shared_by'] !== '' ? ' by ' . $s['shared_by'] : '');
	}
	$contact = trim((string) $row['contact_person']);
	$name    = so_partner_name($row['company_name'], $contact, 'Partner #' . $partner_id);
	$partners[$partner_id] = array('name' => $name, 'contact' => $name !== $contact ? $contact : '', 'email' => $address, 'shared' => $note,
		'company' => trim((string) $row['company_name']));   // pre-filled in Add Contact (pencil)
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
echo json_encode(array(
	'title'      => opportunity_plain_text($email['title']),
	'subject'    => opportunity_email_subject($email['title']),
	'content'    => opportunity_email_sections($email),
	'vehicles'   => $vehicles,
	'domains'    => (object) $domains,
	'partners'   => (object) $partners,
	'links'      => $links,
	'bid'        => array('vehicles' => vp_ids($email['vehicle_names'], array_column($vehicles, 'name', 'id')), 'domains' => vp_ids($email['domain_names'], $domains)),
), JSON_INVALID_UTF8_SUBSTITUTE);
