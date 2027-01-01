
<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set("Asia/Kolkata");

// Check donor login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "donor"
) {
    header("Location: ../login.php");
    exit;
}

$message = "";
$messageType = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $message = "Invalid request. Please try again.";
        $messageType = "error";

    } else {

        $foodName = trim($_POST["food_name"] ?? "");
        $category = $_POST["food_category"] ?? "";
        $description = trim($_POST["description"] ?? "");
        $quantity = $_POST["quantity"] ?? "";
        $unit = $_POST["unit"] ?? "";
        $preparationTime = $_POST["preparation_time"] ?? "";
        $consumeBy = $_POST["consume_by"] ?? "";
        $pickupAddress = trim($_POST["pickup_address"] ?? "");
        $contactNumber = trim($_POST["contact_number"] ?? "");

        $allowedCategories = [
            "Cooked Food",
            "Packaged Food",
            "Fruits",
            "Vegetables",
            "Bakery Items",
            "Other"
        ];

        $allowedUnits = [
            "Kg",
            "Grams",
            "Litres",
            "Packets",
            "Servings"
        ];

        $imagePath = null;

        if (
            $foodName === "" ||
            !in_array($category, $allowedCategories, true) ||
            $description === "" ||
            !is_numeric($quantity) ||
            (float)$quantity <= 0 ||
            !in_array($unit, $allowedUnits, true) ||
            $preparationTime === "" ||
            $consumeBy === "" ||
            $pickupAddress === "" ||
            $contactNumber === ""
        ) {
            $message = "Please fill all fields correctly.";
            $messageType = "error";

        } elseif (
            !preg_match('/^[0-9+\-\s]{10,15}$/', $contactNumber)
        ) {
            $message = "Please enter a valid contact number.";
            $messageType = "error";

        } elseif (
            strtotime($consumeBy) === false ||
            strtotime($preparationTime) === false ||
            strtotime($consumeBy) <= strtotime($preparationTime) ||
            strtotime($consumeBy) <= time()
        ) {
            $message = "Please enter valid preparation and consumption times.";
            $messageType = "error";

        } else {

            try {

                // Image upload is optional
                if (
                    isset($_FILES["food_image"]) &&
                    $_FILES["food_image"]["error"] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES["food_image"]["error"] !== UPLOAD_ERR_OK) {
                        throw new Exception("Image upload failed.");
                    }

                    if ($_FILES["food_image"]["size"] > 5 * 1024 * 1024) {
                        throw new Exception("Image must be smaller than 5 MB.");
                    }

                    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $fileInfo->file($_FILES["food_image"]["tmp_name"]);

                    $allowedImages = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    if (!isset($allowedImages[$mimeType])) {
                        throw new Exception("Only JPG, PNG and WEBP images are allowed.");
                    }

                    $uploadDirectory = "../uploads/donations/";

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $fileName = bin2hex(random_bytes(16))
                        . "."
                        . $allowedImages[$mimeType];

                    $destination = $uploadDirectory . $fileName;

                    if (!move_uploaded_file(
                        $_FILES["food_image"]["tmp_name"],
                        $destination
                    )) {
                        throw new Exception("Unable to save food image.");
                    }

                    $imagePath = "uploads/donations/" . $fileName;
                }

                // Save donation in database
                $stmt = $pdo->prepare(
                    "INSERT INTO donations
                    (
                        donor_id,
                        food_name,
                        food_category,
                        description,
                        quantity,
                        unit,
                        preparation_time,
                        consume_by,
                        pickup_address,
                        contact_number,
                        image,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')"
                );

                $stmt->execute([
                    $_SESSION["user_id"],
                    $foodName,
                    $category,
                    $description,
                    $quantity,
                    $unit,
                    date("Y-m-d H:i:s", strtotime($preparationTime)),
                    date("Y-m-d H:i:s", strtotime($consumeBy)),
                    $pickupAddress,
                    $contactNumber,
                    $imagePath
                ]);

                $message = "Food donation added successfully!";
                $messageType = "success";

            } catch (Exception $e) {

                // Remove uploaded file if database save fails
                if ($imagePath !== null) {
                    $savedFile = "../" . $imagePath;

                    if (is_file($savedFile)) {
                        unlink($savedFile);
                    }
                }

                $message = $e->getMessage();
                $messageType = "error";

            } catch (PDOException $e) {

                $message = "Unable to save donation. Please try again.";
                $messageType = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Food Donation - FoodBridge</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>

.donation-container {
    max-width: 750px;
    margin: 40px auto;
    padding: 30px;
}

.donation-container h1 {
    color: #176b45;
    margin-bottom: 10px;
}

.donation-container p {
    margin-bottom: 20px;
    color: #555;
}

.message {
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.success {
    background: #d4edda;
    color: #155724;
}

.error {
    background: #f8d7da;
    color: #721c24;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

.form-group textarea {
    min-height: 100px;
    resize: vertical;
}

.form-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 20px;
}

.back-link {
    display: inline-block;
    background: #555;
    color: white;
    padding: 12px 20px;
    border-radius: 6px;
}

</style>

</head>

<body>

<nav class="navbar">
    <div class="container">

        <a href="../index.php" class="logo">
            FoodBridge
        </a>

        <a href="../logout.php" class="btn">
            Logout
        </a>

    </div>
</nav>


<div class="container">

<div class="card donation-container">

    <h1>Add Food Donation</h1>

    <p>
        Share your extra food with people who need it.
    </p>

    <?php if ($message !== ""): ?>

        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>


    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

        <div class="form-group">
            <label>Food Name</label>
            <input type="text" name="food_name"
                   placeholder="Example: Vegetable Rice"
                   maxlength="150" required>
        </div>


        <div class="form-group">
            <label>Food Category</label>

            <select name="food_category" required>
                <option value="">Select Category</option>
                <option value="Cooked Food">Cooked Food</option>
                <option value="Packaged Food">Packaged Food</option>
                <option value="Fruits">Fruits</option>
                <option value="Vegetables">Vegetables</option>
                <option value="Bakery Items">Bakery Items</option>
                <option value="Other">Other</option>
            </select>
        </div>


        <div class="form-group">
            <label>Food Description</label>

            <textarea name="description"
                      placeholder="Enter food details..."
                      maxlength="1000" required></textarea>
        </div>


        <div class="form-group">
            <label>Quantity</label>

            <input type="number" name="quantity"
                   min="0.01" step="0.01"
                   placeholder="Enter quantity" required>
        </div>


        <div class="form-group">
            <label>Unit</label>

            <select name="unit" required>
                <option value="">Select Unit</option>
                <option value="Kg">Kg</option>
                <option value="Grams">Grams</option>
                <option value="Litres">Litres</option>
                <option value="Packets">Packets</option>
                <option value="Servings">Servings</option>
            </select>
        </div>


        <div class="form-group">
            <label>Food Preparation Date & Time</label>

            <input type="datetime-local"
                   name="preparation_time" required>
        </div>


        <div class="form-group">
            <label>Consume Before Date & Time</label>

            <input type="datetime-local"
                   name="consume_by" required>
        </div>


        <div class="form-group">
            <label>Pickup Address</label>

            <textarea name="pickup_address"
                      placeholder="Enter complete pickup address..."
                      maxlength="500" required></textarea>
        </div>


        <div class="form-group">
            <label>Contact Number</label>

            <input type="tel" name="contact_number"
                   placeholder="Enter contact number"
                   maxlength="15" required>
        </div>


        <div class="form-group">
            <label>Food Image (Optional, Max 5 MB)</label>

            <input type="file" name="food_image"
                   accept=".jpg,.jpeg,.png,.webp">
        </div>


        <div class="form-actions">

            <button type="submit" class="btn">
                Submit Donation
            </button>

            <a href="dashboard.php" class="back-link">
                Back to Dashboard
            </a>

        </div>

    </form>

</div>

</div>


<footer class="footer">
    <p>© 2026 FoodBridge. All Rights Reserved.</p>
    <p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
