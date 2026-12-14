
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "db.php";

// Display messages using the shared response page
function resetPasswordResponse($conn, $title, $message, $type, $links = []) {

    if ($conn) {
        mysqli_close($conn);
    }

    $responseTitle = $title;
    $responseMessage = $message;
    $responseType = $type;
    $responseLinks = $links;

    require "response.php";
    exit();
}

$message = "";
$verified = false;

$sessionTimeout = 600; // 10 minutes
$maxAttempts = 5;
$lockDuration = 900; // 15 minutes

// Check recovery session
if (
    !isset($_SESSION["reset_user_id"]) ||
    !isset($_SESSION["reset_started"]) ||
    (time() - $_SESSION["reset_started"]) > $sessionTimeout
) {

    unset(
        $_SESSION["reset_user_id"],
        $_SESSION["reset_started"],
        $_SESSION["security_verified"]
    );

    resetPasswordResponse(
        $conn,
        "Recovery Session Expired",
        "Your password recovery session has expired. Please start again.",
        "error",
        [
            ["label" => "Start Again", "url" => "forgot_password.php"],
            ["label" => "Login", "url" => "login.html"]
        ]
    );
}

$userId = (int) $_SESSION["reset_user_id"];

// Check whether security answer was already verified
if (
    isset($_SESSION["security_verified"]) &&
    $_SESSION["security_verified"] === true
) {
    $verified = true;
}

// Verify security answer
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["security_answer"]) &&
    !$verified
) {

    $answer = strtolower(trim($_POST["security_answer"]));

    $sql = "SELECT attempts, locked_until
            FROM password_reset_attempts
            WHERE user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {

        resetPasswordResponse(
            $conn,
            "Database Error",
            "Unable to verify your answer. Please try again.",
            "error",
            [
                ["label" => "Try Again", "url" => "reset_password.php"]
            ]
        );
    }

    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $attemptData = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // Check temporary lock
    if (
        $attemptData &&
        !empty($attemptData["locked_until"]) &&
        strtotime($attemptData["locked_until"]) > time()
    ) {

        $message = "Too many incorrect attempts. Please try again later.";

    } else {

        // Reset expired lock
        if ($attemptData && !empty($attemptData["locked_until"])) {

            $resetSql = "UPDATE password_reset_attempts
                         SET attempts = 0, locked_until = NULL
                         WHERE user_id = ?";

            $resetStmt = mysqli_prepare($conn, $resetSql);

            if (!$resetStmt) {

                resetPasswordResponse(
                    $conn,
                    "Database Error",
                    "Unable to reset recovery attempts.",
                    "error"
                );
            }

            mysqli_stmt_bind_param($resetStmt, "i", $userId);
            mysqli_stmt_execute($resetStmt);
            mysqli_stmt_close($resetStmt);

            $attemptData["attempts"] = 0;
        }

        // Get stored security answer
        $sql = "SELECT security_answer
                FROM users
                WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {

            resetPasswordResponse(
                $conn,
                "Database Error",
                "Unable to retrieve your security information.",
                "error"
            );
        }

        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (
            $user &&
            !empty($user["security_answer"]) &&
            password_verify($answer, $user["security_answer"])
        ) {

            // Clear failed attempts after successful verification
            $deleteSql = "DELETE FROM password_reset_attempts
                          WHERE user_id = ?";

            $deleteStmt = mysqli_prepare($conn, $deleteSql);

            if ($deleteStmt) {
                mysqli_stmt_bind_param($deleteStmt, "i", $userId);
                mysqli_stmt_execute($deleteStmt);
                mysqli_stmt_close($deleteStmt);
            }

            $_SESSION["security_verified"] = true;
            $_SESSION["reset_started"] = time();

            $verified = true;

        } else {

            // Record failed attempt
            $currentAttempts = $attemptData
                ? (int) $attemptData["attempts"] : 0;

            $currentAttempts++;

            $lockedUntil = null;

            if ($currentAttempts >= $maxAttempts) {

                $lockedUntil = date(
                    "Y-m-d H:i:s",
                    time() + $lockDuration
                );
            }

            $insertSql = "INSERT INTO password_reset_attempts
                          (user_id, attempts, locked_until)
                          VALUES (?, ?, ?)
                          ON DUPLICATE KEY UPDATE
                          attempts = VALUES(attempts),
                          locked_until = VALUES(locked_until)";

            $insertStmt = mysqli_prepare($conn, $insertSql);

            if (!$insertStmt) {

                resetPasswordResponse(
                    $conn,
                    "Database Error",
                    "Unable to record the verification attempt.",
                    "error"
                );
            }

            mysqli_stmt_bind_param(
                $insertStmt,
                "iis",
                $userId,
                $currentAttempts,
                $lockedUntil
            );

            mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);

            if ($currentAttempts >= $maxAttempts) {

                $message = "Too many incorrect attempts. Try again after 15 minutes.";

            } else {

                $remaining = $maxAttempts - $currentAttempts;

                $message = "Incorrect answer. Attempts remaining: " . $remaining;
            }
        }
    }
}

// Change password
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["new_password"])
) {

    // Require successful security verification
    if (
        !isset($_SESSION["security_verified"]) ||
        $_SESSION["security_verified"] !== true
    ) {

        resetPasswordResponse(
            $conn,
            "Verification Required",
            "Please verify your security answer before changing your password.",
            "error",
            [
                ["label" => "Start Again", "url" => "forgot_password.php"]
            ]
        );
    }

    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (strlen($newPassword) < 8) {

        $message = "Password must be at least 8 characters.";
        $verified = true;

    } elseif ($newPassword !== $confirmPassword) {

        $message = "Passwords do not match.";
        $verified = true;

    } else {

        // Hash new password
        $hashedPassword = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $sql = "UPDATE users
                SET password = ?
                WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {

            $message = "Unable to update password. Please try again.";
            $verified = true;

        } else {

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $hashedPassword,
                $userId
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                // Clear recovery session information
                unset(
                    $_SESSION["reset_user_id"],
                    $_SESSION["reset_started"],
                    $_SESSION["security_verified"]
                );

                resetPasswordResponse(
                    $conn,
                    "Password Reset Successful!",
                    "Your password has been changed successfully. You can now log in using your new password.",
                    "success",
                    [
                        ["label" => "Go to Login", "url" => "login.html"],
                        ["label" => "Back to Home", "url" => "index.php"]
                    ]
                );

            } else {

                $message = "Unable to update password. Please try again.";
                $verified = true;

                mysqli_stmt_close($stmt);
            }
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

    <title>Reset Password - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .reset-container {
            background-color: white;
            width: 550px;
            max-width: 95%;
            padding: 35px;
            margin: 50px auto;
            border: 3px solid #e5b54d;
            box-sizing: border-box;
            text-align: center;
        }

        .reset-container h2 {
            color: #17232b;
            font-size: 30px;
            margin-top: 0;
        }

        .reset-container p {
            color: #17232b;
            font-size: 17px;
            line-height: 1.6;
        }

        .reset-container label {
            display: block;
            color: #17232b;
            font-weight: bold;
            margin-top: 20px;
            text-align: left;
        }

        .reset-container input {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            box-sizing: border-box;
            font-size: 16px;
            border: 1px solid #aaa;
        }

        .reset-container input:focus {
            outline: 2px solid #e5b54d;
        }

        .reset-container button {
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

        .reset-container button:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .reset-error {
            background-color: #fff0f0;
            color: #c62828 !important;
            border: 1px solid #c62828;
            padding: 12px;
            font-weight: bold;
        }

        .reset-link {
            display: block;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            padding: 13px;
            margin-top: 20px;
            border: 2px solid #e5b54d;
        }

        .reset-link:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .reset-divider {
            border: none;
            border-top: 2px solid #e5b54d;
            margin: 25px 0;
        }

        @media (max-width: 600px) {

            .reset-container {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

    <section id="content">

        <div class="reset-container">

            <h2>Reset Password</h2>

            <p>
                <?php if (!$verified): ?>
                    Verify your security answer to continue.
                <?php else: ?>
                    Enter your new password below.
                <?php endif; ?>
            </p>

            <?php if ($message !== ""): ?>

                <p class="reset-error">
                    <?php echo htmlspecialchars($message); ?>
                </p>

            <?php endif; ?>

            <?php if (!$verified): ?>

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

            <?php else: ?>

                <hr class="reset-divider">

                <form action="reset_password.php" method="POST">

                    <label for="new_password">
                        New Password:
                    </label>

                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <label for="confirm_password">
                        Confirm New Password:
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <button type="submit">
                        Change Password
                    </button>

                </form>

            <?php endif; ?>

            <a href="login.html" class="reset-link">
                Back to Login
            </a>

        </div>

    </section>

</body>

</html>

