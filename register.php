
<?php

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $phone = trim($_POST["phone"] ?? "");
    $security_question = trim($_POST["security_question"] ?? "");
    $security_answer = trim($_POST["security_answer"] ?? "");

    // Check required fields
    if (
        empty($name) ||
        empty($email) ||
        empty($password) ||
        empty($phone) ||
        empty($security_question) ||
        empty($security_answer)
    ) {

        mysqli_close($conn);

        $responseTitle = "Registration Failed";
        $responseMessage = "Please fill in all fields.";
        $responseType = "error";
        $responseLinks = [
            ["label" => "Try Again", "url" => "register.html"],
            ["label" => "Login", "url" => "login.html"]
        ];

        require "response.php";
        exit();
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        mysqli_close($conn);

        $responseTitle = "Registration Failed";
        $responseMessage = "Please enter a valid email address.";
        $responseType = "error";
        $responseLinks = [
            ["label" => "Try Again", "url" => "register.html"]
        ];

        require "response.php";
        exit();
    }

    // Validate password
    if (strlen($password) < 8) {

        mysqli_close($conn);

        $responseTitle = "Registration Failed";
        $responseMessage = "Password must be at least 8 characters.";
        $responseType = "error";
        $responseLinks = [
            ["label" => "Try Again", "url" => "register.html"]
        ];

        require "response.php";
        exit();
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Normalize and hash security answer
    $normalizedAnswer = strtolower(trim($security_answer));
    $hashedAnswer = password_hash($normalizedAnswer, PASSWORD_DEFAULT);

    // Every new registration is a normal user
    $role = "user";

    $sql = "INSERT INTO users
            (name, email, password, phone, security_question, security_answer, role)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {

        mysqli_close($conn);

        $responseTitle = "Registration Error";
        $responseMessage = "Something went wrong. Please try again later.";
        $responseType = "error";
        $responseLinks = [
            ["label" => "Try Again", "url" => "register.html"]
        ];

        require "response.php";
        exit();
    }

    mysqli_stmt_bind_param(
        $stmt,
        "sssssss",
        $name,
        $email,
        $hashedPassword,
        $phone,
        $security_question,
        $hashedAnswer,
        $role
    );

    if (mysqli_stmt_execute($stmt)) {

        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        $responseTitle = "Registration Successful!";
        $responseMessage = "Welcome, " . $name . "! Your account has been saved successfully.";
        $responseType = "success";
        $responseLinks = [
            ["label" => "Go to Login", "url" => "login.html"],
            ["label" => "Home", "url" => "index.php"]
        ];

        require "response.php";
        exit();

    } else {

        $errorNumber = mysqli_stmt_errno($stmt);

        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        $responseTitle = "Registration Failed";

        if ($errorNumber == 1062) {
            $responseMessage = "This email is already registered.";
        } else {
            $responseMessage = "Registration failed. Please try again.";
        }

        $responseType = "error";
        $responseLinks = [
            ["label" => "Try Again", "url" => "register.html"],
            ["label" => "Login", "url" => "login.html"]
        ];

        require "response.php";
        exit();
    }

} else {

    $responseTitle = "Invalid Request";
    $responseMessage = "Please use the registration form to create an account.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Register", "url" => "register.html"],
        ["label" => "Home", "url" => "index.php"]
    ];

    require "response.php";
    exit();
}

?>
