<?php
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
 
	$managers	  = $_POST['managers']; 
	$opp_id		  = $_POST['opportunityId'];
	$sender_email = base64_encode($_SESSION['user_email']);
	
	$bid_result = mysqli_fetch_array(mysqli_query($mysqli_link, "SELECT title,response,agency,contractveh_table,naics_code,proposal_due,qa_due,facility,contract_period,pricing,pricing_eval,recruiting,synopsis,proposal FROM excel_test WHERE opportunity_id = $opp_id"));

			$title				= $bid_result[0];
			$opportunity_type	= $bid_result[1];
			$department			= $bid_result[2];

			$contrctveh_in = $bid_result[3];
			$contract_vehicle_length = 1;									
			if (strpos($contrctveh_in, '|||') !== false) {
					$ok = explode("|||",$contrctveh_in);
					$i = 0;
					$temp_variable = "";
					while($i<count($ok)){
						if($ok[$i] or $ok[$i+1]){
							$vtm = explode('+', $ok[$i+1]);
							if($vtm[1])
							$temp_variable .= $ok[$i]."&nbsp;-&nbsp;".$vtm[0]."&nbsp;-&nbsp;".$vtm[1]."<br/>";
							else
							$temp_variable .= $ok[$i]."&nbsp;-&nbsp;".$vtm[0]."<br/>";
						}
						$i = $i+2;
						$contract_vehicle_length += 1;				
					}
			}		
			 else { 
				 $temp_variable = ''; 
			}

	$naics_code			= $bid_result[4];

	$proposal_due_date	= date('m/d/Y', strtotime($bid_result[5]));
	if($bid_result[6] != NULL)
	$qa_date			= date('m/d/Y', strtotime($bid_result[6]));
	else 
	$qa_date			= 'N/A';
	$location			= $bid_result[7];

	$period_array = explode('#',$bid_result[8]);
	if($period_array[4] != ""){
		$contract_period = $period_array[2]."  BASE  ".$period_array[3]. "  +  " .$period_array[4]." OPTION ".$period_array[5];
	}elseif($period_array[2] != ""){
		$contract_period = $period_array[2]."  BASE  ".$period_array[3];
	}else{
		$contract_period = '';
	}

	$pricing			= $bid_result[9];
	$evaluation			= $bid_result[10];
	$opp_recruiting_in = $bid_result[11]; 
	
		if(strpos($opp_recruiting_in, '|||') !== false) {
				$ok = explode("|||",$opp_recruiting_in);					
				$i = 0;
				$inloop = 0;
				$opp_recruiting = "";
				$opp_recruiting1 = "";
				$opp_fte1 = "";
				$temp_job = "";
				$recruiting_hold = "";
				$recruiting_qty = "";
				$recruiting_ftehrs = "";
				$recruiting_jobtitle = "";
				$recruiting_clearance = "";
				$recruiting_kp = "";
				
				$recruit_qty_array = [];			
				$total_recruiting_qty = 0;
				$recruiting_qty_array = [];
				
				$recruit_ftehrs_array = [];			
				$total_recruiting_ftehrs = 0;
				$recruiting_ftehrs_array = [];
				
				$jobTitle_count = 0;

				while($i < count($ok))
				{
					$inloop++; 
					if (($inloop==1) && ((count($ok)-$i)>1)) { $opp_recruiting .= "<DIV style='background-color:#fff; /*border-top:1px solid #d1d1d3;*/ '>"; } //color:#106b9a;
					if ($inloop==1) { 
						$recruiting_qty = $ok[$i]; 			
					$recruit_ftes_array = explode('FTE(s)',$recruiting_qty);
						if($recruit_ftes_array[0] != 0){
						$opp_fte1 = $recruiting_qty;
						}else {$opp_fte1 = "";}
					$opp_recruiting .= "<div style='width:70px; display:inline-block; vertical-align:top;'>" . $opp_fte1 . " </div>";
					}

					if ($inloop==2) { 
						$recruiting_ftehrs = $ok[$i]; 
						$recruit_ftehrs_array = explode('HRS',$recruiting_ftehrs);
						if($recruit_ftehrs_array[0] != 0){
						$opp_recruiting1 = $recruiting_ftehrs;
						}else {$opp_recruiting1 = "";}
						$opp_recruiting .= "<div style='width:80px; display:inline-block; vertical-align:top;'>" . $opp_recruiting1 . " </div>";
					}

					if ($inloop==1) {
						$recruit_qty_array = explode('FTE(s)',$recruiting_qty);
						array_push($recruiting_qty_array,$recruit_qty_array);
					}		
					if ($inloop==2) {
						$recruit_ftehrs_array = explode('HRS',$recruiting_ftehrs);
						array_push($recruiting_ftehrs_array,$recruit_ftehrs_array);
					}
					if ($inloop==3) { $recruiting_jobtitle = $ok[$i];  $jobTitle_count++;}
					if ($inloop==4) { $recruiting_hold = $ok[$i];  }
					if ($inloop==5) { $recruiting_clearance = $ok[$i]; }
					 
					if ($inloop==5) { $recruiting_kp = $recruiting_hold; $opp_recruiting .= "<div style='width:290px; display:inline-block; vertical-align:top;'>$recruiting_jobtitle $temp_job<span style='float:right'>$recruiting_kp</span></div></DIV>"; $inloop=0; }	/*<span style='float:right'><i class='fa fa-expeditedssl' style='font-size:14px; margin-left:7px;' title='$recruiting_clearance'></i></span>*/
					$i++;
				}

				for($q=0; $q<count($recruiting_qty_array); $q++){
						if($recruiting_qty_array[$q][0] != ''){
							$total_recruiting_qty += $recruiting_qty_array[$q][0];
						}
				}	
				for($j=0; $j<count($recruiting_ftehrs_array); $j++){
					$total_recruiting_ftehrs += $recruiting_ftehrs_array[$j][0];
				}
		} else { $opp_recruiting = $opp_recruiting_in; }


	$description		= html_entity_decode($bid_result[12]);
	$sub_requirements	= html_entity_decode($bid_result[13]);

	$mail = new PHPMailer;
		$mail->isSMTP();                                      
		//$mail->SMTPDebug = 3;                                      
		$mail->Host = 'smtp.office365.com';  
		$mail->SMTPAuth = true;                               
		$mail->Username = 'notification@ardentinc.com';                 
		$mail->Password = 'L#548567628487uy';                           
		$mail->SMTPSecure = 'tls';                             
		$mail->Port = 587;
		$mail->setFrom('notification@ardentinc.com', 'Bid Notification');
		//$mail->addAddress('aibids@ardentinc.com', 'AI Bids');  
		for ($i=0; $i<count($managers);$i++) {
			//echo $managers[$i]."<br/>";
			$mail->addAddress($managers[$i]);  
		}
		//$mail->addAddress('nageswararao.v@ardentinc.com', 'Nageswararao.');  
		//$mail->addCC('nageswararao.v@ardentinc.com', 'Nageswararao.');
		$mail->isHTML(true);                                  
		$mail->Subject = 'New Opportunity Added.';
	
		$mail->Body .= "
		<!DOCTYPE html>
		<html>
		<head>
		<meta charset='UTF-8'>
		</head>
		<body style='margin:0; font-family:Arial,sans-serif; color:#333333;'>
		<table width='100%' cellpadding='0' cellspacing='0'
			   border='0' align='center'
			   style='border:1px solid #dddddd; border-collapse:collapse;'>
			<tr>
				<td
					style='padding:15px; text-align:center;'>
			<a href='https://ardentinc.com/fedbids-staging/acceptance_mail.php?sender_email=$sender_email'
					   style='background-color:#354b9b; color:#ffffff;
							  padding:12px 25px; text-decoration:none;
							  font-weight:bold; display:inline-block;'>
						Accept
					</a>
				</td>
				<td
					style='padding:15px; text-align:center;'>
					<a href='https://example.com'
					   style='background-color:#354b9b; color:#ffffff;
							  padding:12px 25px; text-decoration:none;
							  font-weight:bold; display:inline-block;'>
						Reject
					</a>
				</td>
			</tr>
			<tr>
				 <!-- <td style='background-color:#354b9b;>
					<img src='https://ardentinc.com/fedbids-staging/images/email_icon.png' alt='Ardent Technologies Inc'>
				</td>  -->
				<td colspan='2'
					style='background-color:#354b9b; color:#ffffff;
						   padding:15px; font-size:20px; font-weight:bold; text-align: center;'>
					 Opportunity Details
				</td>
			</tr>
			<!-- <tr>
				<td colspan='2'
					style='padding:15px; font-size:14px;'>
					A new bid opportunity has been added to the system.
					Please review the details below.
				</td>
			</tr>
			<tr>
				<td width='180' style='padding:10px; border:1px solid #dddddd;
									   font-weight:bold;'>Opportunity ID</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$opp_id
				</td>
			</tr> -->
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Title</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$title
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Opportunity Type</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$opportunity_type
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Department</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$department
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Vehicle(s) / Opp # / Set-Aside</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$temp_variable
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>NAICS Code</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$naics_code
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Proposal Due Date</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$proposal_due_date
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Q&A Due Date</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$qa_date
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Performance Location (Address)</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$location
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Period</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$contract_period
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Pricing</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					<!-- <div class='scroll-content'> -->
						$pricing
					<!-- </div> -->
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Evaluation</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$evaluation
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Recruiting</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$opp_recruiting
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Description</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$description
				</td>
			</tr>
			<tr>
				<td style='padding:10px; border:1px solid #dddddd;
						   font-weight:bold;'>Submission Requirements</td>
				<td style='padding:10px; border:1px solid #dddddd;'>
					$sub_requirements
				</td>
			</tr>
			<!-- <tr>
				<td colspan='2'
					style='padding:15px; text-align:center;'>
					<a href='https://example.com'
					   style='background-color:#354b9b; color:#ffffff;
							  padding:12px 25px; text-decoration:none;
							  font-weight:bold; display:inline-block;'>
						View Opportunity
					</a>
				</td>
			</tr> -->
			<tr>
				<td colspan='2'
					style='background-color:#f2f2f2; padding:12px;
						   font-size:12px; color:#666666; text-align:center;'>
					This is an automated email. Please do not reply.
				</td>
			</tr>
		</table>
		</body>
		</html>";

		if($mail->Send())
		{
			    //echo '<script>
				//		alert("A mail has been sent to the partner(s) with the Opportunity details.");
				//		window.location.href = "https://ardentinc.com/fedbids-staging/agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review";
				//	  </script>';
			//$error_message = "<font color='red'>Please check mail id</font>";
		   echo "A mail has been sent to the partner(s) with the Opportunity details.";
		   echo '&nbsp;&nbsp;<a href = "https://ardentinc.com/fedbids-staging/agenda.php?search=&_mode=Agenda&_decision=&status%5B%5D=Agenda+Item&status%5B%5D=Current+Proposal+Workload&status%5B%5D=RFP+Tracking&status%5B%5D=Award+Monitoring&status%5B%5D=Archived&status%5B%5D=Under+Review">Back to Home</a>';
		   exit;
		}

		if(!$mail->Send())
		{
			//$error_message = "<font color='red'>Please check mail id</font>";
		   echo "Mailer Error: " . $mail->ErrorInfo;
		   exit;
		}
?>

