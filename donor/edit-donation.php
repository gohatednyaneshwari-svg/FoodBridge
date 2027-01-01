
<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set("Asia/Kolkata");

// Only donor can access
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "donor"
) {
    header("Location: ../login.php");
    exit;
}

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$donationId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$donationId) {
    die("Invalid donation ID.");
}

// Fetch only this donor's available donation
$stmt = $pdo->prepare(
    "SELECT * FROM donations
     WHERE id = ? AND donor_id = ? AND status = 'available'"
);
$stmt->execute([$donationId, $_SESSION["user_id"]]);
$donation = $stmt->fetch();

if (!$donation) {
    die("Donation not found or cannot be edited.");
}

$message = "";

$categories = [
    "Cooked Food",
    "Packaged Food",
    "Fruits",
    "Vegetables",
    "Bakery Items",
    "Other"
];

$units = [
    "Kg",
    "Grams",
    "Litres",
    "Packets",
    "Servings"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $message = "Invalid request. Please try again.";
    } else {

        $foodName = trim($_POST["food_name"] ?? "");
        $category = trim($_POST["food_category"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $quantity = filter_var($_POST["quantity"] ?? "", FILTER_VALIDATE_FLOAT);
        $unit = trim($_POST["unit"] ?? "");
        $preparationTime = trim($_POST["preparation_time"] ?? "");
        $consumeBy = trim($_POST["consume_by"] ?? "");
        $pickupAddress = trim($_POST["pickup_address"] ?? "");
        $contactNumber = trim($_POST["contact_number"] ?? "");

        if (
            $foodName === "" ||
            !in_array($category, $categories, true) ||
            $description === "" ||
            $quantity === false ||
            $quantity <= 0 ||
            !in_array($unit, $units, true) ||
            $preparationTime === "" ||
            $consumeBy === "" ||
            $pickupAddress === "" ||
            !preg_match("/^[0-9]{10}$/", $contactNumber)
        ) {
            $message = "Please enter all details correctly.";
        } else {

            $preparationTimestamp = strtotime($preparationTime);
            $consumeTimestamp = strtotime($consumeBy);

            if (
                !$preparationTimestamp ||
                !$consumeTimestamp ||
                $preparationTimestamp > time() ||
                $consumeTimestamp <= time() ||
                $consumeTimestamp <= $preparationTimestamp
            ) {
                $message = "Please enter valid preparation and consumption times.";
            } else {

                $update = $pdo->prepare(
                    "UPDATE donations
                     SET food_name = ?,
                         food_category = ?,
                         description = ?,
                         quantity = ?,
                         unit = ?,
                         preparation_time = ?,
                         consume_by = ?,
                         pickup_address = ?,
                         contact_number = ?
                     WHERE id = ?
                     AND donor_id = ?
                     AND status = 'available'"
                );

                $update->execute([
                    $foodName,
                    $category,
                    $description,
                    $quantity,
                    $unit,
                    date("Y-m-d H:i:s", $preparationTimestamp),
                    date("Y-m-d H:i:s", $consumeTimestamp),
                    $pickupAddress,
                    $contactNumber,
                    $donationId,
                    $_SESSION["user_id"]
                ]);

                if ($update->rowCount() > 0) {
                    header("Location: my-donations.php?updated=1");
                    exit;
                } else {
                    // Check if unchanged values were submitted
                    $message = "No changes made, or donation can no longer be edited.";
                }
            }
        }
    }

    // Keep entered values in the form after validation errors
    if ($message !== "") {
        $donation["food_name"] = $foodName;
        $donation["food_category"] = $category;
        $donation["description"] = $description;
        $donation["quantity"] = $_POST["quantity"] ?? "";
        $donation["unit"] = $unit;
        $donation["preparation_time"] = $preparationTime;
        $donation["consume_by"] = $consumeBy;
        $donation["pickup_address"] = $pickupAddress;
        $donation["contact_number"] = $contactNumber;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Food Donation - FoodBridge</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
.page {
    padding: 40px 0;
}
.form-container {
    max-width: 750px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}
h1 {
    color: #176b45;
    margin-bottom: 10px;
}
.subtitle {
    color: #666;
    margin-bottom: 25px;
}
.form-group {
    margin-bottom: 18px;
}
.form-group label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    box-sizing: border-box;
}
.form-group textarea {
    min-height: 90px;
    resize: vertical;
}
.submit-btn {
    background: #218c5a;
    color: white;
    border: none;
    padding: 12px 22px;
    border-radius: 6px;
    cursor: pointer;
}
.back-btn {
    display: inline-block;
    margin-left: 10px;
    color: #176b45;
}
.message {
    background: #fff3cd;
    color: #856404;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="container">
        <a href="../index.php" class="logo">FoodBridge Donor</a>
        <a href="../logout.php" class="btn">Logout</a>
    </div>
</nav>

<section class="container page">

<div class="form-container">

    <h1>Edit Food Donation</h1>
    <p class="subtitle">Update your available food donation details.</p>

    <?php if ($message !== ""): ?>
        <div class="message"><?php echo e($message); ?></div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo e($_SESSION["csrf_token"]); ?>">

        <div class="form-group">
            <label>Food Name</label>
            <input type="text" name="food_name" required
                   value="<?php echo e($donation["food_name"]); ?>">
        </div>

        <div class="form-group">
            <label>Food Category</label>
            <select name="food_category" required>
                <?php foreach ($categories as $item): ?>
                    <option value="<?php echo e($item); ?>"
                        <?php echo $donation["food_category"] === $item ? "selected" : ""; ?>>
                        <?php echo e($item); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Food Description</label>
            <textarea name="description" required><?php echo e($donation["description"]); ?></textarea>
        </div>

        <div class="form-group">
            <label>Quantity</label>
            <input type="number" name="quantity" min="0.01" step="0.01"
                   required value="<?php echo e($donation["quantity"]); ?>">
        </div>

        <div class="form-group">
            <label>Unit</label>
            <select name="unit" required>
                <?php foreach ($units as $item): ?>
                    <option value="<?php echo e($item); ?>"
                        <?php echo $donation["unit"] === $item ? "selected" : ""; ?>>
                        <?php echo e($item); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Food Preparation Date & Time</label>
            <input type="datetime-local" name="preparation_time" required
                   value="<?php echo e(date("Y-m-d\TH:i", strtotime($donation["preparation_time"]))); ?>">
        </div>

        <div class="form-group">
            <label>Consume Before Date & Time</label>
            <input type="datetime-local" name="consume_by" required
                   value="<?php echo e(date("Y-m-d\TH:i", strtotime($donation["consume_by"]))); ?>">
        </div>

        <div class="form-group">
            <label>Pickup Address</label>
            <textarea name="pickup_address" required><?php echo e($donation["pickup_address"]); ?></textarea>
        </div>

        <div class="form-group">
            <label>Contact Number</label>
            <input type="tel" name="contact_number" maxlength="10"
                   pattern="[0-9]{10}" required
                   value="<?php echo e($donation["contact_number"]); ?>">
        </div>

        <button type="submit" class="submit-btn">
            Update Donation
        </button>

        <a href="my-donations.php" class="back-btn">
            Back to My Donations
        </a>

    </form>

</div>
</section>

<footer class="footer">
    <p>© 2026 FoodBridge. All Rights Reserved.</p>
    <p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
