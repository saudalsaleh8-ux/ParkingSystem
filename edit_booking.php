
<?php

require_once "auth.php";
require_once "db.php";

// Display messages using the shared response page
function editBookingResponse($conn, $title, $message, $type, $links = []) {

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

// Admin access only
if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {

    http_response_code(403);

    editBookingResponse(
        $conn,
        "Access Denied",
        "Only administrators can edit bookings.",
        "error",
        [
            ["label" => "Back to Home", "url" => "index.php"]
        ]
    );
}

// Validate booking ID
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {

    editBookingResponse(
        $conn,
        "Invalid Booking ID",
        "Please provide a valid booking ID.",
        "error",
        [
            ["label" => "Admin Dashboard", "url" => "admin.php"]
        ]
    );
}

// Get booking details
$sql = "SELECT * FROM bookings WHERE booking_id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    editBookingResponse(
        $conn,
        "Database Error",
        "Unable to retrieve booking information.",
        "error"
    );
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$booking) {

    editBookingResponse(
        $conn,
        "Booking Not Found",
        "The requested booking does not exist.",
        "error",
        [
            ["label" => "Admin Dashboard", "url" => "admin.php"]
        ]
    );
}

$message = "";

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Update booking
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $parkingID = trim($_POST["parkingID"] ?? "");
    $date = trim($_POST["date"] ?? "");
    $csrfToken = $_POST["csrf_token"] ?? "";

    // Verify CSRF token
    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION["csrf_token"], $csrfToken)
    ) {

        editBookingResponse(
            $conn,
            "Invalid Request",
            "Your request could not be verified. Please try again.",
            "error",
            [
                ["label" => "Admin Dashboard", "url" => "admin.php"]
            ]
        );
    }

    if (
        $name === "" ||
        $email === "" ||
        $phone === "" ||
        $parkingID === "" ||
        $date === ""
    ) {

        $message = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } elseif (!preg_match("/^[0-9]{10}$/", $phone)) {

        $message = "Phone number must contain exactly 10 digits.";

    } elseif (!preg_match("/^F[1-5]-P[0-9]{3}$/", $parkingID)) {

        $message = "Invalid Parking ID.";

    } elseif (
        (int)substr($parkingID, -3) < 1 ||
        (int)substr($parkingID, -3) > 100
    ) {

        $message = "Invalid parking space number.";

    } else {

        // Validate date format
        $dateObject = DateTime::createFromFormat("!Y-m-d", $date);

        if (
            !$dateObject ||
            $dateObject->format("Y-m-d") !== $date
        ) {

            $message = "Invalid booking date.";

        } elseif ($date < date("Y-m-d")) {

            $message = "Booking date cannot be in the past.";

        } else {

            // Check special parking requirements
            $parkingNumber = (int)substr($parkingID, -3);

            if (
                $parkingNumber >= 81 &&
                (
                    empty($booking["disability_card_number"]) ||
                    empty($booking["disability_card_image"])
                )
            ) {

                $message = "This parking space requires a disability card.";

            } else {

                // Check for another active booking
                $checkSql = "SELECT booking_id
                             FROM bookings
                             WHERE parking_id = ?
                             AND booking_date = ?
                             AND status IN ('Booked', 'Pending')
                             AND booking_id != ?
                             LIMIT 1";

                $checkStmt = mysqli_prepare($conn, $checkSql);

                if (!$checkStmt) {

                    $message = "Unable to check parking availability.";

                } else {

                    mysqli_stmt_bind_param(
                        $checkStmt,
                        "ssi",
                        $parkingID,
                        $date,
                        $id
                    );

                    mysqli_stmt_execute($checkStmt);

                    $checkResult = mysqli_stmt_get_result($checkStmt);
                    $conflict = mysqli_fetch_assoc($checkResult);

                    mysqli_stmt_close($checkStmt);

                    if ($conflict) {

                        $message = "This parking space is already booked on this date.";

                    } else {

                        // Update booking information
                        $updateSql = "UPDATE bookings
                                      SET name = ?,
                                          email = ?,
                                          phone = ?,
                                          parking_id = ?,
                                          booking_date = ?
                                      WHERE booking_id = ?";

                        $updateStmt = mysqli_prepare($conn, $updateSql);

                        if (!$updateStmt) {

                            $message = "Unable to prepare the booking update.";

                        } else {

                            mysqli_stmt_bind_param(
                                $updateStmt,
                                "sssssi",
                                $name,
                                $email,
                                $phone,
                                $parkingID,
                                $date,
                                $id
                            );

                            if (mysqli_stmt_execute($updateStmt)) {

                                mysqli_stmt_close($updateStmt);

                                editBookingResponse(
                                    $conn,
                                    "Booking Updated Successfully!",
                                    "The booking information has been updated successfully.",
                                    "success",
                                    [
                                        ["label" => "Admin Dashboard", "url" => "admin.php"],
                                        ["label" => "Home", "url" => "index.php"]
                                    ]
                                );

                            } else {

                                $message = "Update failed. Please try again.";

                                mysqli_stmt_close($updateStmt);
                            }
                        }
                    }
                }
            }
        }
    }

    // Update displayed values after POST
    $booking["name"] = $name;
    $booking["email"] = $email;
    $booking["phone"] = $phone;
    $booking["parking_id"] = $parkingID;
    $booking["booking_date"] = $date;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Booking</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .edit-container {
            background-color: white;
            width: 500px;
            max-width: 95%;
            padding: 35px;
            margin: 50px auto;
            border: 3px solid #e5b54d;
            box-sizing: border-box;
            text-align: left;
        }

        .edit-container h1 {
            color: #17232b;
            text-align: center;
            margin-top: 0;
        }

        .edit-container p {
            color: #17232b;
        }

        .edit-container label {
            display: block;
            color: #17232b;
            margin: 12px 0 5px;
        }

        .edit-container input {
            width: 100%;
            padding: 10px;
            margin: 5px 0 12px;
            box-sizing: border-box;
            font-size: 16px;
        }

        .edit-container button {
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            background-color: #17232b;
            color: white;
            border: 2px solid #e5b54d;
            font-size: 16px;
            cursor: pointer;
        }

        .edit-container button:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .edit-error {
            background-color: #ffe8e8;
            color: #d32f2f;
            padding: 12px;
            border: 1px solid #d32f2f;
            font-weight: bold;
            text-align: center;
        }

        .edit-container .back-home {
            display: block;
            text-align: center;
            margin: 20px 0 0;
        }

    </style>

</head>

<body>

    <div class="edit-container">

        <h1>Edit Booking</h1>

        <p>
            Booking ID:
            <strong><?php echo (int)$booking["booking_id"]; ?></strong>
        </p>

        <?php if ($message !== "") { ?>

            <div class="edit-error">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>

        <form method="POST"
              action="edit_booking.php?id=<?php echo (int)$id; ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <label>Name:</label>

            <input type="text"
                   name="name"
                   value="<?php echo htmlspecialchars($booking["name"]); ?>"
                   required>

            <label>Email:</label>

            <input type="email"
                   name="email"
                   value="<?php echo htmlspecialchars($booking["email"]); ?>"
                   required>

            <label>Phone:</label>

            <input type="tel"
                   name="phone"
                   value="<?php echo htmlspecialchars($booking["phone"]); ?>"
                   pattern="[0-9]{10}"
                   required>

            <label>Parking ID:</label>

            <input type="text"
                   name="parkingID"
                   value="<?php echo htmlspecialchars($booking["parking_id"]); ?>"
                   placeholder="Example: F1-P001"
                   required>

            <label>Booking Date:</label>

            <input type="date"
                   name="date"
                   min="<?php echo date("Y-m-d"); ?>"
                   value="<?php echo htmlspecialchars($booking["booking_date"]); ?>"
                   required>

            <button type="submit">Save Changes</button>

        </form>

        <a href="admin.php" class="back-home">
            Back to Admin Dashboard
        </a>

    </div>

</body>
</html>

<?php
mysqli_close($conn);
?>
