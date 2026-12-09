<?php
/*
 * Opportunity email sent to each partner by forward_managers.php. Letter-style layout:
 * logo, greeting, title + key dates, each section as a subheading with its content,
 * sign-off with the sender's name. Inline styles and a 640px centred table for email clients (Outlook, Gmail).
 *
 * The logo is embedded in the email (not linked): the caller adds it with
 *   $mail->addEmbeddedImage(OPP_EMAIL_LOGO_FILE, OPP_EMAIL_LOGO_CID, 'ardent-logo.png');
 *
 * $d keys: contact_person, company_name, title, opportunity_type, department, vehicles (HTML), naics_code,
 * proposal_due, qa_due, location, contract_period, pricing (HTML), evaluation, recruiting (HTML),
 * description (HTML), sub_requirements (HTML), sender_name, sender_email
 * and optionally sections (HTML): the Overview ... Submission Requirements part as edited on the Select Partners
 * screen. Without it the part is built from the fields above.
 * Optional details_url: link to the public bid details page (bid_view.php?t=...), shown as a "View Bid Details" button.
 */
define('OPP_EMAIL_LOGO_FILE', __DIR__ . '/../images/ardent-email-logo.png');
define('OPP_EMAIL_LOGO_CID', 'ardent_logo');

/** Plain text from a stored HTML field (titles are saved with <BR> tags and entities such as &#39;). */
function opportunity_plain_text($html)
{
	$text = preg_replace('/<br\s*\/?>/i', ' ', (string) $html);
	$text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	return trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $text)));
}

function opportunity_email_subject($title)
{
	return 'Partnership Opportunity: ' . opportunity_plain_text($title);
}

/** Opportunity fields for the email ($d keys above, without the partner and sender). Null if the bid does not exist. */
function opportunity_email_data($link, $opp_id)
{
	$res = mysqli_query($link, "SELECT title, response, agency, contractveh_table, naics_code, proposal_due, qa_due, facility, contract_period,
		pricing, pricing_eval, recruiting, synopsis, proposal, contract_vehicle, contract_vehicle_two, domains FROM excel_test WHERE opportunity_id = " . (int) $opp_id);
	$bid = $res ? mysqli_fetch_assoc($res) : null;
	if (!$bid) { return null; }

	// Contract vehicles: "vehicle|||opp no+set-aside|||vehicle|||..."
	$vehicles = '';
	$vehicle_names = array();
	if (strpos((string) $bid['contractveh_table'], '|||') !== false) {
		foreach (array_chunk(explode('|||', $bid['contractveh_table']), 2) as $pair) {
			list($name, $rest) = array_pad($pair, 2, '');
			if (!$name && !$rest) { continue; }
			$vehicle_names[] = $name;
			$parts = explode('+', $rest);
			$vehicles .= $name . '&nbsp;-&nbsp;' . $parts[0] . (!empty($parts[1]) ? '&nbsp;-&nbsp;' . $parts[1] : '') . '<br/>';
		}
	}

	// Older bids have their vehicles only in these two columns.
	if (!array_filter(array_map('trim', $vehicle_names))) { $vehicle_names = array($bid['contract_vehicle'], $bid['contract_vehicle_two']); }
	$domain_names = json_decode((string) $bid['domains'], true);

	// Period of performance: "..#..#base#unit#options#unit"
	$p = array_pad(explode('#', (string) $bid['contract_period']), 6, '');
	$contract_period = '';
	if ($p[4] != '') {
		$contract_period = $p[2] . '  BASE  ' . $p[3] . '  +  ' . $p[4] . ' OPTION ' . $p[5];
	} elseif ($p[2] != '') {
		$contract_period = $p[2] . '  BASE  ' . $p[3];
	}

	// Recruiting: five values per job (FTEs, hours, job title, key personnel, clearance). Zero FTEs / hours are not shown.
	$recruiting = (string) $bid['recruiting'];
	if (strpos($recruiting, '|||') !== false) {
		$value = function ($v, $unit) { $n = trim(explode($unit, $v)[0]); return is_numeric($n) && (float) $n == 0 ? '' : $v; };
		$jobs = array_chunk(explode('|||', $recruiting), 5);
		$recruiting = '';
		foreach ($jobs as $job) {
			if (trim(implode('', $job)) === '') { continue; }
			$job = array_pad($job, 5, '');
			$recruiting .= "<div style='background-color:#fff;'>"
				. "<div style='width:70px; display:inline-block; vertical-align:top;'>" . $value($job[0], 'FTE(s)') . " </div>"
				. "<div style='width:80px; display:inline-block; vertical-align:top;'>" . $value($job[1], 'HRS') . " </div>"
				. "<div style='width:290px; display:inline-block; vertical-align:top;'>$job[2] <span style='float:right'>$job[3]</span></div></div>";
		}
	}

	return array(
		'title'            => $bid['title'],
		'opportunity_type' => $bid['response'],
		'department'       => $bid['agency'],
		'vehicles'         => $vehicles,
		'vehicle_names'    => $vehicle_names,                                       // names only, for the Select Partners screen
		'domain_names'     => is_array($domain_names) ? $domain_names : array(),
		'naics_code'       => $bid['naics_code'],
		'proposal_due'     => date('m/d/Y', strtotime((string) $bid['proposal_due'])),
		'qa_due'           => $bid['qa_due'] != null ? date('m/d/Y', strtotime($bid['qa_due'])) : 'N/A',
		'location'         => $bid['facility'],
		'contract_period'  => $contract_period,
		'pricing'          => $bid['pricing'],
		'evaluation'       => $bid['pricing_eval'],
		'recruiting'       => $recruiting,
		'description'      => html_entity_decode((string) $bid['synopsis']),
		'sub_requirements' => html_entity_decode((string) $bid['proposal']),
	);
}

/** Overview ... Submission Requirements: subheading + content blocks, empty ones skipped. This is the part shown in the editor. */
function opportunity_email_sections($d)
{
	$e   = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
	$has = function ($s) { return trim(strip_tags(str_replace('&nbsp;', ' ', (string) $s))) !== ''; };
	$section = function ($heading, $html) use ($has) {
		if (!$has($html)) { return ''; }
		return "
<div style='margin:22px 0 0; padding-bottom:6px; border-bottom:2px solid #e8ebf5; font-size:15px; font-weight:bold; color:#354b9b;'>$heading</div>
<div style='padding-top:10px; font-size:14px; line-height:1.6; color:#333333;'>$html</div>";
	};
	// "Label: value" line; skipped when empty.
	$fact = function ($label, $value) use ($has) {
		if (!$has($value)) { return ''; }
		return "<div style='margin:0 0 4px;'><span style='color:#6b7280;'>$label:</span>&nbsp; $value</div>";
	};
	$overview = $fact('Opportunity Type', $e($d['opportunity_type']))
	          . $fact('Department', $e($d['department']))
	          . $fact('NAICS Code', $e($d['naics_code']))
	          . $fact('Performance Location', $e($d['location']))
	          . $fact('Period of Performance', $e($d['contract_period']));

	return opportunity_clean_html(
		$section('Overview', $overview)
		. $section('Contract Vehicle(s) / Opp # / Set-Aside', $d['vehicles'])
		. $section('Pricing', $d['pricing'])   // stored with <BR> tags
		. $section('Evaluation', $e($d['evaluation']))
		. $section('Recruiting', $d['recruiting'])
		. $section('Description', $d['description'])
		. $section('Submission Requirements', $d['sub_requirements']));
}

/** Keeps formatting, lists, tables, links and images; removes scripts, forms, embedded frames and event handlers. */
function opportunity_clean_html($html)
{
	$html = preg_replace('/<!--.*?-->/s', '', (string) $html);
	$html = preg_replace('/<(script|style|title)\b[^>]*>.*?<\/\1\s*>/is', '', $html);
	$html = preg_replace('/<(?![a-zA-Z\/])/', '&lt;', $html);   // "< 5 pages" is text, not a tag
	$html = strip_tags($html, '<a><abbr><b><big><blockquote><br><caption><center><code><col><colgroup><dd><del><div><dl><dt><em><font><h1><h2><h3><h4><h5><h6><hr><i><img><ins><li><ol><p><pre><s><small><span><strike><strong><sub><sup><table><tbody><td><tfoot><th><thead><tr><tt><u><ul>');
	return preg_replace_callback('/<[a-zA-Z][^>]*>/', function ($m) {
		$tag = preg_replace('/[\s\/"\']on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', ' ', $m[0]);
		return preg_replace('/\b(href|src)\s*=\s*(["\']?)\s*(javascript|vbscript|data:text)[^"\'>\s]*/i', '$1=$2#', $tag);
	}, $html);
}

function opportunity_email_html($d)
{
	$blue = '#354b9b'; $orange = '#f5a623'; $text = '#333333'; $muted = '#6b7280';
	$e   = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
	$sections = isset($d['sections']) ? $d['sections'] : opportunity_email_sections($d);


	$greeting = trim($d['contact_person']) !== '' ? 'Dear ' . $e($d['contact_person']) . ',' : 'Hello,';
	$sender   = trim($d['sender_name']) !== '' ? $e($d['sender_name']) : 'Bid Management Team';
	$mailto   = trim($d['sender_email']) !== '' ? "<a href='mailto:" . $e($d['sender_email']) . "' style='color:$blue;'>" . $e($d['sender_email']) . "</a>" : '';

	return "<!DOCTYPE html>
<html><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1'></head>
<body style='margin:0; padding:0; background-color:#f2f4f8; font-family:Arial, Helvetica, sans-serif; color:$text;'>
<table width='100%' cellpadding='0' cellspacing='0' border='0' style='background-color:#f2f4f8;'><tr><td align='center' style='padding:24px 12px;'>
<table width='640' cellpadding='0' cellspacing='0' border='0' style='width:100%; max-width:640px; background-color:#ffffff; border:1px solid #e2e5ec;'>

	<tr><td style='padding:24px 32px 18px; border-bottom:3px solid $orange;'>
		<img src='cid:" . OPP_EMAIL_LOGO_CID . "' width='150' alt='Ardent Technologies' style='display:block; border:0; width:150px; height:auto;'>
	</td></tr>

	<tr><td style='padding:28px 32px 0; font-size:14px; line-height:1.6;'>
		<p style='margin:0 0 14px;'>$greeting</p>
		<p style='margin:0 0 14px;'>Ardent Technologies has shared an opportunity. Details are given below.</p>
	</td></tr>

	<tr><td style='padding:6px 32px 0;'>
		<div style='font-size:20px; line-height:1.35; font-weight:bold; color:$blue;'>" . $e(opportunity_plain_text($d['title'])) . "</div>
		<div style='margin-top:10px; padding:12px 16px; background-color:#fff8ec; border-left:4px solid $orange; font-size:14px; line-height:1.6;'>
			<b>Proposal Due:</b> " . $e($d['proposal_due']) . "&nbsp;&nbsp;&nbsp;&nbsp;<b>Q&amp;A Due:</b> " . $e($d['qa_due']) . "
		</div>" . (!empty($d['details_url']) ? "
		<table cellpadding='0' cellspacing='0' border='0' style='margin-top:16px;'><tr><td style='background-color:$blue; border-radius:4px;'>
			<a href='" . $e($d['details_url']) . "' style='display:inline-block; padding:10px 22px; font-size:14px; font-weight:bold; color:#ffffff; text-decoration:none;'>View Bid Details</a>
		</td></tr></table>" : "") . "
	</td></tr>

	<tr><td style='padding:8px 32px 0; font-size:14px; line-height:1.6; color:$text;'>$sections</td></tr>

	<tr><td style='padding:18px 32px 28px; font-size:14px; line-height:1.6;'>
		<p style='margin:0;'>Thank you,<br><b>$sender</b><br>Ardent Technologies"
		. ($mailto !== '' ? "<br>$mailto" : "") . "</p>
	</td></tr>

</table>
</td></tr></table>
</body></html>";
}

/** Plain-text version (shown by mail clients that do not display HTML). */
function opportunity_email_text($d)
{
	$lines = array(
		trim($d['contact_person']) !== '' ? 'Dear ' . $d['contact_person'] . ',' : 'Hello,',
		'',
		'Ardent Technologies has shared an opportunity. Details are given below.',
		'',
		opportunity_plain_text($d['title']),
		'Proposal Due: ' . $d['proposal_due'] . '    Q&A Due: ' . $d['qa_due'],
		'',
	);
	if (!empty($d['details_url'])) { array_push($lines, 'View the bid details: ' . $d['details_url'], ''); }
	$lines = array_merge($lines, array(
		'Thank you,',
		trim($d['sender_name']) !== '' ? $d['sender_name'] : 'Bid Management Team',
		'Ardent Technologies',
	));
	return implode("\r\n", $lines);
}
