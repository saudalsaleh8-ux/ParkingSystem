
<?php

session_start();

// Clear all session variables
$_SESSION = [];

// Delete the session cookie
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Prevent cached protected pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Display the unified response page
$responseTitle = "Logged Out Successfully!";
$responseMessage = "Your session has ended successfully.";
$responseType = "success";

$responseLinks = [
    ["label" => "Go to Login", "url" => "login.html"],
    ["label" => "Back Home", "url" => "index.php"]
];

require "response.php";
exit();

?>

