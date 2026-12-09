<?php
	// Background send from the Select Partners screen: keep warnings and stray output out of the JSON answer.
	// ajax=1 is also in the URL: when the upload is larger than post_max_size, PHP drops all posted fields.
	if (!empty($_POST['ajax']) || !empty($_GET['ajax'])) { ini_set('display_errors', '0'); ob_start(); }
	session_start();
	include("./includes/connect_portal123.php");
	//ini_set('display_errors', '1'); error_reporting(E_ALL);
	$referer = $_SERVER['HTTP_REFERER'];
	$this_page_name="AJAX OPPORTUNITY UPDATE";
	$secure_webpage=0;

	include_once("../PHPMailer/src/Exception.php");
	include_once("../PHPMailer/src/PHPMailer.php");
	include_once("../PHPMailer/src/SMTP.php");
	include_once("../PHPMailer/PHPMailerAutoload.php");

	 use PHPMailer\PHPMailer\PHPMailer;
	 use PHPMailer\PHPMailer\SMTP;
	 use PHPMailer\PHPMailer\Exception;
 
	include_once("./includes/shared_opportunities.php");
	include_once("./includes/opportunity_email.php");

	// The Select Partners screen posts ajax=1 and shows the result under its Send button: answer with JSON
	// {type: ok|warn|error, heading, lines: [HTML], sent: [partner_id]} instead of the result page.
	$fm_ajax = !empty($_POST['ajax']) || !empty($_GET['ajax']);

	// Result screen after forwarding: heading, message lines and a Back to Home button.
	function fm_result_page($heading, $lines, $type, $home_url, $sent_ids = array())
	{
		if ($GLOBALS['fm_ajax']) {
			while (ob_get_level()) { ob_end_clean(); }
			header('Content-Type: application/json; charset=UTF-8');
			header('Cache-Control: no-store');
			echo json_encode(array('type' => $type, 'heading' => $heading, 'lines' => array_values($lines), 'sent' => array_values($sent_ids)), JSON_INVALID_UTF8_SUBSTITUTE);
			exit;
		}
		$colors = array('ok' => array('#1e7b3c', '#e3f4e8'), 'warn' => array('#9a6700', '#fff8e6'), 'error' => array('#b03a2e', '#fdecea'));
		list($fg, $bg) = $colors[$type];
		$icon = array('ok' => '&#10004;', 'warn' => '!', 'error' => '&#10006;')[$type];
		$items = '';
		foreach ($lines as $line) { $items .= "<p>$line</p>"; }
		echo "<!DOCTYPE html>
<html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1'>
<title>Forward Opportunity - Ardent</title>
<style>
	body { margin: 0; background: #f2f4f8; font-family: Arial, sans-serif; color: #333; }
	.box { max-width: 560px; margin: 60px auto; background: #fff; border: 1px solid #dde1ea; border-radius: 6px; box-shadow: 0 4px 15px rgba(0,0,0,.08); text-align: center; padding: 32px 28px 28px; }
	.icon { width: 56px; height: 56px; line-height: 56px; margin: 0 auto 14px; border-radius: 50%; background: $bg; color: $fg; font-size: 26px; font-weight: bold; }
	h3 { margin: 0 0 14px; font-size: 22px; color: $fg; }
	.msg p { margin: 0 0 10px; line-height: 1.5; font-size: 15px; }
	.msg .err { color: #b03a2e; font-size: 14px; }
	.btn { display: inline-block; margin-top: 16px; background: #354b9b; color: #fff; padding: 11px 28px; border-radius: 4px; text-decoration: none; font-weight: bold; }
	.btn:hover { background: #2a3c7c; }
	@media (max-width: 600px) { .box { margin: 16px; } }
</style></head>
<body><div class='box'>
	<div class='icon'>$icon</div>
	<h3>$heading</h3>
	<div class='msg'>$items</div>
	<a class='btn' href='" . htmlspecialchars($home_url, ENT_QUOTES) . "'>Back to Home</a>
</div></body></html>";
		exit;
	}
	$home_url = $baseurl . '/agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review';

	if (empty($_SESSION['loggedIn']) || empty($_SESSION['user_id'])) {
		if ($fm_ajax) { fm_result_page('Email Not Sent', array('Your session has expired. Please log in again.'), 'error', $home_url); }
		header("Location: $login"); exit;
	}

	if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {   // larger than post_max_size: nothing arrived
		fm_result_page('Email Not Sent', array('The attachments are too large. Please attach files of at most ' . so_mb(SO_ATTACH_TOTAL_MAX) . ' in total.'), 'error', $home_url);
	}

	$opp_id = isset($_POST['opportunityId']) ? (int) $_POST['opportunityId'] : 0;

	// The Select Partners screen (includes/share_screen.php) posts "partner_id|vehicle_id|domain_id": one entry per partner; take the
	// email addresses from partners_list. A partner the bid was already shared with can be sent it again (a new share row is saved).
	$share_selection = so_parse_selection(isset($_POST['managers']) ? $_POST['managers'] : array());
	$share_contacts  = so_partner_contacts($mysqli_link, array_keys($share_selection));
	$share_selection = array_intersect_key($share_selection, $share_contacts);   // partners with an email

	if ($opp_id <= 0 || count($share_selection) == 0) {
		fm_result_page('No Partners to Send To', array('Please select at least one partner with an email address.'), 'warn', $home_url);
	}
	
	// Attachments chosen on the Select Partners screen (.pdf / .docx), checked before anything is sent or saved.
	$attachments = so_uploaded_attachments(isset($_FILES['attachments']) ? $_FILES['attachments'] : null);
	if ($attachments['error'] !== '') {
		fm_result_page('Email Not Sent', array($attachments['error']), 'error', $home_url);
	}

	// Opportunity data for the email (includes/opportunity_email.php).
	$email_data = opportunity_email_data($mysqli_link, $opp_id);
	if (!$email_data) {
		fm_result_page('Email Not Sent', array('This opportunity could not be found.'), 'error', $home_url);
	}
	$title = $email_data['title'];

	// Overview ... Submission Requirements as reviewed / edited on the Select Partners screen.
	$edited = opportunity_clean_html(isset($_POST['email_content']) ? $_POST['email_content'] : '');
	if (opportunity_plain_text($edited) !== '') {
		$email_data['sections'] = $edited;
	}

	// Sender (logged-in user) for the sign-off and footer.
	$sender_stmt = $mysqli_link->prepare("SELECT TRIM(CONCAT(IFNULL(firstname,''), ' ', IFNULL(lastname,''))), user_email FROM users WHERE user_id = ?");
	$sender_uid  = (int) $_SESSION['user_id'];
	$sender_stmt->bind_param('i', $sender_uid);
	$sender_stmt->execute();
	$sender_stmt->bind_result($sender_name, $sender_mail);
	$sender_stmt->fetch();
	$sender_stmt->close();

	// Partner details and links are added per partner below.
	$email_data['sender_name']  = (string) $sender_name;
	$email_data['sender_email'] = (string) ($sender_mail ? $sender_mail : $_SESSION['user_email']);

		// Send one email per partner. The share row is saved first and removed again if that partner's email fails.
		$mail = so_mailer();
		$mail->SMTPKeepAlive = true;   // one SMTP connection for all partners
		// Subject as edited on the Select Partners screen (one line, max 250 characters); the standard subject if left empty.
		$subject = isset($_POST['email_subject']) ? trim(preg_replace('/[\r\n\t]+/', ' ', (string) $_POST['email_subject'])) : '';
		$mail->Subject = $subject !== '' ? mb_substr($subject, 0, 250, 'UTF-8') : opportunity_email_subject($title);
		// Replies from partners go to the user who shared the bid, not to the notification account it is sent from.
		if (filter_var($email_data['sender_email'], FILTER_VALIDATE_EMAIL)) {
			$mail->addReplyTo($email_data['sender_email'], $email_data['sender_name']);
		}
		$mail->addEmbeddedImage(OPP_EMAIL_LOGO_FILE, OPP_EMAIL_LOGO_CID, 'ardent-logo.png');   // logo inside the email
		foreach ($attachments['files'] as $file) {   // same attachments for every partner (kept when the address changes)
			$mail->addAttachment($file['path'], $file['name']);
		}
		$sent   = array();   // company names
		$sent_ids = array(); // partner ids
		$failed = array();   // "company: error"
		foreach ($share_selection as $partner_id => $sel) {
			$contact = $share_contacts[$partner_id];
			$company = so_partner_name($contact['company_name'], $contact['contact_person'], $contact['email']);
			$share   = so_create_share($mysqli_link, $opp_id, (int) $_SESSION['user_id'], $partner_id, $sel['vehicle_id'], $sel['domain_id'], $contact['email']);
			if (!$share) {
				$failed[] = htmlspecialchars($company) . ': could not save the share.';
				continue;
			}
			$mail->clearAddresses();
			$mail->addAddress($contact['email'], $contact['contact_person']);
			$partner_data = $email_data + array(
				'contact_person' => $contact['contact_person'],
				'company_name'   => $contact['company_name'],
				// "Include a link to the bid details page": this partner's own secret link (bid_view.php), made from the share's token.
				'details_url'    => !empty($_POST['include_link']) ? $baseurl . '/bid_view.php?t=' . $share['token'] : '',
			);
			$mail->Body    = opportunity_email_html($partner_data);
			$mail->AltBody = opportunity_email_text($partner_data);
			if ($mail->send()) {
				$sent[] = htmlspecialchars($company);
				$sent_ids[] = (int) $partner_id;
			} else {
				so_delete_share($mysqli_link, $share['tab_id']);
				$failed[] = htmlspecialchars($company) . ': ' . htmlspecialchars($mail->ErrorInfo);
				if ($mail->getSMTPInstance()) { $mail->getSMTPInstance()->reset(); }   // clear the failed transaction before the next partner
			}
		}
		$mail->smtpClose();

		$lines = array();
		if ($sent) {
			$lines[] = "The opportunity details" . ($attachments['files'] ? " and " . count($attachments['files']) . " attachment(s)" : "") . " have been sent to " . count($sent) . " partner(s): <b>" . implode(', ', $sent) . "</b>.";
		}
		if ($failed) {
			$lines[] = "<span class='err'>Could not send to " . count($failed) . " partner(s):<br/>" . implode('<br/>', $failed) . "</span>";
		}
		if ($sent && !$failed) {
			fm_result_page('Success, Mail Sent!', $lines, 'ok', $home_url, $sent_ids);
		} elseif ($sent) {
			fm_result_page('Email Sent to Some Partners', $lines, 'warn', $home_url, $sent_ids);
		} else {
			fm_result_page('Email Not Sent', $lines, 'error', $home_url);
		}
?>

