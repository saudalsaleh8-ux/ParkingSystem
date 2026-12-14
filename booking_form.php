
<?php

require_once "auth.php";
require_once "db.php";

$user_id = $_SESSION["user_id"];

// Get user information
$sql = "SELECT name, email, phone FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    $responseTitle = "Database Error";
    $responseMessage = "Unable to retrieve your account information.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back Home", "url" => "index.php"]
    ];

    mysqli_close($conn);
    require "response.php";
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {

    $responseTitle = "Account Not Found";
    $responseMessage = "Your user account could not be found.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back Home", "url" => "index.php"]
    ];

    mysqli_close($conn);
    require "response.php";
    exit();
}

mysqli_close($conn);

$today = date("Y-m-d");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book Parking - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .booking-container {
            max-width: 650px;
            margin: 30px auto;
            padding: 20px;
            box-sizing: border-box;
        }

        .booking-heading {
            background-color: white;
            padding: 25px;
            border: 3px solid #e5b54d;
            text-align: center;
            margin-bottom: 25px;
        }

        .booking-heading h2 {
            color: #17232b;
            margin-top: 0;
        }

        .booking-heading p {
            color: #17232b;
            font-size: 16px;
        }

        .booking-card {
            background-color: white;
            padding: 30px;
            border: 3px solid #e5b54d;
            text-align: left;
        }

        .booking-card label {
            display: block;
            color: #17232b;
            font-weight: bold;
            margin-top: 17px;
            margin-bottom: 7px;
        }

        .booking-card input,
        .booking-card select {
            display: block;
            width: 100%;
            padding: 11px;
            font-size: 16px;
            border: 1px solid #aaa;
            box-sizing: border-box;
            background-color: white;
            color: #222;
        }

        .booking-card input:focus,
        .booking-card select:focus {
            outline: 2px solid #e5b54d;
        }

        .booking-card input[readonly] {
            background-color: #eee;
            color: #555;
        }

        .booking-card input[type="file"] {
            padding: 8px;
        }

        .booking-card input[type="submit"] {
            width: 100%;
            margin-top: 25px;
            padding: 13px;
            background-color: #17232b;
            color: white;
            border: 2px solid #e5b54d;
            cursor: pointer;
            font-size: 17px;
            font-weight: bold;
        }

        .booking-card input[type="submit"]:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        .booking-divider {
            border: none;
            border-top: 2px solid #e5b54d;
            margin: 25px 0;
        }

        .booking-card h3 {
            color: #17232b;
            margin-bottom: 10px;
        }

        .special-section {
            background-color: #f3f3f3;
            border-left: 4px solid #2675bd;
            padding: 18px;
            margin-top: 20px;
        }

        .special-section p {
            color: #444;
            font-size: 14px;
            line-height: 1.5;
        }

        .booking-duration {
            background-color: #f3f3f3;
            padding: 13px;
            margin-top: 20px;
            text-align: center;
            color: #17232b;
            font-weight: bold;
        }

        .booking-navigation {
            text-align: center;
            margin-top: 25px;
        }

        .booking-navigation a {
            display: inline-block;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            margin: 7px;
            border: 2px solid #e5b54d;
        }

        .booking-navigation a:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        @media (max-width: 600px) {

            .booking-container {
                padding: 10px;
            }

            .booking-card {
                padding: 18px;
            }

            .booking-navigation a {
                display: block;
                margin: 12px;
            }

        }

    </style>

</head>

<body>

    <section id="content">

        <h1>Book a Parking Space</h1>

        <div class="booking-container">

            <div class="booking-heading">

                <h2>Parking Reservation</h2>

                <p>
                    Enter your booking details to reserve a parking space.
                </p>

            </div>

            <div class="booking-card">

                <form
                    action="booking.php"
                    method="POST"
                    enctype="multipart/form-data"
                >

                    <!-- User Information -->

                    <label for="name">Name:</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?php echo htmlspecialchars($user["name"]); ?>"
                        readonly
                        required
                    >

                    <label for="email">Email:</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?php echo htmlspecialchars($user["email"]); ?>"
                        readonly
                        required
                    >

                    <label for="phone">Phone:</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="<?php echo htmlspecialchars($user["phone"]); ?>"
                        readonly
                        required
                    >

                    <hr class="booking-divider">

                    <!-- Parking Selection -->

                    <h3>Parking Information</h3>

                    <label for="floor">Select Floor:</label>

                    <select id="floor" name="floor" required>

                        <option value="">Choose Floor</option>
                        <option value="1">Floor 1</option>
                        <option value="2">Floor 2</option>
                        <option value="3">Floor 3</option>
                        <option value="4">Floor 4</option>
                        <option value="5">Floor 5</option>

                    </select>

                    <label for="parkingID">Parking ID:</label>

                    <select id="parkingID" name="parkingID" required>

                        <option value="">Select Floor First</option>

                    </select>

                    <!-- Special Needs Verification -->

                    <div
                        id="disabilitySection"
                        class="special-section"
                        style="display:none;"
                    >

                        <h3>Special Needs Parking Verification</h3>

                        <label for="disabilityCard">
                            Disability Card Number:
                        </label>

                        <input
                            type="text"
                            id="disabilityCard"
                            name="disabilityCard"
                        >

                        <label for="cardImage">
                            Upload Disability Card Image:
                        </label>

                        <input
                            type="file"
                            id="cardImage"
                            name="cardImage"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <p>
                            Allowed formats: JPG, PNG, WEBP.
                            Maximum size: 2 MB.
                        </p>

                    </div>

                    <hr class="booking-divider">

                    <!-- Date and Time -->

                    <h3>Booking Date and Time</h3>

                    <label for="date">Booking Date:</label>

                    <input
                        type="date"
                        id="date"
                        name="date"
                        min="<?php echo htmlspecialchars($today); ?>"
                        required
                    >

                    <label for="bookingStart">
                        Booking Start Time:
                    </label>

                    <input
                        type="time"
                        id="bookingStart"
                        name="bookingStart"
                        max="20:59"
                        required
                    >

                    <label for="bookingEnd">
                        Booking End Time:
                    </label>

                    <input
                        type="time"
                        id="bookingEnd"
                        name="bookingEnd"
                        readonly
                    >

                    <div class="booking-duration">
                        Booking Duration: 3 Hours
                    </div>

                    <input
                        type="submit"
                        value="Book Parking"
                    >

                </form>

            </div>

            <div class="booking-navigation">

                <a href="parking.php">
                    View Parking Spaces
                </a>

                <a href="index.php">
                    Back to Home
                </a>

            </div>

        </div>

    </section>

    <script>

        const floorSelect = document.getElementById("floor");
        const parkingSelect = document.getElementById("parkingID");

        const disabilitySection =
            document.getElementById("disabilitySection");

        const disabilityCard =
            document.getElementById("disabilityCard");

        const cardImage =
            document.getElementById("cardImage");

        const bookingStart =
            document.getElementById("bookingStart");

        const bookingEnd =
            document.getElementById("bookingEnd");

        // Calculate the end time automatically after 3 hours

        bookingStart.addEventListener("change", function () {

            if (this.value === "") {
                bookingEnd.value = "";
                return;
            }

            let parts = this.value.split(":");

            let hours = Number(parts[0]);
            let minutes = Number(parts[1]);

            let totalMinutes =
                (hours * 60) + minutes + 180;

            // Prevent booking from exceeding midnight

            if (totalMinutes > 1439) {

                alert(
                    "The latest booking start time is 20:59."
                );

                this.value = "";
                bookingEnd.value = "";
                return;
            }

            let endHours = Math.floor(totalMinutes / 60);
            let endMinutes = totalMinutes % 60;

            bookingEnd.value =
                String(endHours).padStart(2, "0") + ":" +
                String(endMinutes).padStart(2, "0");

        });

        // Generate parking spaces based on selected floor

        floorSelect.addEventListener("change", function () {

            parkingSelect.innerHTML =
                '<option value="">Choose Parking</option>';

            if (this.value === "") {

                updateDisabilityField();
                return;

            }

            for (let i = 1; i <= 100; i++) {

                let number = String(i).padStart(3, "0");

                let parkingID =
                    "F" + this.value + "-P" + number;

                let option = document.createElement("option");

                option.value = parkingID;

                if (i >= 81) {

                    option.textContent =
                        parkingID + " - Special Needs";

                } else {

                    option.textContent =
                        parkingID + " - Regular";

                }

                parkingSelect.appendChild(option);

            }

            updateDisabilityField();

        });

        parkingSelect.addEventListener(
            "change",
            updateDisabilityField
        );

        // Show or hide disability card fields

        function updateDisabilityField() {

            let selectedParking = parkingSelect.value;

            let parkingNumber =
                Number(selectedParking.slice(-3));

            let isSpecial =
                selectedParking !== "" &&
                parkingNumber >= 81;

            disabilitySection.style.display =
                isSpecial ? "block" : "none";

            disabilityCard.required = isSpecial;
            cardImage.required = isSpecial;

            if (!isSpecial) {

                disabilityCard.value = "";
                cardImage.value = "";

            }

        }

    </script>

</body>
</html>

