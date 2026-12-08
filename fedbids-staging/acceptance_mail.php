<?php 
	session_start();
	include("./includes/connect_portal123.php");
	//ini_set('display_errors', '1'); error_reporting(E_ALL);
	$referer = $_SERVER['HTTP_REFERER'];
	$this_page_name="AJAX OPPORTUNITY UPDATE";
	//include("./includes/connect_portal123.php");
	$secure_webpage=0;

	include_once("../PHPMailer/src/Exception.php");
	include_once("../PHPMailer/src/PHPMailer.php");
	include_once("../PHPMailer/src/SMTP.php");
	include_once("../PHPMailer/PHPMailerAutoload.php");

	 use PHPMailer\PHPMailer\PHPMailer;
	 use PHPMailer\PHPMailer\SMTP;
	 use PHPMailer\PHPMailer\Exception;
 
	$email = base64_decode($_GET['sender_email']);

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
		
		$mail->addAddress($email, 'Nageswararao.V');  
		//$mail->addCC('nageswararao.v@ardentinc.com', 'Nageswararao.');
		$mail->isHTML(true);                                  
		$mail->Subject = 'New Opportunity Added.';
	
// Header Part.
		$mail->Body .= "Hi Team,";
		$mail->Body .= "<br/><br/>A new bid has been added to the portal under the AI category.";
		$mail->Body .= "<br/><br/>Please review the bid details at your convenience.<br/>";

		if(!$mail->Send())
		{
			//$error_message = "<font color='red'>Please check mail id</font>";
		   echo "Mailer Error: " . $mail->ErrorInfo;
		   exit;
		}
?>  