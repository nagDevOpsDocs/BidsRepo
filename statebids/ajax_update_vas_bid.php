<?php
session_start();
include("./includes/connect_portal123.php"); 
$opp_id  = $_GET['oppid'];
$reason  = $_GET['reason'] ?? '';
$reason= filter_var($reason, FILTER_SANITIZE_SPECIAL_CHARS);
$user_id = $_SESSION['user_id'];
$checkedStatus = $_GET['checkedStatus'];
$vas_mail_date = $_GET['vas_mail_date'];
if($checkedStatus == 'true'){
	$status = 1;	
}
if($checkedStatus == 'false'){
	$status = 0;
}

$query = "INSERT INTO vas_bids_comments (opp_id,user_id,comments,vas_mail_date) VALUES 
	($opp_id, $user_id, '$reason','$vas_mail_date')";
$result = mysqli_query($mysqli_link, $query);

$query1 = "UPDATE state_excel_test SET is_vas_bid=$status where opportunity_id=$opp_id";
$result1 = mysqli_query($mysqli_link, $query1);
if ($result and $result1) {
    echo "Updated successfully";
} else {
    echo "Updation failed";
}

?>