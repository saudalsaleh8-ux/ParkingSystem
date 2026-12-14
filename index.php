
<?php
session_start();

$isLoggedIn = isset($_SESSION["user_id"]);
$userName = $_SESSION["user_name"] ?? "";
$userRole = $_SESSION["user_role"] ?? "";
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Parking System - Home</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>

    <header id="header">

        <div class="menu">
            <ul>
                <li><a href="index.php">Home</a></li>

                <?php if ($isLoggedIn): ?>

                    <li><a href="parking.php">Parking</a></li>
                    <li><a href="booking_form.php">Booking</a></li>
                    <li><a href="cancel.php">Cancel Booking</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="update_profile.php">Update Profile</a></li>

                    <?php if ($userRole == "admin"): ?>
                        <li><a href="admin.php">Admin</a></li>
                    <?php endif; ?>

                    <li><a href="logout.php">Logout</a></li>

                <?php else: ?>

                    <li><a href="login.html">Login</a></li>
                    <li><a href="register.html">Register</a></li>
                    <li><a href="parking.php">Parking</a></li>
                    <li><a href="login.html">Update Profile</a></li>

                <?php endif; ?>
            </ul>
        </div>

    </header>

    <section id="content">

        <h1>Welcome to Parking System</h1>

        <h2>Smart Parking Management</h2>

        <div class="welcome">

            <?php if ($isLoggedIn): ?>

                <h3>
                    Welcome, <?php echo htmlspecialchars($userName); ?>!
                </h3>

                <p>You are logged in successfully.</p>

            <?php endif; ?>

            <p>
                Welcome to our Parking System.
                Our system helps users find and book
                available parking spaces easily.
            </p>

            <p>
                You can register, login, view parking
                availability and manage your bookings.
            </p>

            <span class="highlight">
                Find Your Parking Space Easily!
            </span>

            <br><br>

            <a href="parking.php" class="back-home">
                View Parking
            </a>

            <br><br>

            <button type="button" id="welcomeButton">
                Welcome
            </button>

            <p id="welcomeMessage"></p>

        </div>

    </section>

    <script src="index.js"></script>

</body>
</html>
