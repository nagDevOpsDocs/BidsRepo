<?php
/*
 * Helpers for the shared_opportunities table (opportunities forwarded to partners).
 * Used by ajax_vehicle_partners.php (Select Partners screen), forward_managers.php (one email per partner + record)
 * and the Shared Opps page.
 *
 * Posted partner value format: "partner_id|vehicle_id|domain_id" (domain_id 0 = no domain).
 * Partners no longer answer from the email: the status, responded_on, response_note and response_token columns
 * (and table shared_opportunity_responses) are left from the earlier Accept / Reject version and are not used.
 */

/**
 * Partners this opportunity has already been shared with.
 * Returns array(partner_id => array('shared_on' => 'Y-m-d H:i:s', 'shared_by' => 'First Last')).
 */
function so_shared_partners($link, $opp_id)
{
	$shared = array();
	$stmt = $link->prepare(
		"SELECT so.partner_id, so.shared_on,
		        TRIM(CONCAT(IFNULL(u.firstname,''), ' ', IFNULL(u.lastname,''))) AS shared_by
		 FROM shared_opportunities so
		 LEFT JOIN users u ON u.user_id = so.shared_user_id
		 WHERE so.opp_id = ?
		 ORDER BY so.shared_on, so.tab_id");
	$stmt->bind_param('i', $opp_id);
	$stmt->execute();
	$res = $stmt->get_result();
	while ($row = $res->fetch_assoc()) {
		$partner_id = (int) $row['partner_id'];
		if (!isset($shared[$partner_id])) {   // keep the first share
			$shared[$partner_id] = array(
				'shared_on' => $row['shared_on'],
				'shared_by' => $row['shared_by'],
			);
		}
	}
	$stmt->close();
	return $shared;
}

/** Name shown for a partner: the company, or the contact person (then the email) when no company was entered. */
function so_partner_name($company, $contact, $email)
{
	foreach (array($company, $contact) as $name) {
		if (trim((string) $name) !== '') { return trim((string) $name); }
	}
	return trim((string) $email);
}

/**
 * Turns the posted checkbox values into one selection per partner (first occurrence wins).
 * Returns array(partner_id => array('vehicle_id' => int, 'domain_id' => int|null)).
 */
function so_parse_selection($posted)
{
	$selection = array();
	foreach ((array) $posted as $value) {
		$parts = explode('|', (string) $value);
		$partner_id = isset($parts[0]) ? (int) $parts[0] : 0;
		$vehicle_id = isset($parts[1]) ? (int) $parts[1] : 0;
		$domain_id  = isset($parts[2]) ? (int) $parts[2] : 0;
		if ($partner_id <= 0 || $vehicle_id <= 0 || isset($selection[$partner_id])) {
			continue;
		}
		$selection[$partner_id] = array('vehicle_id' => $vehicle_id, 'domain_id' => ($domain_id > 0 ? $domain_id : null));
	}
	return $selection;
}

/**
 * Contact details of the given partners: array(partner_id => array('email', 'company_name', 'contact_person')).
 * Partners without an email are left out.
 */
function so_partner_contacts($link, $partner_ids)
{
	$contacts = array();
	$partner_ids = array_values(array_unique(array_map('intval', $partner_ids)));
	if (!$partner_ids) {
		return $contacts;
	}
	$res = mysqli_query($link, "SELECT partner_id, company_name, contact_person, contact_person_email FROM partners_list WHERE partner_id IN (" . implode(',', $partner_ids) . ")");
	while ($row = mysqli_fetch_assoc($res)) {
		$email = trim((string) $row['contact_person_email']);
		if ($email !== '') {
			$contacts[(int) $row['partner_id']] = array(
				'email'          => $email,
				'company_name'   => trim((string) $row['company_name']),
				'contact_person' => trim((string) $row['contact_person']),
			);
		}
	}
	return $contacts;
}

/**
 * Saves one share row. response_token is a required unique column, so each row still gets a random one.
 * Returns array('tab_id' => int, 'token' => string), or null if the insert failed.
 */
function so_create_share($link, $opp_id, $user_id, $partner_id, $vehicle_id, $domain_id, $email)
{
	$token = bin2hex(random_bytes(32));
	$stmt = $link->prepare(
		"INSERT INTO shared_opportunities (opp_id, vehicle_id, domain_id, partner_id, partner_email, shared_user_id, response_token)
		 VALUES (?, ?, ?, ?, ?, ?, ?)");
	$stmt->bind_param('iiiisis', $opp_id, $vehicle_id, $domain_id, $partner_id, $email, $user_id, $token);
	$ok = $stmt->execute();
	$tab_id = (int) $stmt->insert_id;
	$stmt->close();
	return $ok ? array('tab_id' => $tab_id, 'token' => $token) : null;
}

/** Removes a share row again (used when its email could not be sent). */
function so_delete_share($link, $tab_id)
{
	$stmt = $link->prepare("DELETE FROM shared_opportunities WHERE tab_id = ?");
	$stmt->bind_param('i', $tab_id);
	$stmt->execute();
	$stmt->close();
}

/* ---- Email attachments (Select Partners screen -> forward_managers.php) ----
 * .pdf / .docx only; 10 MB per file, 15 MB in total, at most 10 files (the email must stay under the mail server's size
 * limit), lowered to this server's PHP upload limits when those are smaller. The screen shows and checks the same values. */
function so_ini_bytes($v)
{
	$v = trim((string) $v);
	$n = (float) $v;
	switch (strtolower(substr($v, -1))) { case 'g': $n *= 1024; case 'm': $n *= 1024; case 'k': $n *= 1024; }
	return $n > 0 ? (int) $n : PHP_INT_MAX;
}
function so_mb($bytes) { return rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.') . ' MB'; }
define('SO_ATTACH_FILE_MAX', min(10 * 1048576, so_ini_bytes(ini_get('upload_max_filesize'))));
define('SO_ATTACH_TOTAL_MAX', min(15 * 1048576, so_ini_bytes(ini_get('post_max_size')) - 1048576));   // 1 MB left for the email content
define('SO_ATTACH_COUNT_MAX', min(10, ((int) ini_get('max_file_uploads')) ?: 10));

/**
 * Checks the uploaded attachments ($_FILES['attachments']).
 * Returns array('files' => array(array('path', 'name')), 'error' => '' or a message for the user).
 */
function so_uploaded_attachments($upload)
{
	$types = array(
		'pdf'  => array('application/pdf'),
		'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'),
	);
	$files = array();
	$total = 0;
	if (empty($upload) || !isset($upload['name']) || !is_array($upload['name'])) {
		return array('files' => $files, 'error' => '');
	}
	$finfo = class_exists('finfo') ? new finfo(FILEINFO_MIME_TYPE) : null;
	foreach ($upload['name'] as $i => $name) {
		$error = (int) $upload['error'][$i];
		if ($error === UPLOAD_ERR_NO_FILE) { continue; }
		$label = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
		if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
			return array('files' => array(), 'error' => "$label is larger than " . so_mb(SO_ATTACH_FILE_MAX) . '.');
		}
		if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'][$i])) {
			return array('files' => array(), 'error' => "$label could not be uploaded. Please try again.");
		}
		$ext  = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
		$size = (int) $upload['size'][$i];
		$mime = $finfo ? $finfo->file($upload['tmp_name'][$i]) : '';
		if (!isset($types[$ext]) || ($finfo && !in_array($mime, $types[$ext], true))) {
			return array('files' => array(), 'error' => "$label is not a PDF or Word (.docx) file.");
		}
		if ($size > SO_ATTACH_FILE_MAX) {
			return array('files' => array(), 'error' => "$label is larger than " . so_mb(SO_ATTACH_FILE_MAX) . '.');
		}
		$total += $size;
		// File name shown to the partner: letters, digits, spaces and . _ - ( ) only.
		$clean = trim(preg_replace('/[^\w .()-]+/u', '_', pathinfo((string) $name, PATHINFO_FILENAME)), ' ._');
		$files[] = array('path' => $upload['tmp_name'][$i], 'name' => ($clean !== '' ? mb_substr($clean, 0, 100, 'UTF-8') : 'attachment') . '.' . $ext);
	}
	if (count($files) > SO_ATTACH_COUNT_MAX) {
		return array('files' => array(), 'error' => 'Please attach at most ' . SO_ATTACH_COUNT_MAX . ' files.');
	}
	if ($total > SO_ATTACH_TOTAL_MAX) {
		return array('files' => array(), 'error' => 'The attachments together are larger than ' . so_mb(SO_ATTACH_TOTAL_MAX) . '.');
	}
	return array('files' => $files, 'error' => '');
}

/** PHPMailer set up for the Office 365 notification account. */
function so_mailer()
{
	include_once(__DIR__ . "/../../PHPMailer/src/Exception.php");
	include_once(__DIR__ . "/../../PHPMailer/src/PHPMailer.php");
	include_once(__DIR__ . "/../../PHPMailer/src/SMTP.php");

	$mail = new \PHPMailer\PHPMailer\PHPMailer;
	$mail->isSMTP();
	//$mail->SMTPDebug = 3;
	$mail->Host = 'smtp.office365.com';
	$mail->SMTPAuth = true;
	$mail->Username = 'notification@ardentinc.com';
	$mail->Password = 'L#548567628487uy';
	$mail->SMTPSecure = 'tls';
	$mail->Port = 587;
	$mail->CharSet = 'UTF-8';
	$mail->setFrom('notification@ardentinc.com', 'Bid Notification');
	$mail->isHTML(true);
	return $mail;
}
