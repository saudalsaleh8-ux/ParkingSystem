
<?php

require_once "auth.php";
require_once "db.php";

// Admin access protection
if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {

    http_response_code(403);

    $responseTitle = "Access Denied";
    $responseMessage = "You do not have permission to access the Admin Dashboard.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back Home", "url" => "index.php"]
    ];

    mysqli_close($conn);
    require "response.php";
    exit();
}

// Get all bookings
$sql = "SELECT
    booking_id,
    user_id,
    NAME AS booking_name,
    email,
    phone,
    parking_id,
    booking_date,
    booking_start,
    booking_end,
    STATUS AS booking_status,
    disability_card_number,
    disability_card_image,
    approval_status
    FROM bookings
    ORDER BY booking_id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {

    $responseTitle = "Database Error";
    $responseMessage = "Unable to retrieve booking information.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back Home", "url" => "index.php"]
    ];

    mysqli_close($conn);
    require "response.php";
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .admin-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 20px;
            box-sizing: border-box;
        }

        .admin-heading {
            background-color: white;
            padding: 25px;
            border: 3px solid #e5b54d;
            margin-bottom: 30px;
            text-align: center;
        }

        .admin-heading h2 {
            color: #17232b;
            margin: 0;
        }

        .admin-heading p {
            color: #17232b;
            font-size: 17px;
        }

        .admin-table-card {
            background-color: white;
            padding: 20px;
            border: 3px solid #e5b54d;
        }

        .admin-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .admin-table {
            width: 100%;
            min-width: 1450px;
            border-collapse: collapse;
            background-color: white;
        }

        .admin-table th {
            background-color: #17232b;
            color: #e5b54d;
            border: 1px solid #ccc;
            padding: 13px 10px;
            white-space: nowrap;
        }

        .admin-table td {
            border: 1px solid #ccc;
            padding: 12px 10px;
            text-align: center;
            color: #222;
            background-color: white;
        }

        .admin-table tr:nth-child(even) td {
            background-color: #f3f3f3;
        }

        .pending {
            color: #c47b00 !important;
            font-weight: bold;
        }

        .approved {
            color: #16803c !important;
            font-weight: bold;
        }

        .rejected {
            color: #c62828 !important;
            font-weight: bold;
        }

        .booked {
            color: #16803c !important;
            font-weight: bold;
        }

        .cancelled {
            color: #c62828 !important;
            font-weight: bold;
        }

        .action-button {
            display: inline-block;
            padding: 9px 13px;
            border: none;
            color: white;
            cursor: pointer;
            margin: 3px;
            font-size: 14px;
        }

        .approve-button {
            background-color: #16803c;
        }

        .approve-button:hover {
            background-color: #105c2b;
        }

        .reject-button {
            background-color: #c62828;
        }

        .reject-button:hover {
            background-color: #a31515;
        }

        .card-link {
            color: #17232b;
            font-weight: bold;
            text-decoration: underline;
        }

        .card-link:hover {
            color: #b8860b;
        }

        .edit-button {
            display: inline-block;
            padding: 9px 15px;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            border: 2px solid #e5b54d;
        }

        .edit-button:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .no-action {
            color: #777;
        }

        .no-bookings {
            color: #17232b !important;
            padding: 25px;
            font-size: 17px;
        }

        .admin-buttons {
            text-align: center;
            margin: 30px 0;
        }

        .admin-buttons a {
            display: inline-block;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            margin: 8px;
            border: 2px solid #e5b54d;
        }

        .admin-buttons a:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        @media (max-width: 600px) {

            .admin-container {
                padding: 10px;
            }

            .admin-table-card {
                padding: 10px;
            }

        }

    </style>

</head>

<body>

    <section id="content">

        <h1>Admin Dashboard</h1>

        <div class="admin-container">

            <div class="admin-heading">

                <h2>All Parking Bookings</h2>

                <p>
                    Manage, review, approve, reject and edit parking bookings.
                </p>

            </div>

            <div class="admin-table-card">

                <div class="admin-table-wrapper">

                    <table class="admin-table">

                        <thead>

                            <tr>
                                <th>Booking ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Parking ID</th>
                                <th>Date</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Booking Status</th>
                                <th>Approval Status</th>
                                <th>Disability Card</th>
                                <th>Action</th>
                                <th>Edit Booking</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($result) > 0) { ?>

                                <?php while ($row = mysqli_fetch_assoc($result)) {

                                    $approval = $row["approval_status"] ?? "Not Required";
                                    $bookingStatus = $row["booking_status"] ?? "";

                                ?>

                                    <tr>

                                        <td>
                                            <?php echo htmlspecialchars((string)$row["booking_id"]); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["booking_name"] ?? ""); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["email"] ?? ""); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["phone"] ?? ""); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["parking_id"] ?? ""); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["booking_date"] ?? ""); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars(substr($row["booking_start"] ?? "", 0, 5)); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars(substr($row["booking_end"] ?? "", 0, 5)); ?>
                                        </td>

                                        <td>

                                            <?php
                                            $bookingClass = strtolower($bookingStatus);

                                            if (in_array($bookingClass, ["booked", "cancelled"])) {
                                                echo '<span class="' . htmlspecialchars($bookingClass) . '">';
                                                echo htmlspecialchars($bookingStatus);
                                                echo '</span>';
                                            } else {
                                                echo htmlspecialchars($bookingStatus);
                                            }
                                            ?>

                                        </td>

                                        <td>

                                            <?php if ($approval === "Pending") { ?>

                                                <span class="pending">Pending</span>

                                            <?php } elseif ($approval === "Approved") { ?>

                                                <span class="approved">Approved</span>

                                            <?php } elseif ($approval === "Rejected") { ?>

                                                <span class="rejected">Rejected</span>

                                            <?php } else { ?>

                                                <?php echo htmlspecialchars($approval); ?>

                                            <?php } ?>

                                        </td>

                                        <td>

                                            <?php if (!empty($row["disability_card_image"])) { ?>

                                                <a
                                                    class="card-link"
                                                    href="view_card.php?id=<?php echo (int)$row["booking_id"]; ?>"
                                                    target="_blank"
                                                >
                                                    View Card
                                                </a>

                                            <?php } else { ?>

                                                Not Uploaded

                                            <?php } ?>

                                        </td>

                                        <td>

                                            <?php if ($approval === "Pending") { ?>

                                                <form action="admin_action.php" method="POST">

                                                    <input
                                                        type="hidden"
                                                        name="booking_id"
                                                        value="<?php echo (int)$row["booking_id"]; ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="action"
                                                        value="approve"
                                                        class="action-button approve-button"
                                                        onclick="return confirm('Approve this booking?');"
                                                    >
                                                        Approve
                                                    </button>

                                                    <button
                                                        type="submit"
                                                        name="action"
                                                        value="reject"
                                                        class="action-button reject-button"
                                                        onclick="return confirm('Reject this booking?');"
                                                    >
                                                        Reject
                                                    </button>

                                                </form>

                                            <?php } else { ?>

                                                <span class="no-action">No Action</span>

                                            <?php } ?>

                                        </td>

                                        <td>

                                            <a
                                                class="edit-button"
                                                href="edit_booking.php?id=<?php echo (int)$row["booking_id"]; ?>"
                                            >
                                                Edit
                                            </a>

                                        </td>

                                    </tr>

                                <?php } ?>

                            <?php } else { ?>

                                <tr>
                                    <td colspan="13" class="no-bookings">
                                        No parking bookings found.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <div class="admin-buttons">

                <a href="index.php">
                    Home
                </a>

                <a href="logout.php">
                    Logout
                </a>

            </div>

        </div>

    </section>

</body>
</html>

<?php

mysqli_free_result($result);
mysqli_close($conn);

?>
