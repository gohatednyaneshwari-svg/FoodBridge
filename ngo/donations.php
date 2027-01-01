
<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set("Asia/Kolkata");

// Only approved NGO users can access this page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "ngo"
) {
    header("Location: ../login.php");
    exit;
}

$ngoId = $_SESSION["user_id"];
$message = "";
$messageType = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle food request
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";
    } else {

        $donationId = filter_input(
            INPUT_POST,
            "donation_id",
            FILTER_VALIDATE_INT
        );

        if (!$donationId) {
            $message = "Invalid donation selected.";
            $messageType = "error";
        } else {

            try {
                $stmt = $pdo->prepare(
                    "SELECT id, donor_id, food_name
                     FROM donations
                     WHERE id = ?
                     AND status = 'available'
                     AND consume_by > NOW()"
                );

                $stmt->execute([$donationId]);
                $donation = $stmt->fetch();

                if (!$donation) {
                    $message = "This donation is no longer available.";
                    $messageType = "error";

                } elseif ((int)$donation["donor_id"] === (int)$ngoId) {
                    $message = "You cannot request your own donation.";
                    $messageType = "error";

                } else {

                    $check = $pdo->prepare(
                        "SELECT id FROM requests
                         WHERE donation_id = ?
                         AND ngo_id = ?"
                    );

                    $check->execute([$donationId, $ngoId]);

                    if ($check->fetch()) {
                        $message = "You have already requested this donation.";
                        $messageType = "error";

                    } else {

                        $requestMessage = "We would like to request this food donation for our NGO.";

                        // Insert food request
                        $insert = $pdo->prepare(
                            "INSERT INTO requests
                             (donation_id, ngo_id, message, status)
                             VALUES (?, ?, ?, 'pending')"
                        );

                        $insert->execute([
                            $donationId,
                            $ngoId,
                            $requestMessage
                        ]);

                        // Send notification to the donor
                        $ngoName = $_SESSION["full_name"] ?? "An NGO";

                        try {
                            $notify = $pdo->prepare(
                                "INSERT INTO notifications
                                 (user_id, title, message)
                                 VALUES (?, ?, ?)"
                            );

                            $notify->execute([
                                $donation["donor_id"],
                                "New Food Request",
                                $ngoName . " has requested your food donation: " .
                                $donation["food_name"] . "."
                            ]);

                        } catch (PDOException $notificationError) {
                            // Request remains successful even if notification fails
                            error_log(
                                "Notification Error: " .
                                $notificationError->getMessage()
                            );
                        }

                        $message = "Food donation request submitted successfully!";
                        $messageType = "success";
                    }
                }

            } catch (PDOException $e) {
                error_log("Food Request Error: " . $e->getMessage());
                $message = "Unable to submit request. Please try again.";
                $messageType = "error";
            }
        }
    }
}

// Search and category filter
$search = trim($_GET["search"] ?? "");
$category = trim($_GET["category"] ?? "");

$allowedCategories = [
    "Cooked Food",
    "Packaged Food",
    "Fruits",
    "Vegetables",
    "Bakery Items",
    "Other"
];

if (!in_array($category, $allowedCategories, true)) {
    $category = "";
}

// Fetch available donations with search and filter
$sql = "SELECT d.id, d.food_name, d.food_category,
               d.description, d.quantity, d.unit,
               d.preparation_time, d.consume_by,
               u.full_name AS donor_name
        FROM donations d
        INNER JOIN users u ON d.donor_id = u.id
        WHERE d.status = 'available'
        AND d.consume_by > NOW()
        AND d.donor_id != ?";

$params = [$ngoId];

if ($search !== "") {
    $sql .= " AND d.food_name LIKE ?";
    $params[] = "%" . $search . "%";
}

if ($category !== "") {
    $sql .= " AND d.food_category = ?";
    $params[] = $category;
}

$sql .= " ORDER BY d.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$donations = $stmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Browse Donations - FoodBridge</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
.page-section {
    padding: 40px 0;
}

.page-section h1 {
    color: #176b45;
    margin-bottom: 8px;
}

.subtitle {
    color: #666;
    margin-bottom: 25px;
}

.back-link {
    display: inline-block;
    margin-bottom: 20px;
    font-weight: bold;
}

.filter-box {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
    margin-bottom: 25px;
}

.filter-box h3 {
    color: #176b45;
    margin-bottom: 15px;
}

.filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto auto;
    gap: 12px;
}

.filter-form input,
.filter-form select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}

.search-btn,
.reset-btn {
    padding: 12px 20px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    text-align: center;
    font-weight: bold;
    cursor: pointer;
}

.search-btn {
    background: #218c5a;
    color: white;
}

.reset-btn {
    background: #eeeeee;
    color: #333;
}

.donation-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 22px;
}

.donation-card {
    background: white;
    padding: 24px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

.donation-card h2 {
    color: #176b45;
    font-size: 22px;
    margin-bottom: 12px;
}

.donation-card p {
    margin: 9px 0;
    color: #555;
}

.donation-card strong {
    color: #333;
}

.status {
    display: inline-block;
    background: #e9f7ef;
    color: #176b45;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
    margin: 10px 0;
}

.request-form {
    margin-top: 18px;
}

.request-btn {
    width: 100%;
    background: #218c5a;
    color: white;
    border: none;
    padding: 12px;
    border-radius: 6px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.request-btn:hover,
.search-btn:hover {
    background: #176b45;
}

.message {
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 22px;
}

.success {
    background: #e9f7ef;
    color: #176b45;
}

.error {
    background: #fdecec;
    color: #b42318;
}

.empty-message {
    background: white;
    padding: 25px;
    border-radius: 8px;
    text-align: center;
    color: #666;
}

.result-count {
    margin-bottom: 18px;
    color: #555;
    font-weight: bold;
}

@media(max-width:700px) {
    .filter-form {
        grid-template-columns: 1fr;
    }

    .page-section {
        padding: 25px 0;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="container">
        <a href="../index.php" class="logo">FoodBridge NGO</a>
        <a href="../logout.php" class="btn">Logout</a>
    </div>
</nav>

<section class="container page-section">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <h1>Available Food Donations</h1>

    <p class="subtitle">
        Explore available food donations and request food for your NGO.
    </p>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo e($messageType); ?>">
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <!-- Search and Filter Form -->
    <div class="filter-box">

        <h3>Search & Filter Donations</h3>

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search food name..."
                value="<?php echo e($search); ?>"
            >

            <select name="category">
                <option value="">All Categories</option>

                <?php foreach ($allowedCategories as $cat): ?>
                    <option
                        value="<?php echo e($cat); ?>"
                        <?php echo ($category === $cat) ? "selected" : ""; ?>
                    >
                        <?php echo e($cat); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit" class="search-btn">
                Search
            </button>

            <a href="donations.php" class="reset-btn">
                Reset
            </a>

        </form>

    </div>

    <p class="result-count">
        <?php echo count($donations); ?> donation(s) found
    </p>

    <?php if (count($donations) > 0): ?>

        <div class="donation-grid">

            <?php foreach ($donations as $donation): ?>

                <div class="donation-card">

                    <h2><?php echo e($donation["food_name"]); ?></h2>

                    <span class="status">Available</span>

                    <p>
                        <strong>Category:</strong>
                        <?php echo e($donation["food_category"]); ?>
                    </p>

                    <p>
                        <strong>Description:</strong>
                        <?php echo e($donation["description"]); ?>
                    </p>

                    <p>
                        <strong>Quantity:</strong>
                        <?php echo e($donation["quantity"]); ?>
                        <?php echo e($donation["unit"]); ?>
                    </p>

                    <p>
                        <strong>Prepared On:</strong>
                        <?php echo e(date(
                            "d-m-Y h:i A",
                            strtotime($donation["preparation_time"])
                        )); ?>
                    </p>

                    <p>
                        <strong>Consume Before:</strong>
                        <?php echo e(date(
                            "d-m-Y h:i A",
                            strtotime($donation["consume_by"])
                        )); ?>
                    </p>

                    <p>
                        <strong>Donor:</strong>
                        <?php echo e($donation["donor_name"]); ?>
                    </p>

                    <form method="POST" class="request-form">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo e($_SESSION["csrf_token"]); ?>"
                        >

                        <input
                            type="hidden"
                            name="donation_id"
                            value="<?php echo (int)$donation["id"]; ?>"
                        >

                        <button type="submit" class="request-btn">
                            Request Food
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-message">
            <h3>No Matching Donations Found</h3>
            <p>Try another food name or select a different category.</p>
        </div>

    <?php endif; ?>

</section>

<footer class="footer">
    <p>© 2026 FoodBridge. All Rights Reserved.</p>
    <p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
