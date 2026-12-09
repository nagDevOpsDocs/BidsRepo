<?php
session_start();
ob_start();

include_once("PHPMailer/src/Exception.php");
include_once("PHPMailer/src/PHPMailer.php");
include_once("PHPMailer/src/SMTP.php");
include_once("PHPMailer/PHPMailerAutoload.php");

 use PHPMailer\PHPMailer\PHPMailer;
 use PHPMailer\PHPMailer\SMTP;
 use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer;
$mail->SMTPDebug = 4;                               
$mail->isSMTP();                                      
$mail->Host = 'smtp-mail.outlook.com';  
$mail->SMTPAuth = true;                               
$mail->Username = 'inquiry@ardentinc.com';                 
$mail->Password = 'Raj97148';                           
$mail->SMTPSecure = 'tls';                          
$mail->Port = 587; 


if(isset($_POST['submit'])) {
	$name = trim($_POST['name']);
	$email = trim($_POST['email']);
	$phone = trim($_POST['phone']);
	$message = trim($_POST['message']);

	/*$responseKey = $_POST['g-recaptcha-response'];
    $userIP = $_SERVER['REMOTE_ADDR'];
    $url = "https://www.google.com/recaptcha/api/siteverify?secret=$secretKey&response=$responseKey&remoteip=$userIP";
    $response = file_get_contents($url);
    $response = json_decode($response);

    if(intval($response["success"]) !== 1) {*/
	$test=$_POST["test"];
    $number1=$_POST["no1"];
    $number2=$_POST["no2"];
    $total=$number1+$number2;
                
		if($total==$test)
        {
		$mail->setFrom('inquiry@ardentinc.com', 'Ardentinc');
		//$mail->addAddress($emp_email); 
		$mail->addAddress('inquiry@ardentinc.com');
		//$mail->addAddress('rajnikar.bandari@fintinc.com');
		//$mail->addAddress('rajinikarb@gmail.com');
		$mail->isHTML(true);                                

		$mail->Subject = 'Contact Us Form Details';
		$mail->Body  = "<table border='1' cellpadding='3' cellspacing='1' bgcolor='#F0F0F0' bordercolor='#D6D6D6' style='FONT-FAMILY:Tahoma, Helvatica, fantasy; color:#000000; FONT-SIZE: 9pt; FONT-STYLE: normal; FONT-VARIANT: normal; FONT-WEIGHT: normal; border-collapse:collapse'>";    
		$mail->Body .= "<tr><td>Name </td><td>$name</td></tr>";    
		$mail->Body .= "<tr><td>Email </td><td>$email</td></tr>";    
		$mail->Body .= "<tr><td>Phone </td><td>$phone</td></tr>";    
		$mail->Body .= "<tr><td>Message </td><td>$message</td></tr>";    
		$mail->Body .= "<tr><td colspan='2'>&nbsp;</td></tr></table>";

		$mail->Send();

		header("Location: contactus.php?msgg=1");
		} else { 
        header("Location: contactus.php?msgg=0"); 
		}
}
?>