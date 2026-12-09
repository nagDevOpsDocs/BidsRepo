<?php
session_start();
include("./includes/connect_portal123.php");
mysqli_set_charset($mysqli_link, "utf8mb4");
 
$opp_id  = $_GET['oppid'];
$reason  = htmlentities($_GET['reason']) ?? '';
//$reason= filter_var($reason, FILTER_SANITIZE_SPECIAL_CHARS);
$user_id = $_SESSION['user_id'];
//$unflag  = $_GET['unflag'] ?? null;
$checkedStatus = $_GET['checkedStatus'];
$vas_mail_date = $_GET['vas_mail_date'];
//var_dump($_GET);exit;
if($checkedStatus == 'true'){
	$status = 1;	
}
if($checkedStatus == 'false'){
	$status = 0;
}
//$vas_bid = (isset($unflag) && $unflag == 1) ? 0 : 1;


$query = "INSERT INTO vas_bids_comments (opp_id,user_id,comments,vas_mail_date) VALUES 
	($opp_id, $user_id, '$reason','$vas_mail_date')";
$result = mysqli_query($mysqli_link, $query);

$query1 = "UPDATE state_excel_test SET is_vas_bid=$status where opportunity_id=$opp_id";
$result1 = mysqli_query($mysqli_link, $query1);
if ($result and $result1) {
    echo "Updated successfully";
} else {
    //echo "Updation failed";
	  echo "SQL Error: " . mysqli_stmt_error($query);
}

/*
$stmt = mysqli_prepare(
    $mysqli_link,
    "UPDATE state_excel_test
     SET is_vas_bid = ?, vas_bid_reason = ?
     WHERE opportunity_id = ?"
);

mysqli_stmt_bind_param($stmt, "isi", $vas_bid, $reason, $opp_id);

if (mysqli_stmt_execute($stmt)) {
    echo "Updated successfully";
} else {
    echo mysqli_stmt_error($stmt);
}*/
?>