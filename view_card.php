
<?php
ob_start();

require_once "auth.php";
require_once "db.php";

// Admin access only
if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {

    http_response_code(403);

    $responseTitle = "Access Denied";
    $responseMessage = "You do not have permission to view this page.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back to Admin", "url" => "admin.php"],
        ["label" => "Back Home", "url" => "index.php"]
    ];

    mysqli_close($conn);
    ob_end_clean();

    require "response.php";
    exit();
}

// Validate booking ID
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {

    $responseTitle = "Invalid Booking";
    $responseMessage = "The booking ID is invalid.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back to Admin", "url" => "admin.php"]
    ];

    mysqli_close($conn);
    ob_end_clean();

    require "response.php";
    exit();
}

// Get disability card image filename
$sql = "SELECT disability_card_image
        FROM bookings
        WHERE booking_id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    $responseTitle = "Database Error";
    $responseMessage = "Unable to retrieve the disability card.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back to Admin", "url" => "admin.php"]
    ];

    mysqli_close($conn);
    ob_end_clean();

    require "response.php";
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);
mysqli_close($conn);

// Check if image exists in database
if (!$row || empty($row["disability_card_image"])) {

    $responseTitle = "Image Not Found";
    $responseMessage = "No disability card image was found for this booking.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back to Admin", "url" => "admin.php"]
    ];

    ob_end_clean();

    require "response.php";
    exit();
}

// Securely locate the uploaded image
$fileName = basename($row["disability_card_image"]);
$filePath = __DIR__ . "/private_uploads/" . $fileName;

if (!is_file($filePath) || !is_readable($filePath)) {

    $responseTitle = "Image Not Available";
    $responseMessage = "The disability card image file could not be accessed.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back to Admin", "url" => "admin.php"]
    ];

    ob_end_clean();

    require "response.php";
    exit();
}

// Validate image type
$info = getimagesize($filePath);

if (!$info) {

    $responseTitle = "Invalid Image";
    $responseMessage = "The uploaded file is not a valid image.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back to Admin", "url" => "admin.php"]
    ];

    ob_end_clean();

    require "response.php";
    exit();
}

$mimeTypes = [
    IMAGETYPE_JPEG => "image/jpeg",
    IMAGETYPE_PNG => "image/png",
    IMAGETYPE_WEBP => "image/webp"
];

if (!isset($mimeTypes[$info[2]])) {

    $responseTitle = "Unsupported Image";
    $responseMessage = "This image format is not supported.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back to Admin", "url" => "admin.php"]
    ];

    ob_end_clean();

    require "response.php";
    exit();
}

$mime = $mimeTypes[$info[2]];

// Read image and encode it
$imageData = file_get_contents($filePath);

if ($imageData === false) {

    $responseTitle = "Image Error";
    $responseMessage = "Unable to read the disability card image.";
    $responseType = "error";
    $responseLinks = [
        ["label" => "Back to Admin", "url" => "admin.php"]
    ];

    ob_end_clean();

    require "response.php";
    exit();
}

$imageBase64 = base64_encode($imageData);

ob_end_clean();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Disability Card - Parking System</title>

    <link rel="stylesheet" href="styles.css">

    <style>

        .card-container {
            max-width: 850px;
            margin: 40px auto;
            padding: 20px;
            box-sizing: border-box;
        }

        .card-box {
            background-color: white;
            padding: 30px;
            border: 3px solid #e5b54d;
            text-align: center;
        }

        .card-box h2 {
            color: #17232b;
            font-size: 30px;
            margin-top: 0;
        }

        .card-box p {
            color: #17232b;
            font-size: 16px;
        }

        .card-image {
            display: block;
            max-width: 100%;
            max-height: 70vh;
            width: auto;
            height: auto;
            margin: 25px auto;
            padding: 10px;
            border: 2px solid #e5b54d;
            background-color: white;
            box-sizing: border-box;
        }

        .card-navigation {
            margin-top: 25px;
        }

        .card-navigation a {
            display: inline-block;
            background-color: #17232b;
            color: white;
            text-decoration: none;
            padding: 12px 22px;
            margin: 7px;
            border: 2px solid #e5b54d;
        }

        .card-navigation a:hover {
            background-color: #e5b54d;
            color: #17232b;
        }

        @media (max-width: 600px) {

            .card-container {
                padding: 10px;
            }

            .card-box {
                padding: 15px;
            }

            .card-navigation a {
                display: block;
            }

        }

    </style>

</head>

<body>

    <section id="content">

        <div class="card-container">

            <div class="card-box">

                <h2>Disability Card Image</h2>

                <p>
                    Booking verification document
                </p>

                <img
                    class="card-image"
                    src="data:<?php echo htmlspecialchars($mime); ?>;base64,<?php echo $imageBase64; ?>"
                    alt="Disability Card"
                >

                <div class="card-navigation">

                    <a href="admin.php">
                        Back to Admin
                    </a>

                    <a href="index.php">
                        Back to Home
                    </a>

                </div>

            </div>

        </div>

    </section>

</body>

</html>
