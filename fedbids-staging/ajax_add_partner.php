<?php
/*
 * Saves a new partner contact from the Add Contact window of the Select Partners screen (includes/share_screen.php).
 * POST: company_name (optional), first_name, last_name, email, vehicles[] (vehicle_id), domains[] ("vehicle_id|domain_id"),
 * copy_from (optional partner_id: the contact whose pencil was clicked; without vehicles posted, their vehicles and domains are copied).
 * The screen no longer posts vehicles / domains, so a contact without copy_from goes under "Other".
 *
 * One partners_list row per partner, and one vehicle_partners row per vehicle and domain:
 *   vehicle with domains selected        one row for each domain
 *   vehicle without a domain             one row with domain_id 0
 *   nothing selected                     one row for the existing "Other" vehicle
 *
 * Answers JSON. Saved: {partner: {id, name, contact, email}, links: [[vehicle_id, domain_id, partner_id]]}, same shapes as ajax_vehicle_partners.php.
 * Not saved: {errors: {field: text}} with field = company_name, first_name, last_name, email, mapping or general.
 */
ini_set('display_errors', '0');   // a notice would break the JSON
session_start();
include("./includes/connect_portal123.php");
include_once("./includes/shared_opportunities.php");

function ap_answer($code, $data)
{
	http_response_code($code);
	header('Content-Type: application/json; charset=UTF-8');
	header('Cache-Control: no-store');
	exit(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE));
}

/** Posted text without control characters and repeated spaces. */
function ap_text($key)
{
	$value = isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
	return trim((string) preg_replace('/[\s\p{C}]+/u', ' ', $value));
}

function ap_list($key)
{
	return isset($_POST[$key]) && is_array($_POST[$key]) ? array_filter($_POST[$key], 'is_string') : array();
}

if (empty($_SESSION['loggedIn'])) {
	ap_answer(403, array('errors' => array('general' => 'Your session has expired. Please log in again.')));
}
// The header is set by the screen's own request; a form on another website cannot send it.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
	ap_answer(405, array('errors' => array('general' => 'Invalid request.')));
}

/* ---- Partner details (lengths follow the partners_list columns) ---- */
$company = ap_text('company_name');
$first   = ap_text('first_name');
$last    = ap_text('last_name');
$email   = ap_text('email');
$errors  = array();
if (mb_strlen($company, 'UTF-8') > 128) { $errors['company_name'] = 'Company Name can have up to 128 characters.'; }
if ($first === '') { $errors['first_name'] = 'Please enter the First Name.'; }
elseif (mb_strlen($first, 'UTF-8') > 60) { $errors['first_name'] = 'First Name can have up to 60 characters.'; }
if ($last === '') { $errors['last_name'] = 'Please enter the Last Name.'; }
elseif (mb_strlen($last, 'UTF-8') > 60) { $errors['last_name'] = 'Last Name can have up to 60 characters.'; }
if ($email === '') { $errors['email'] = 'Please enter the Email ID.'; }
elseif (strlen($email) > 64) { $errors['email'] = 'Email ID can have up to 64 characters.'; }
elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Please enter a valid Email ID, for example name@company.com.'; }

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
	/* ---- Vehicles and domains: only what the screen offers ---- */
	$visible = array();   // vehicle_id => true
	$other   = 0;
	$res = $mysqli_link->query("SELECT vehicle_id, vehicle_name FROM contract_vehicles WHERE vehicle_show = 1 ORDER BY vehicle_name, vehicle_id");
	while ($row = $res->fetch_assoc()) {
		$visible[(int) $row['vehicle_id']] = true;
		if (!$other && strcasecmp(trim($row['vehicle_name']), 'Other') === 0) { $other = (int) $row['vehicle_id']; }
	}
	$offered = array();   // "vehicle_id|domain_id" => true
	$res = $mysqli_link->query("SELECT DISTINCT vehicle_id, domain_id FROM vehicle_partners WHERE status = '1' AND domain_id > 0");
	while ($row = $res->fetch_assoc()) { $offered[$row['vehicle_id'] . '|' . $row['domain_id']] = true; }

	$picked = array();    // vehicle_id => array(domain_id => domain_id)
	$valid  = true;
	foreach (ap_list('vehicles') as $value) {
		if (isset($visible[(int) $value])) { $picked[(int) $value] = array(); } else { $valid = false; }
	}
	foreach (ap_list('domains') as $value) {
		$pair = array_map('intval', explode('|', $value));
		if (count($pair) === 2 && isset($picked[$pair[0]], $offered[$pair[0] . '|' . $pair[1]])) { $picked[$pair[0]][$pair[1]] = $pair[1]; } else { $valid = false; }
	}
	// New contact for an existing company (pencil in the Partners list): same vehicles and domains as that contact.
	$copy_from = isset($_POST['copy_from']) ? (int) $_POST['copy_from'] : 0;
	if ($valid && !$picked && $copy_from > 0) {
		$stmt = $mysqli_link->prepare("SELECT DISTINCT vehicle_id, domain_id FROM vehicle_partners WHERE partner_id = ? AND status = '1'");
		$stmt->bind_param('i', $copy_from);
		$stmt->execute();
		$res = $stmt->get_result();
		while ($row = $res->fetch_assoc()) {
			$v = (int) $row['vehicle_id'];
			$d = max(0, (int) $row['domain_id']);
			if (!isset($visible[$v])) { continue; }
			if (!isset($picked[$v])) { $picked[$v] = array(); }
			if ($d > 0) { $picked[$v][$d] = $d; }
		}
		$stmt->close();
	}
	if (!$valid) {
		$errors['mapping'] = 'A selected vehicle or domain is no longer available. Please reload the page and try again.';
	} elseif (!$picked) {
		if ($other) { $picked[$other] = array(); } else { $errors['mapping'] = 'The "Other" contract vehicle was not found, so the contact could not be saved. Please ask an administrator to add it.'; }
	}
	if ($errors) { ap_answer(422, array('errors' => $errors)); }

	/* ---- Save. The lock stops two users from adding the same email at the same moment. ---- */
	$locked = $mysqli_link->query("SELECT GET_LOCK('ardent_add_partner', 10)")->fetch_row();
	if ((int) $locked[0] !== 1) { throw new RuntimeException('add partner: lock not available'); }

	$stmt = $mysqli_link->prepare("SELECT company_name, contact_person, contact_person_email FROM partners_list WHERE TRIM(contact_person_email) = ? LIMIT 1");
	$stmt->bind_param('s', $email);
	$stmt->execute();
	$found = $stmt->get_result()->fetch_assoc();
	$stmt->close();
	if ($found) {
		ap_answer(422, array('errors' => array('email' => 'A contact with this Email ID already exists: ' . so_partner_name($found['company_name'], $found['contact_person'], $found['contact_person_email']) . '.')));
	}

	$contact = $first . ' ' . $last;
	$company_value = $company !== '' ? $company : null;
	$links = array();
	$mysqli_link->begin_transaction();
	$stmt = $mysqli_link->prepare("INSERT INTO partners_list (company_name, contact_person, contact_person_email) VALUES (?, ?, ?)");
	$stmt->bind_param('sss', $company_value, $contact, $email);
	$stmt->execute();
	$partner_id = (int) $stmt->insert_id;
	$stmt->close();
	$stmt = $mysqli_link->prepare("INSERT INTO vehicle_partners (vehicle_id, domain_id, partner_id, status) VALUES (?, ?, ?, '1')");
	$stmt->bind_param('iii', $vehicle_id, $domain_id, $partner_id);
	foreach (array_keys($visible) as $vehicle_id) {   // vehicle name order, as in ajax_vehicle_partners.php
		if (!isset($picked[$vehicle_id])) { continue; }
		foreach ($picked[$vehicle_id] ? $picked[$vehicle_id] : array(0) as $domain_id) {
			$stmt->execute();
			$links[] = array($vehicle_id, $domain_id, $partner_id);
		}
	}
	$stmt->close();
	$mysqli_link->commit();
} catch (Throwable $e) {
	// Nothing is kept: an uncommitted transaction is undone when the connection closes.
	error_log('ajax_add_partner.php: ' . $e->getMessage());
	ap_answer(500, array('errors' => array('general' => 'The contact could not be saved. Please try again.')));
}

ap_answer(200, array(
	'partner' => array('id' => $partner_id, 'name' => so_partner_name($company, $contact, $email), 'contact' => $company !== '' ? $contact : '', 'email' => $email),
	'links'   => $links,
));
