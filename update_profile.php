
<?php

require_once "auth.php";
require_once "db.php";

// Display update messages using the shared response page
function updateProfileResponse($conn, $title, $message, $type, $links = []) {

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

// Get current user information
$sql = "SELECT id, name, email, phone, password
        FROM users
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    updateProfileResponse(
        $conn,
        "Database Error",
        "Unable to retrieve your account information.",
        "error"
    );
}

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {

    updateProfileResponse(
        $conn,
        "User Not Found",
        "Your account could not be found.",
        "error",
        [
            ["label" => "Login", "url" => "login.html"],
            ["label" => "Home", "url" => "index.php"]
        ]
    );
}

// Accept POST requests only for updates
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";

    // Validate required fields
    if ($name === "" || $email === "" || $phone === "") {

        updateProfileResponse(
            $conn,
            "Update Failed",
            "Please fill in all required fields.",
            "error",
            [
                ["label" => "Try Again", "url" => "update_profile.php"],
                ["label" => "My Profile", "url" => "profile.php"]
            ]
        );
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        updateProfileResponse(
            $conn,
            "Invalid Email",
            "Please enter a valid email address.",
            "error",
            [
                ["label" => "Try Again", "url" => "update_profile.php"]
            ]
        );
    }

    // Check whether email belongs to another account
    $checkSql = "SELECT id
                 FROM users
                 WHERE email = ? AND id != ?";

    $checkStmt = mysqli_prepare($conn, $checkSql);

    if (!$checkStmt) {

        updateProfileResponse(
            $conn,
            "Database Error",
            "Unable to verify your email address.",
            "error"
        );
    }

    mysqli_stmt_bind_param($checkStmt, "si", $email, $user_id);
    mysqli_stmt_execute($checkStmt);

    $checkResult = mysqli_stmt_get_result($checkStmt);
    $emailExists = mysqli_num_rows($checkResult) > 0;

    mysqli_stmt_close($checkStmt);

    if ($emailExists) {

        updateProfileResponse(
            $conn,
            "Email Already Used",
            "This email is already used by another account.",
            "error",
            [
                ["label" => "Try Again", "url" => "update_profile.php"],
                ["label" => "My Profile", "url" => "profile.php"]
            ]
        );
    }

    // Change password if a new password was entered
    if ($newPassword !== "") {

        if (
            $currentPassword === "" ||
            !password_verify($currentPassword, $user["password"])
        ) {

            updateProfileResponse(
                $conn,
                "Password Verification Failed",
                "Current password is incorrect.",
                "error",
                [
                    ["label" => "Try Again", "url" => "update_profile.php"]
                ]
            );
        }

        if (strlen($newPassword) < 8) {

            updateProfileResponse(
                $conn,
                "Invalid New Password",
                "New password must be at least 8 characters.",
                "error",
                [
                    ["label" => "Try Again", "url" => "update_profile.php"]
                ]
            );
        }

        // Hash new password
        $hashedPassword = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $updateSql = "UPDATE users
                      SET name = ?, email = ?, phone = ?, password = ?
                      WHERE id = ?";

        $updateStmt = mysqli_prepare($conn, $updateSql);

        if (!$updateStmt) {

            updateProfileResponse(
                $conn,
                "Update Error",
                "Unable to prepare your profile update.",
                "error"
            );
        }

        mysqli_stmt_bind_param(
            $updateStmt,
            "ssssi",
            $name,
            $email,
            $phone,
            $hashedPassword,
            $user_id
        );

    } else {

        // Update profile without changing password
        $updateSql = "UPDATE users
                      SET name = ?, email = ?, phone = ?
                      WHERE id = ?";

        $updateStmt = mysqli_prepare($conn, $updateSql);

        if (!$updateStmt) {

            updateProfileResponse(
                $conn,
                "Update Error",
                "Unable to prepare your profile update.",
                "error"
            );
        }

        mysqli_stmt_bind_param(
            $updateStmt,
            "sssi",
            $name,
            $email,
            $phone,
            $user_id
        );
    }

    // Execute update
    if (mysqli_stmt_execute($updateStmt)) {

        mysqli_stmt_close($updateStmt);

        // Update session information
        $_SESSION["user_name"] = $name;
        $_SESSION["user_email"] = $email;

        updateProfileResponse(
            $conn,
            "Profile Updated Successfully!",
            "Your account information has been updated successfully.",
            "success",
            [
                ["label" => "My Profile", "url" => "profile.php"],
                ["label" => "Back to Home", "url" => "index.php"]
            ]
        );

    } else {

        mysqli_stmt_close($updateStmt);

        updateProfileResponse(
            $conn,
            "Update Failed",
            "An error occurred while updating your profile. Please try again.",
            "error",
            [
                ["label" => "Try Again", "url" => "update_profile.php"],
                ["label" => "My Profile", "url" => "profile.php"]
            ]
        );
    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Update Profile - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .update-container {
            background-color: white;
            width: 550px;
            max-width: 95%;
            padding: 35px;
            margin: 40px auto;
            border: 3px solid #e5b54d;
            box-sizing: border-box;
            text-align: left;
        }

        .update-container h2,
        .update-container h3 {
            color: #17232b;
            text-align: center;
        }

        .update-container h2 {
            font-size: 30px;
            margin-top: 0;
        }

        .update-container h3 {
            font-size: 21px;
            margin-top: 25px;
        }

        .update-container p {
            color: #555;
            text-align: center;
        }

        .update-container label {
            display: block;
            color: #17232b;
            font-weight: bold;
            margin-top: 17px;
        }

        .update-container input {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            box-sizing: border-box;
            font-size: 16px;
            border: 1px solid #aaa;
        }

        .update-container input:focus {
            outline: 2px solid #e5b54d;
        }

        .update-container button {
            width: 100%;
            padding: 13px;
            margin-top: 25px;
            background-color: #17232b;
            color: white;
            border: 2px solid #e5b54d;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
        }

        .update-container button:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .update-divider {
            border: none;
            border-top: 2px solid #e5b54d;
            margin: 28px 0;
        }

        .delete-account {
            display: block;
            text-align: center;
            margin-top: 20px;
            padding: 13px;
            background-color: #c62828;
            color: white;
            text-decoration: none;
            border: 2px solid #a31515;
        }

        .delete-account:hover {
            background-color: #a31515;
        }

        .update-navigation {
            text-align: center;
            margin-top: 20px;
        }

        .update-navigation a {
            display: block;
            text-align: center;
            margin: 12px 0;
            padding: 12px;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            border: 2px solid #e5b54d;
        }

        .update-navigation a:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        @media (max-width: 600px) {

            .update-container {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

    <section id="content">

        <div class="update-container">

            <h2>Update Profile</h2>

            <p>
                Update your personal account information.
            </p>

            <form method="POST" action="update_profile.php">

                <label for="name">Name:</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?php echo htmlspecialchars($user["name"]); ?>"
                    required
                >

                <label for="email">Email:</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($user["email"]); ?>"
                    required
                >

                <label for="phone">Phone:</label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?php echo htmlspecialchars($user["phone"]); ?>"
                    required
                >

                <hr class="update-divider">

                <h3>Change Password (Optional)</h3>

                <label for="current_password">
                    Current Password:
                </label>

                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                >

                <label for="new_password">
                    New Password:
                </label>

                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    minlength="8"
                    autocomplete="new-password"
                >

                <button type="submit">
                    Save Changes
                </button>

            </form>

            <a
                href="delete_account.php"
                class="delete-account"
                onclick="return confirm('Are you sure you want to delete your account?');"
            >
                Delete Account
            </a>

            <div class="update-navigation">

                <a href="profile.php">
                    My Profile
                </a>

                <a href="index.php">
                    Back Home
                </a>

            </div>

        </div>

    </section>

</body>

</html>

<?php
mysqli_close($conn);
?>
