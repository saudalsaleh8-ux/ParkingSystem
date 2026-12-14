
<?php

require_once "auth.php";
require_once "db.php";

$user_id = $_SESSION["user_id"];

// Display errors using the shared response page
function profileResponse($conn, $title, $message, $type, $links = []) {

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

// Get user information
$sql = "SELECT id, name, email, phone
        FROM users
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    profileResponse(
        $conn,
        "Database Error",
        "Unable to retrieve your profile information.",
        "error",
        [
            ["label" => "Back Home", "url" => "index.php"]
        ]
    );
}

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {

    profileResponse(
        $conn,
        "User Not Found",
        "Your account information could not be found.",
        "error",
        [
            ["label" => "Back Home", "url" => "index.php"]
        ]
    );
}

// Get user's bookings
$bookingSql = "SELECT booking_id, parking_id, booking_date,
                      booking_start, booking_end,
                      status, approval_status
               FROM bookings
               WHERE user_id = ?
               ORDER BY booking_id DESC";

$bookingStmt = mysqli_prepare($conn, $bookingSql);

if (!$bookingStmt) {

    profileResponse(
        $conn,
        "Database Error",
        "Unable to retrieve your bookings.",
        "error",
        [
            ["label" => "Back Home", "url" => "index.php"]
        ]
    );
}

mysqli_stmt_bind_param($bookingStmt, "i", $user_id);
mysqli_stmt_execute($bookingStmt);

$bookingResult = mysqli_stmt_get_result($bookingStmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .profile-container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 25px;
            box-sizing: border-box;
        }

        .profile-container > h2 {
            color: white;
            font-size: 32px;
            margin-bottom: 25px;
        }

        .profile-card {
            background-color: white;
            max-width: 650px;
            margin: 0 auto;
            padding: 30px;
            border: 3px solid #e5b54d;
            box-sizing: border-box;
            text-align: left;
        }

        .profile-card h2,
        .bookings-card h2 {
            color: #17232b;
            text-align: center;
            margin-top: 0;
            font-size: 28px;
        }

        .profile-info {
            background-color: #f3f3f3;
            padding: 15px;
            margin: 12px 0;
            border-left: 4px solid #e5b54d;
            color: #17232b;
            font-size: 17px;
            overflow-wrap: anywhere;
        }

        .profile-info strong {
            color: #17232b;
        }

        .profile-buttons {
            text-align: center;
            margin-top: 25px;
        }

        .profile-buttons a {
            display: inline-block;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            margin: 8px;
            border: 2px solid #e5b54d;
            box-sizing: border-box;
        }

        .profile-buttons a:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .bookings-card {
            background-color: white;
            margin: 35px auto;
            padding: 25px;
            border: 3px solid #e5b54d;
            box-sizing: border-box;
        }

        .bookings-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .bookings-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
            margin: 20px auto;
            background-color: white;
        }

        .bookings-table th {
            background-color: #17232b;
            color: #e5b54d;
            border: 1px solid #ccc;
            padding: 13px 10px;
            white-space: nowrap;
        }

        .bookings-table td {
            color: #222;
            border: 1px solid #ccc;
            padding: 12px 10px;
            text-align: center;
            white-space: nowrap;
        }

        .bookings-table tr:nth-child(even) {
            background-color: #f3f3f3;
        }

        .status-booked,
        .status-approved {
            color: #16803c !important;
            font-weight: bold;
        }

        .status-pending {
            color: #c47b00 !important;
            font-weight: bold;
        }

        .status-rejected,
        .status-cancelled {
            color: #c62828 !important;
            font-weight: bold;
        }

        .status-default {
            color: #17232b !important;
            font-weight: bold;
        }

        .approval-status {
            font-weight: bold;
        }

        .empty-bookings {
            color: #17232b !important;
            text-align: center;
            padding: 25px;
            font-size: 17px;
        }

        @media (max-width: 600px) {

            .profile-container {
                padding: 12px;
            }

            .profile-card,
            .bookings-card {
                padding: 18px;
            }

            .profile-buttons a {
                display: block;
                margin: 12px 0;
            }

        }

    </style>

</head>

<body>

    <section id="content">

        <h1>My Profile</h1>

        <div class="profile-container">

            <!-- User Information -->

            <div class="profile-card">

                <h2>Account Information</h2>

                <div class="profile-info">
                    <strong>User ID:</strong>
                    <?php echo htmlspecialchars((string)$user["id"]); ?>
                </div>

                <div class="profile-info">
                    <strong>Name:</strong>
                    <?php echo htmlspecialchars($user["name"]); ?>
                </div>

                <div class="profile-info">
                    <strong>Email:</strong>
                    <?php echo htmlspecialchars($user["email"]); ?>
                </div>

                <div class="profile-info">
                    <strong>Phone:</strong>
                    <?php echo htmlspecialchars($user["phone"]); ?>
                </div>

                <div class="profile-buttons">

                    <a href="update_profile.php">
                        Update Profile
                    </a>

                    <a href="index.php">
                        Back Home
                    </a>

                    <a href="logout.php">
                        Logout
                    </a>

                </div>

            </div>

            <!-- User Bookings -->

            <div class="bookings-card">

                <h2>My Bookings</h2>

                <div class="bookings-table-wrapper">

                    <table class="bookings-table">

                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Parking ID</th>
                                <th>Booking Date</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Booking Status</th>
                                <th>Approval Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($bookingResult) > 0) { ?>

                                <?php while ($booking = mysqli_fetch_assoc($bookingResult)) { ?>

                                    <?php

                                    $allowedStatuses = [
                                        "booked",
                                        "approved",
                                        "pending",
                                        "rejected",
                                        "cancelled"
                                    ];

                                    $statusValue = strtolower(trim($booking["status"]));

                                    $statusClass = in_array($statusValue, $allowedStatuses, true)
                                        ? "status-" . $statusValue
                                        : "status-default";

                                    ?>

                                    <tr>

                                        <td>
                                            <?php echo htmlspecialchars((string)$booking["booking_id"]); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($booking["parking_id"]); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($booking["booking_date"]); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars(substr($booking["booking_start"], 0, 5)); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars(substr($booking["booking_end"], 0, 5)); ?>
                                        </td>

                                        <td class="<?php echo $statusClass; ?>">
                                            <?php echo htmlspecialchars($booking["status"]); ?>
                                        </td>

                                        <td class="approval-status">
                                            <?php echo htmlspecialchars($booking["approval_status"]); ?>
                                        </td>

                                    </tr>

                                <?php } ?>

                            <?php } else { ?>

                                <tr>
                                    <td colspan="7" class="empty-bookings">
                                        You have no bookings yet.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </section>

</body>

</html>

<?php

mysqli_stmt_close($bookingStmt);
mysqli_close($conn);

?>

