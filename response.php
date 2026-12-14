
<?php

// Default response values
$responseTitle = $responseTitle ?? "Parking System";
$responseMessage = $responseMessage ?? "";
$responseType = $responseType ?? "success";
$responseLinks = $responseLinks ?? [];

$isSuccess = ($responseType === "success");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($responseTitle); ?></title>

    <link rel="stylesheet" href="styles.css">
</head>

<body>

    <div class="response-container">

        <div class="response-box">

            <h1>
                <?php echo htmlspecialchars($responseTitle); ?>
            </h1>

            <p class="<?php echo $isSuccess ? 'response-success' : 'response-error'; ?>">
                <?php echo htmlspecialchars($responseMessage); ?>
            </p>

            <?php foreach ($responseLinks as $link) { ?>

                <a
                    href="<?php echo htmlspecialchars($link["url"]); ?>"
                    class="response-button">

                    <?php echo htmlspecialchars($link["label"]); ?>

                </a>

            <?php } ?>

        </div>

    </div>

</body>
</html>
