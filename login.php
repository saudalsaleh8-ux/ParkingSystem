
<?php

session_start();
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {

        mysqli_close($conn);

        $responseTitle = "Login Failed";
        $responseMessage = "Please enter email and password.";
        $responseType = "error";
        $responseLinks = [
            ["label" => "Try Again", "url" => "login.html"],
            ["label" => "Home", "url" => "index.php"]
        ];

        require "response.php";
        exit();
    }

    $sql = "SELECT id, name, email, password, role
            FROM users
            WHERE email = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {

        mysqli_close($conn);

        $responseTitle = "Login Error";
        $responseMessage = "Something went wrong. Please try again later.";
        $responseType = "error";
        $responseLinks = [
            ["label" => "Try Again", "url" => "login.html"],
            ["label" => "Home", "url" => "index.php"]
        ];

        require "response.php";
        exit();
    }

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {

        if (password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["name"];
            $_SESSION["user_email"] = $user["email"];
            $_SESSION["user_role"] = $user["role"];

            mysqli_stmt_close($stmt);
            mysqli_close($conn);

            header("Location: index.php");
            exit();

        }
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    $responseTitle = "Login Failed";
    $responseMessage = "Incorrect email or password.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Try Again", "url" => "login.html"],
        ["label" => "Register", "url" => "register.html"],
        ["label" => "Home", "url" => "index.php"]
    ];

    require "response.php";
    exit();

} else {

    $responseTitle = "Invalid Request";
    $responseMessage = "Please use the login form to access your account.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Go to Login", "url" => "login.html"],
        ["label" => "Home", "url" => "index.php"]
    ];

    require "response.php";
    exit();
}

?>
