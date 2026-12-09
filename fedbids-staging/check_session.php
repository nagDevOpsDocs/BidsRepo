<?php
session_start();
/* **************** Code to LogOut after 180 seconds automatically.  *********************************** */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$timeout_duration = 180; // 3 minutes

// Check the user's last activity
if (isset($_SESSION['last_activity'])) {

    $inactive_time = time() - $_SESSION['last_activity'];

    if ($inactive_time >= $timeout_duration) {

        // Clear session data
        $_SESSION = array();

        // Remove session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header("Location: https://ardentinc.com/login_staging.php?timeout=1");
        exit;
    }
}

// Update last activity
$_SESSION['last_activity'] = time();
/* **************** Code to LogOut after 180 seconds automatically Ends Here.  ************************* */



?>