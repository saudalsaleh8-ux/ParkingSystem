
<?php

require_once "auth.php";
require_once "db.php";

// Display all booking messages using the shared response page
function bookingResponse($conn, $title, $message, $type, $links = [], $imagePath = null) {

    // Delete uploaded image if the booking failed
    if ($imagePath !== null) {
        $fullPath = __DIR__ . "/private_uploads/" . $imagePath;

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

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

    bookingResponse(
        $conn,
        "Invalid Request",
        "Please use the booking form to submit your booking.",
        "error",
        [
            ["label" => "Booking Page", "url" => "booking_form.php"],
            ["label" => "Home", "url" => "index.php"]
        ]
    );
}

$user_id = $_SESSION["user_id"];

// Get logged-in user's information
$userSql = "SELECT NAME AS user_name, email, phone
            FROM users
            WHERE id = ?";

$userStmt = mysqli_prepare($conn, $userSql);

if (!$userStmt) {

    bookingResponse(
        $conn,
        "Booking Error",
        "Unable to retrieve your account information.",
        "error"
    );
}

mysqli_stmt_bind_param($userStmt, "i", $user_id);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

mysqli_stmt_close($userStmt);

if (!$user) {

    bookingResponse(
        $conn,
        "Account Not Found",
        "Your user account could not be found.",
        "error",
        [
            ["label" => "Login", "url" => "login.html"],
            ["label" => "Home", "url" => "index.php"]
        ]
    );
}

// Use account information
$name = $user["user_name"];
$email = $user["email"];
$phone = $user["phone"];

$parkingID = trim($_POST["parkingID"] ?? "");
$date = trim($_POST["date"] ?? "");
$disabilityCard = trim($_POST["disabilityCard"] ?? "");
$bookingStartInput = trim($_POST["bookingStart"] ?? "");

// Validate required fields
if (empty($parkingID) || empty($date) || empty($bookingStartInput)) {

    bookingResponse(
        $conn,
        "Booking Failed",
        "Please select a parking space, date and start time.",
        "error",
        [
            ["label" => "Try Again", "url" => "booking_form.php"]
        ]
    );
}

// Validate parking ID
if (!preg_match('/^F[1-5]-P(0[0-9]{2}|100)$/', $parkingID)) {

    bookingResponse(
        $conn,
        "Invalid Parking ID",
        "Please select a valid parking space.",
        "error",
        [
            ["label" => "View Parking", "url" => "parking.php"]
        ]
    );
}

// Validate booking date
$bookingDate = DateTime::createFromFormat("!Y-m-d", $date);

if (!$bookingDate || $bookingDate->format("Y-m-d") !== $date) {

    bookingResponse(
        $conn,
        "Invalid Date",
        "Please enter a valid booking date.",
        "error"
    );
}

// Prevent past dates
$today = date("Y-m-d");

if ($date < $today) {

    bookingResponse(
        $conn,
        "Invalid Booking Date",
        "You cannot book a parking space for a past date.",
        "error",
        [
            ["label" => "Try Again", "url" => "booking_form.php"]
        ]
    );
}

// Validate start time
$startTimeObject = DateTime::createFromFormat("!H:i", $bookingStartInput);

if (
    !$startTimeObject ||
    $startTimeObject->format("H:i") !== $bookingStartInput
) {

    bookingResponse(
        $conn,
        "Invalid Start Time",
        "Please enter a valid booking start time.",
        "error"
    );
}

// Last allowed start time is 20:59
if ($bookingStartInput < "00:00" || $bookingStartInput > "20:59") {

    bookingResponse(
        $conn,
        "Invalid Start Time",
        "Start time must be between 00:00 and 20:59.",
        "error"
    );
}

// Calculate end time after 3 hours
$endTimeObject = clone $startTimeObject;
$endTimeObject->modify("+3 hours");

$bookingStart = $startTimeObject->format("H:i:s");
$bookingEnd = $endTimeObject->format("H:i:s");

// Identify special parking spaces
$parkingNumber = (int) substr($parkingID, -3);
$isSpecial = ($parkingNumber >= 81);

// Validate disability card number
if ($isSpecial && empty($disabilityCard)) {

    bookingResponse(
        $conn,
        "Disability Card Required",
        "A disability card number is required for this parking space.",
        "error",
        [
            ["label" => "Try Again", "url" => "booking_form.php"]
        ]
    );
}

if (!$isSpecial) {
    $disabilityCard = null;
}

// Check time overlap
$checkSql = "SELECT booking_id
             FROM bookings
             WHERE parking_id = ?
             AND booking_date = ?
             AND status IN ('Booked', 'Pending')
             AND booking_start < ?
             AND booking_end > ?
             LIMIT 1";

$checkStmt = mysqli_prepare($conn, $checkSql);

if (!$checkStmt) {

    bookingResponse(
        $conn,
        "Booking Error",
        "Unable to check parking availability.",
        "error"
    );
}

mysqli_stmt_bind_param(
    $checkStmt,
    "ssss",
    $parkingID,
    $date,
    $bookingEnd,
    $bookingStart
);

mysqli_stmt_execute($checkStmt);
mysqli_stmt_store_result($checkStmt);

$hasConflict = mysqli_stmt_num_rows($checkStmt) > 0;

mysqli_stmt_close($checkStmt);

if ($hasConflict) {

    bookingResponse(
        $conn,
        "Parking Space Unavailable",
        "This parking space is already booked or pending during this time. Please choose another time.",
        "error",
        [
            ["label" => "View Parking", "url" => "parking.php"],
            ["label" => "Try Again", "url" => "booking_form.php"]
        ]
    );
}

// Prepare image upload
$imagePath = null;
$bookingStatus = "Booked";
$approvalStatus = "Not Required";

if ($isSpecial) {

    if (
        !isset($_FILES["cardImage"]) ||
        $_FILES["cardImage"]["error"] !== UPLOAD_ERR_OK
    ) {

        bookingResponse(
            $conn,
            "Image Required",
            "Please upload your disability card image.",
            "error"
        );
    }

    if ($_FILES["cardImage"]["size"] > 2 * 1024 * 1024) {

        bookingResponse(
            $conn,
            "Image Too Large",
            "Image size must not exceed 2 MB.",
            "error"
        );
    }

    $imageInfo = getimagesize($_FILES["cardImage"]["tmp_name"]);

    if ($imageInfo === false) {

        bookingResponse(
            $conn,
            "Invalid Image",
            "The uploaded file is not a valid image.",
            "error"
        );
    }

    $allowedTypes = [
        IMAGETYPE_JPEG => "jpg",
        IMAGETYPE_PNG => "png",
        IMAGETYPE_WEBP => "webp"
    ];

    $imageType = $imageInfo[2];

    if (!isset($allowedTypes[$imageType])) {

        bookingResponse(
            $conn,
            "Unsupported Image",
            "Only JPG, PNG and WEBP images are allowed.",
            "error"
        );
    }

    $fileName = bin2hex(random_bytes(16)) . "." . $allowedTypes[$imageType];

    $uploadDirectory = __DIR__ . "/private_uploads/";

    if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {

        bookingResponse(
            $conn,
            "Upload Error",
            "Upload folder is not available or writable.",
            "error"
        );
    }

    $destination = $uploadDirectory . $fileName;

    if (!move_uploaded_file($_FILES["cardImage"]["tmp_name"], $destination)) {

        bookingResponse(
            $conn,
            "Upload Failed",
            "Failed to save disability card image.",
            "error"
        );
    }

    $imagePath = $fileName;

    $bookingStatus = "Pending";
    $approvalStatus = "Pending";
}

// Save booking
$sql = "INSERT INTO bookings
        (user_id, name, email, phone, parking_id,
         booking_date, booking_start, booking_end,
         disability_card_number, disability_card_image,
         approval_status, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    bookingResponse(
        $conn,
        "Booking Error",
        "Unable to prepare your booking. Please try again.",
        "error",
        [],
        $imagePath
    );
}

mysqli_stmt_bind_param(
    $stmt,
    "isssssssssss",
    $user_id,
    $name,
    $email,
    $phone,
    $parkingID,
    $date,
    $bookingStart,
    $bookingEnd,
    $disabilityCard,
    $imagePath,
    $approvalStatus,
    $bookingStatus
);

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    $statusMessage = $isSpecial
        ? "Your disability card is waiting for admin review. Your booking status is Pending."
        : "Your parking booking is confirmed. Your booking status is Booked.";

    $message = "Name: " . $name .
               " | Parking ID: " . $parkingID .
               " | Date: " . $date .
               " | Start Time: " . substr($bookingStart, 0, 5) .
               " | End Time: " . substr($bookingEnd, 0, 5) .
               " | Duration: 3 Hours" .
               " | " . $statusMessage;

    bookingResponse(
        $conn,
        "Booking Request Submitted!",
        $message,
        "success",
        [
            ["label" => "My Profile", "url" => "profile.php"],
            ["label" => "View Parking", "url" => "parking.php"],
            ["label" => "Home", "url" => "index.php"]
        ]
    );

} else {

    mysqli_stmt_close($stmt);

    bookingResponse(
        $conn,
        "Booking Failed",
        "Your booking could not be saved. Please try again.",
        "error",
        [
            ["label" => "Try Again", "url" => "booking_form.php"]
        ],
        $imagePath
    );
}

?>


