
<?php

require_once "auth.php";
require_once "db.php";

// Display admin action messages
function adminActionResponse($conn, $title, $message, $type, $links = []) {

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

// Admin permission check
if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {

    http_response_code(403);

    adminActionResponse(
        $conn,
        "Access Denied",
        "You do not have permission to perform this action.",
        "error",
        [
            ["label" => "Back to Home", "url" => "index.php"]
        ]
    );
}

// Accept POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    adminActionResponse(
        $conn,
        "Invalid Request",
        "Please use the admin dashboard to perform this action.",
        "error",
        [
            ["label" => "Admin Dashboard", "url" => "admin.php"]
        ]
    );
}

// Get booking information
$bookingID = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);
$action = $_POST["action"] ?? "";

// Validate information
if (!$bookingID || !in_array($action, ["approve", "reject"], true)) {

    adminActionResponse(
        $conn,
        "Invalid Information",
        "The booking information is invalid.",
        "error",
        [
            ["label" => "Admin Dashboard", "url" => "admin.php"]
        ]
    );
}

// Approve or reject only pending requests
if ($action === "approve") {

    $sql = "UPDATE bookings
            SET approval_status = 'Approved',
                status = 'Booked'
            WHERE booking_id = ?
            AND approval_status = 'Pending'
            AND status = 'Pending'";

} else {

    $sql = "UPDATE bookings
            SET approval_status = 'Rejected',
                status = 'Rejected'
            WHERE booking_id = ?
            AND approval_status = 'Pending'
            AND status = 'Pending'";
}

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    adminActionResponse(
        $conn,
        "Database Error",
        "Unable to process the request. Please try again later.",
        "error",
        [
            ["label" => "Admin Dashboard", "url" => "admin.php"]
        ]
    );
}

mysqli_stmt_bind_param($stmt, "i", $bookingID);
mysqli_stmt_execute($stmt);

$affectedRows = mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);

if ($affectedRows > 0) {

    if ($action === "approve") {

        adminActionResponse(
            $conn,
            "Booking Approved Successfully!",
            "The booking request has been approved.",
            "success",
            [
                ["label" => "Admin Dashboard", "url" => "admin.php"],
                ["label" => "Home", "url" => "index.php"]
            ]
        );

    } else {

        adminActionResponse(
            $conn,
            "Booking Rejected Successfully!",
            "The booking request has been rejected.",
            "success",
            [
                ["label" => "Admin Dashboard", "url" => "admin.php"],
                ["label" => "Home", "url" => "index.php"]
            ]
        );
    }

} else {

    adminActionResponse(
        $conn,
        "Request Not Found",
        "No pending request was found for this booking. It may have already been processed.",
        "error",
        [
            ["label" => "Admin Dashboard", "url" => "admin.php"]
        ]
    );
}

?>
