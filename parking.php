
<?php

require_once "db.php";

// Display errors using the shared response page
function parkingResponse($conn, $title, $message, $type, $links = []) {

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

// Get selected date
$selectedDate = isset($_GET["date"])
    ? $_GET["date"]
    : date("Y-m-d");

// Validate date
$dateObject = DateTime::createFromFormat("!Y-m-d", $selectedDate);

if (
    !$dateObject ||
    $dateObject->format("Y-m-d") !== $selectedDate ||
    $selectedDate < date("Y-m-d")
) {
    $selectedDate = date("Y-m-d");
}

// Select floor
$floor = isset($_GET["floor"])
    ? (int)$_GET["floor"]
    : 1;

if ($floor < 1 || $floor > 5) {
    $floor = 1;
}

// Get booked and pending parking spaces for selected date
$sql = "SELECT parking_id
        FROM bookings
        WHERE booking_date = ?
        AND status IN ('Booked', 'Pending')";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    parkingResponse(
        $conn,
        "Database Error",
        "Unable to retrieve parking availability.",
        "error",
        [
            ["label" => "Back Home", "url" => "index.php"]
        ]
    );
}

mysqli_stmt_bind_param($stmt, "s", $selectedDate);

if (!mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    parkingResponse(
        $conn,
        "Database Error",
        "Unable to check parking availability. Please try again.",
        "error",
        [
            ["label" => "Try Again", "url" => "parking.php"],
            ["label" => "Home", "url" => "index.php"]
        ]
    );
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {

    mysqli_stmt_close($stmt);

    parkingResponse(
        $conn,
        "Database Error",
        "Unable to retrieve parking information.",
        "error"
    );
}

$unavailableSlots = [];

while ($row = mysqli_fetch_assoc($result)) {
    $unavailableSlots[] = $row["parking_id"];
}

mysqli_free_result($result);
mysqli_stmt_close($stmt);
mysqli_close($conn);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Parking Availability - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .parking-container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
            box-sizing: border-box;
        }

        .parking-heading {
            background-color: white;
            padding: 25px;
            border: 3px solid #e5b54d;
            margin-bottom: 25px;
            text-align: center;
        }

        .parking-heading h2 {
            color: #17232b;
            margin-top: 0;
        }

        .parking-heading p {
            color: #17232b;
            font-size: 17px;
        }

        .parking-controls {
            background-color: white;
            padding: 25px;
            border: 3px solid #e5b54d;
            margin-bottom: 25px;
        }

        .date-selector {
            text-align: center;
            margin-bottom: 25px;
        }

        .date-selector label {
            display: block;
            color: #17232b;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .date-selector input {
            padding: 10px;
            font-size: 16px;
            border: 1px solid #aaa;
            margin: 5px;
        }

        .date-selector button {
            padding: 11px 20px;
            background-color: #17232b;
            color: white;
            border: 2px solid #e5b54d;
            cursor: pointer;
            font-size: 15px;
            margin: 5px;
        }

        .date-selector button:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .floor-selector {
            text-align: center;
        }

        .floor-selector h3 {
            color: #17232b;
        }

        .floor-selector a {
            display: inline-block;
            padding: 11px 20px;
            margin: 5px;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            border: 2px solid #e5b54d;
        }

        .floor-selector a:hover,
        .floor-selector a.active {
            background-color: #e5b54d;
            color: #17232b;
        }

        .parking-legend {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 20px;
            background-color: white;
            padding: 18px;
            border: 2px solid #e5b54d;
            margin-bottom: 25px;
        }

        .legend-item {
            color: #17232b;
            font-weight: bold;
        }

        .legend-item span {
            display: inline-block;
            width: 13px;
            height: 13px;
            margin-right: 7px;
        }

        .legend-available {
            background-color: #16803c;
        }

        .legend-booked {
            background-color: #c62828;
        }

        .legend-special {
            background-color: #2675bd;
        }

        .parking-table-card {
            background-color: white;
            padding: 20px;
            border: 3px solid #e5b54d;
        }

        .parking-table-card h2 {
            color: #17232b;
            text-align: center;
            margin-top: 0;
        }

        .parking-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .parking-table {
            width: 100%;
            min-width: 450px;
            border-collapse: collapse;
            margin: 15px auto;
        }

        .parking-table th {
            background-color: #17232b;
            color: #e5b54d;
            padding: 13px;
            border: 1px solid #ccc;
        }

        .parking-table td {
            background-color: white;
            color: #222;
            padding: 12px;
            text-align: center;
            border: 1px solid #ccc;
        }

        .parking-table tr:nth-child(even) td {
            background-color: #f3f3f3;
        }

        .parking-table td.available {
            color: #16803c;
            font-weight: bold;
        }

        .parking-table td.booked {
            color: #c62828;
            font-weight: bold;
        }

        .parking-table td.special {
            color: #2675bd;
            font-weight: bold;
        }

        .parking-buttons {
            text-align: center;
            margin: 30px 0;
        }

        .parking-buttons a {
            display: inline-block;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            padding: 12px 22px;
            margin: 8px;
            border: 2px solid #e5b54d;
        }

        .parking-buttons a:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        @media (max-width: 600px) {

            .parking-container {
                padding: 10px;
            }

            .parking-controls,
            .parking-table-card {
                padding: 12px;
            }

            .floor-selector a {
                padding: 9px 13px;
            }

            .parking-buttons a {
                display: block;
                margin: 12px;
            }
        }

    </style>

</head>

<body>

    <section id="content">

        <h1>Parking Availability</h1>

        <div class="parking-container">

            <div class="parking-heading">

                <h2>Floor <?php echo $floor; ?></h2>

                <p>
                    Select a date and floor to check parking availability.
                </p>

            </div>

            <!-- Date and Floor Selection -->

            <div class="parking-controls">

                <div class="date-selector">

                    <form method="GET" action="parking.php">

                        <input
                            type="hidden"
                            name="floor"
                            value="<?php echo $floor; ?>"
                        >

                        <label for="date">
                            Select Booking Date:
                        </label>

                        <input
                            type="date"
                            id="date"
                            name="date"
                            value="<?php echo htmlspecialchars($selectedDate); ?>"
                            min="<?php echo date("Y-m-d"); ?>"
                            required
                        >

                        <button type="submit">
                            Check Availability
                        </button>

                    </form>

                </div>

                <div class="floor-selector">

                    <h3>Select Floor</h3>

                    <?php for ($i = 1; $i <= 5; $i++) { ?>

                        <a
                            href="parking.php?floor=<?php echo $i; ?>&date=<?php echo urlencode($selectedDate); ?>"
                            class="<?php echo ($floor == $i) ? 'active' : ''; ?>"
                        >
                            Floor <?php echo $i; ?>
                        </a>

                    <?php } ?>

                </div>

            </div>

            <!-- Parking Status Legend -->

            <div class="parking-legend">

                <div class="legend-item">
                    <span class="legend-available"></span>
                    Available
                </div>

                <div class="legend-item">
                    <span class="legend-booked"></span>
                    Unavailable
                </div>

                <div class="legend-item">
                    <span class="legend-special"></span>
                    Special Needs
                </div>

            </div>

            <!-- Parking Spaces Table -->

            <div class="parking-table-card">

                <h2>Parking Spaces - Floor <?php echo $floor; ?></h2>

                <div class="parking-table-wrapper">

                    <table class="parking-table">

                        <thead>

                            <tr>
                                <th>Parking ID</th>
                                <th>Type</th>
                                <th>Status</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php

                            for ($i = 1; $i <= 100; $i++) {

                                $parkingID = "F" . $floor . "-P" .
                                    str_pad($i, 3, "0", STR_PAD_LEFT);

                                $isUnavailable = in_array(
                                    $parkingID,
                                    $unavailableSlots,
                                    true
                                );

                                $isSpecial = ($i >= 81);

                                $status = $isUnavailable
                                    ? "Unavailable"
                                    : "Available";

                                $statusClass = $isUnavailable
                                    ? "booked"
                                    : "available";

                                $type = $isSpecial
                                    ? "Special Needs"
                                    : "Regular";

                            ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($parkingID); ?>
                                    </td>

                                    <td class="<?php echo $isSpecial ? 'special' : ''; ?>">
                                        <?php echo htmlspecialchars($type); ?>
                                    </td>

                                    <td class="<?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($status); ?>
                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <!-- Navigation Buttons -->

            <div class="parking-buttons">

                <a href="booking_form.php">
                    Book Parking
                </a>

                <a href="index.php">
                    Home
                </a>

            </div>

        </div>

    </section>

</body>
</html>
