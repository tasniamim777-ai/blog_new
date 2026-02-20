<?php
session_start();

// সব সেশন ডাটা মুছে ফেলা
$_SESSION = array();

// সেশন কুকি ডিলিট
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// সেশন ডেস্ট্রয়
session_destroy();

// রিমেম্বার মি কুকি ডিলিট
setcookie('remember_token', '', time() - 3600, '/');

header('Location: index.php');
exit();
?>