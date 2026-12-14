
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "db.php";

$message = "";
$securityQuestion = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");

    // Clear any previous recovery session
    unset(
        $_SESSION["reset_user_id"],
        $_SESSION["reset_started"],
        $_SESSION["security_verified"]
    );

    if ($email === "") {

        $message = "Please enter your email address.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } else {

        $sql = "SELECT id, security_question
                FROM users
                WHERE email = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {

            $message = "Database error. Please try again.";

        } else {

            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            if ($user) {

                if (!empty($user["security_question"])) {

                    $securityQuestion = $user["security_question"];

                    // Start a new recovery session
                    session_regenerate_id(true);

                    $_SESSION["reset_user_id"] = $user["id"];
                    $_SESSION["reset_started"] = time();

                    unset($_SESSION["security_verified"]);

                } else {

                    $message = "No security question is registered for this account.";

                }

            } else {

                $message = "Email address not found.";

            }

            mysqli_stmt_close($stmt);
        }
    }
}

mysqli_close($conn);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .recovery-container {
            background-color: white;
            width: 550px;
            max-width: 95%;
            padding: 35px;
            margin: 50px auto;
            border: 3px solid #e5b54d;
            box-sizing: border-box;
            text-align: center;
        }

        .recovery-container h2,
        .recovery-container h3 {
            color: #17232b;
        }

        .recovery-container h2 {
            font-size: 30px;
            margin-top: 0;
        }

        .recovery-container h3 {
            font-size: 21px;
            margin-top: 25px;
        }

        .recovery-container p {
            color: #17232b;
            font-size: 17px;
            line-height: 1.6;
        }

        .recovery-container label {
            display: block;
            color: #17232b;
            font-weight: bold;
            margin-top: 20px;
            text-align: left;
        }

        .recovery-container input {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            box-sizing: border-box;
            font-size: 16px;
            border: 1px solid #aaa;
        }

        .recovery-container input:focus {
            outline: 2px solid #e5b54d;
        }

        .recovery-container button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            background-color: #17232b;
            color: white;
            border: 2px solid #e5b54d;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
        }

        .recovery-container button:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .recovery-error {
            background-color: #fff0f0;
            color: #c62828 !important;
            border: 1px solid #c62828;
            padding: 12px;
            font-weight: bold;
        }

        .recovery-link {
            display: block;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            padding: 13px;
            margin-top: 20px;
            border: 2px solid #e5b54d;
        }

        .recovery-link:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .security-question {
            background-color: #f3f3f3;
            padding: 15px;
            border-left: 4px solid #e5b54d;
            margin-top: 15px;
        }

        .security-question p {
            color: #17232b;
            font-weight: bold;
            margin: 5px;
        }

        .recovery-divider {
            border: none;
            border-top: 2px solid #e5b54d;
            margin: 25px 0;
        }

        @media (max-width: 600px) {

            .recovery-container {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

    <section id="content">

        <div class="recovery-container">

            <h2>Forgot Password</h2>

            <p>
                Recover access to your Parking System account.
            </p>

            <?php if ($message !== ""): ?>

                <p class="recovery-error">
                    <?php echo htmlspecialchars($message); ?>
                </p>

            <?php endif; ?>

            <?php if (empty($securityQuestion)): ?>

                <p>
                    Enter your email address to find your account.
                </p>

                <form action="forgot_password.php" method="POST">

                    <label for="email">
                        Email Address:
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?php echo htmlspecialchars($email); ?>"
                        required
                    >

                    <button type="submit">
                        Find Account
                    </button>

                </form>

            <?php else: ?>

                <hr class="recovery-divider">

                <h3>Security Question</h3>

                <div class="security-question">

                    <p>
                        <?php echo htmlspecialchars($securityQuestion); ?>
                    </p>

                </div>

                <form action="reset_password.php" method="POST">

                    <label for="security_answer">
                        Security Answer:
                    </label>

                    <input
                        type="text"
                        id="security_answer"
                        name="security_answer"
                        autocomplete="off"
                        required
                    >

                    <button type="submit">
                        Verify Answer
                    </button>

                </form>

            <?php endif; ?>

            <a href="login.html" class="recovery-link">
                Back to Login
            </a>

        </div>

    </section>

</body>

</html>



