
<?php

require_once "auth.php";
require_once "db.php";

// Display messages using the shared response page
function deleteAccountResponse($conn, $title, $message, $type, $links = []) {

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

$user_id = $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $password = $_POST["password"] ?? "";

    // Verify current password
    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {

        deleteAccountResponse(
            $conn,
            "Database Error",
            "Unable to verify your account. Please try again.",
            "error",
            [
                ["label" => "Try Again", "url" => "delete_account.php"]
            ]
        );
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$user || !password_verify($password, $user["password"])) {

        deleteAccountResponse(
            $conn,
            "Incorrect Password",
            "Incorrect password. Your account was not deleted.",
            "error",
            [
                ["label" => "Try Again", "url" => "delete_account.php"],
                ["label" => "My Profile", "url" => "profile.php"]
            ]
        );

    } else {

        mysqli_begin_transaction($conn);

        try {

            // Cancel all active bookings belonging to this user
            $cancelSql = "UPDATE bookings
                          SET status = 'Cancelled'
                          WHERE user_id = ?
                          AND status IN ('Booked', 'Pending')";

            $cancelStmt = mysqli_prepare($conn, $cancelSql);

            if (!$cancelStmt) {
                throw new Exception("Could not prepare booking cancellation.");
            }

            mysqli_stmt_bind_param($cancelStmt, "i", $user_id);

            if (!mysqli_stmt_execute($cancelStmt)) {
                mysqli_stmt_close($cancelStmt);
                throw new Exception("Could not cancel bookings.");
            }

            mysqli_stmt_close($cancelStmt);

            // Delete account; booking records remain with user_id = NULL
            $deleteSql = "DELETE FROM users WHERE id = ?";
            $deleteStmt = mysqli_prepare($conn, $deleteSql);

            if (!$deleteStmt) {
                throw new Exception("Could not prepare account deletion.");
            }

            mysqli_stmt_bind_param($deleteStmt, "i", $user_id);

            if (!mysqli_stmt_execute($deleteStmt)) {
                mysqli_stmt_close($deleteStmt);
                throw new Exception("Could not delete account.");
            }

            if (mysqli_stmt_affected_rows($deleteStmt) !== 1) {
                mysqli_stmt_close($deleteStmt);
                throw new Exception("Account was not deleted.");
            }

            mysqli_stmt_close($deleteStmt);

            // Confirm both operations
            mysqli_commit($conn);

            // End user session
            $_SESSION = [];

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

            session_destroy();

            // Show success message
            deleteAccountResponse(
                $conn,
                "Account Deleted Successfully",
                "Your account has been deleted and all active bookings have been cancelled. Your booking records remain preserved in the system.",
                "success",
                [
                    ["label" => "Login", "url" => "login.html"],
                    ["label" => "Back to Home", "url" => "index.php"]
                ]
            );

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            deleteAccountResponse(
                $conn,
                "Delete Failed",
                "An error occurred while deleting your account. No changes were saved. Please try again.",
                "error",
                [
                    ["label" => "Try Again", "url" => "delete_account.php"],
                    ["label" => "My Profile", "url" => "profile.php"]
                ]
            );
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delete Account - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .delete-container {
            background-color: white;
            width: 550px;
            max-width: 95%;
            padding: 35px;
            margin: 50px auto;
            border: 3px solid #e5b54d;
            box-sizing: border-box;
            text-align: center;
        }

        .delete-container h2 {
            color: #17232b;
            font-size: 30px;
            margin-top: 0;
        }

        .delete-container p {
            color: #17232b;
            font-size: 17px;
            line-height: 1.7;
        }

        .warning-box {
            background-color: #fff3f3;
            border-left: 4px solid #c62828;
            padding: 15px;
            margin: 20px 0;
        }

        .warning-box p {
            color: #a31515;
            margin: 5px 0;
            font-size: 15px;
        }

        .delete-container label {
            display: block;
            color: #17232b;
            font-weight: bold;
            margin-top: 20px;
            text-align: left;
        }

        .delete-container input {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            box-sizing: border-box;
            font-size: 16px;
            border: 1px solid #aaa;
        }

        .delete-container input:focus {
            outline: 2px solid #e5b54d;
        }

        .delete-button {
            width: 100%;
            padding: 13px;
            margin-top: 25px;
            background-color: #c62828;
            color: white;
            border: 2px solid #a31515;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
        }

        .delete-button:hover {
            background-color: #a31515;
        }

        .cancel-button {
            display: block;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            padding: 13px;
            margin-top: 15px;
            border: 2px solid #e5b54d;
        }

        .cancel-button:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        @media (max-width: 600px) {

            .delete-container {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

    <section id="content">

        <div class="delete-container">

            <h2>Delete Account</h2>

            <p>
                Are you sure you want to delete your account?
            </p>

            <div class="warning-box">

                <p>
                    All active bookings will be cancelled.
                </p>

                <p>
                    Your booking records will remain preserved in the system.
                </p>

                <p>
                    This action cannot be undone.
                </p>

            </div>

            <form method="POST" action="delete_account.php">

                <label for="password">
                    Enter your current password:
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >

                <button
                    type="submit"
                    class="delete-button"
                    onclick="return confirm('Are you sure you want to delete your account and cancel all active bookings?');"
                >
                    Delete My Account
                </button>

            </form>

            <a href="update_profile.php" class="cancel-button">
                Cancel
            </a>

        </div>

    </section>

</body>

</html>

<?php
mysqli_close($conn);
?>

