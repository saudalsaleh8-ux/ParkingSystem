
<?php

require_once "auth.php";
require_once "db.php";

// Display cancellation messages using the shared response page
function cancelResponse($conn, $title, $message, $type, $links = []) {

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

// Accept POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: cancel.html");
    exit();
}

$user_id = $_SESSION["user_id"];

$parkingID = trim($_POST["parkingID"] ?? "");
$email = trim($_POST["email"] ?? "");
$date = trim($_POST["date"] ?? "");
$bookingStartInput = trim($_POST["bookingStart"] ?? "");

// Validate required fields
if (
    empty($parkingID) ||
    empty($email) ||
    empty($date) ||
    empty($bookingStartInput)
) {

    cancelResponse(
        $conn,
        "Cancellation Failed",
        "Please fill in all required fields.",
        "error",
        [
            ["label" => "Try Again", "url" => "cancel.html"],
            ["label" => "My Profile", "url" => "profile.php"]
        ]
    );
}

// Validate parking ID
if (!preg_match('/^F[1-5]-P(0[0-9]{2}|100)$/', $parkingID)) {

    cancelResponse(
        $conn,
        "Invalid Parking ID",
        "Please enter a valid parking ID.",
        "error",
        [
            ["label" => "Try Again", "url" => "cancel.html"]
        ]
    );
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    cancelResponse(
        $conn,
        "Invalid Email",
        "Please enter a valid email address.",
        "error",
        [
            ["label" => "Try Again", "url" => "cancel.html"]
        ]
    );
}

// Validate date
$bookingDate = DateTime::createFromFormat("!Y-m-d", $date);

if (!$bookingDate || $bookingDate->format("Y-m-d") !== $date) {

    cancelResponse(
        $conn,
        "Invalid Booking Date",
        "Please enter a valid booking date.",
        "error"
    );
}

// Validate start time
$startTimeObject = DateTime::createFromFormat("!H:i", $bookingStartInput);

if (
    !$startTimeObject ||
    $startTimeObject->format("H:i") !== $bookingStartInput
) {

    cancelResponse(
        $conn,
        "Invalid Start Time",
        "Please enter a valid booking start time.",
        "error"
    );
}

$bookingStart = $bookingStartInput . ":00";

// Cancel the exact booking belonging to the logged-in user
$sql = "UPDATE bookings
        SET status = 'Cancelled'
        WHERE parking_id = ?
        AND user_id = ?
        AND email = ?
        AND booking_date = ?
        AND booking_start = ?
        AND status = 'Booked'";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    cancelResponse(
        $conn,
        "Cancellation Error",
        "Something went wrong. Please try again later.",
        "error"
    );
}

mysqli_stmt_bind_param(
    $stmt,
    "sisss",
    $parkingID,
    $user_id,
    $email,
    $date,
    $bookingStart
);

if (mysqli_stmt_execute($stmt)) {

    $affectedRows = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if ($affectedRows > 0) {

        cancelResponse(
            $conn,
            "Booking Cancelled Successfully!",
            "Your selected booking has been cancelled. Parking ID: "
            . $parkingID
            . " | Date: "
            . $date
            . " | Start Time: "
            . $bookingStartInput,
            "success",
            [
                ["label" => "My Profile", "url" => "profile.php"],
                ["label" => "Cancel Another Booking", "url" => "cancel.html"],
                ["label" => "Home", "url" => "index.php"]
            ]
        );

    } else {

        cancelResponse(
            $conn,
            "Cancellation Failed",
            "No matching active booking was found. Please check the parking ID, email, date and start time.",
            "error",
            [
                ["label" => "Try Again", "url" => "cancel.html"],
                ["label" => "My Profile", "url" => "profile.php"]
            ]
        );
    }

} else {

    mysqli_stmt_close($stmt);

    cancelResponse(
        $conn,
        "Cancellation Error",
        "Unable to cancel your booking. Please try again later.",
        "error",
        [
            ["label" => "Try Again", "url" => "cancel.html"],
            ["label" => "My Profile", "url" => "profile.php"]
        ]
    );
}

?>
