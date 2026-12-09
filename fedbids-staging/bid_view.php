<?php
/*
 * Public bid details page for partners: bid_view.php?t=<token>. No login.
 * The token is the share's response_token (64 random hex characters, one per partner share, made by so_create_share()),
 * so the page cannot be opened by trying bid ids. The link goes into the partner email when "Include a link to the bid
 * details page" is ticked on the Select Partners screen. The page shows the bid's current details (the same parts as the
 * email: title, due dates, Overview ... Submission Requirements). Deleting the share row turns the link off.
 */
ini_set('display_errors', '0');
include("./includes/connect_portal123.php");
include_once("./includes/opportunity_email.php");

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');   // keep the token out of other sites' logs when a link in the details is clicked
header('Cache-Control: private, no-store');

$token = isset($_GET['t']) ? (string) $_GET['t'] : '';
$bid = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
	$stmt = $mysqli_link->prepare(
		"SELECT so.opp_id, TRIM(CONCAT(IFNULL(u.firstname,''), ' ', IFNULL(u.lastname,''))) AS sender_name, u.user_email
		 FROM shared_opportunities so LEFT JOIN users u ON u.user_id = so.shared_user_id
		 WHERE so.response_token = ? LIMIT 1");
	$stmt->bind_param('s', $token);
	$stmt->execute();
	$share = $stmt->get_result()->fetch_assoc();
	$stmt->close();
	if ($share) {
		$bid = opportunity_email_data($mysqli_link, (int) $share['opp_id']);
	}
}
if (!$bid) { http_response_code(404); }

$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$title = $bid ? opportunity_plain_text($bid['title']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo $bid ? $e($title) . ' - ' : ''; ?>Ardent Technologies</title>
<style>
	body { margin: 0; background: #f2f4f8; font-family: Arial, Helvetica, sans-serif; color: #333; }
	.page { max-width: 820px; margin: 28px auto; background: #fff; border: 1px solid #e2e5ec; }
	.top { padding: 22px 32px 16px; border-bottom: 3px solid #f5a623; }
	.top img { display: block; width: 150px; height: auto; }
	.main { padding: 24px 32px 30px; font-size: 14px; line-height: 1.6; overflow-wrap: anywhere; }
	h1 { margin: 0; font-size: 22px; line-height: 1.35; color: #354b9b; }
	.dates { margin-top: 12px; padding: 12px 16px; background: #fff8ec; border-left: 4px solid #f5a623; }
	.dates span { display: inline-block; margin-right: 28px; }
	.main img { max-width: 100%; height: auto; }
	.main table { max-width: 100%; }
	.contact { margin-top: 26px; padding-top: 14px; border-top: 1px solid #e2e5ec; }
	.contact a { color: #354b9b; }
	.msg { margin: 0; padding: 12px 14px; border-radius: 3px; background: #eef1fa; color: #354b9b; }
	.foot { padding: 10px; background: #f2f2f2; font-size: 12px; color: #666; text-align: center; }
	@media (max-width: 640px) { .page { margin: 0; border: 0; } .top, .main { padding-left: 16px; padding-right: 16px; } }
</style>
</head>
<body>
<div class="page">
	<div class="top"><img src="images/ardent-email-logo.png" alt="Ardent Technologies"></div>
	<div class="main">
	<?php if (!$bid) { ?>
		<p class="msg">This link is not valid or is no longer active. Please contact the Ardent team member who sent it to you.</p>
	<?php } else { ?>
		<h1><?php echo $e($title); ?></h1>
		<div class="dates"><span><b>Proposal Due:</b> <?php echo $e($bid['proposal_due']); ?></span><span><b>Q&amp;A Due:</b> <?php echo $e($bid['qa_due']); ?></span></div>
		<?php echo opportunity_email_sections($bid); ?>
		<?php if (trim((string) $share['user_email']) !== '') { ?>
		<div class="contact">For questions about this opportunity, please contact
			<?php echo trim($share['sender_name']) !== '' ? '<b>' . $e($share['sender_name']) . '</b> at ' : ''; ?>
			<a href="mailto:<?php echo $e($share['user_email']); ?>"><?php echo $e($share['user_email']); ?></a>.</div>
		<?php } ?>
	<?php } ?>
	</div>
	<div class="foot">Ardent Technologies Inc</div>
</div>
</body>
</html>
