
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

// Count available food donations
$stmt = $pdo->query(
    "SELECT COUNT(*) FROM donations
     WHERE status = 'available'
     AND consume_by > NOW()"
);
$availableDonations = $stmt->fetchColumn();

// Count all requests made by this NGO
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM requests WHERE ngo_id = ?"
);
$stmt->execute([$ngoId]);
$totalRequests = $stmt->fetchColumn();

// Count pending requests
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM requests
     WHERE ngo_id = ? AND status = 'pending'"
);
$stmt->execute([$ngoId]);
$pendingRequests = $stmt->fetchColumn();

// Count approved requests
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM requests
     WHERE ngo_id = ? AND status = 'approved'"
);
$stmt->execute([$ngoId]);
$approvedRequests = $stmt->fetchColumn();

// Get recent available donations
$stmt = $pdo->query(
    "SELECT id, food_name, food_category, quantity,
            unit, consume_by
     FROM donations
     WHERE status = 'available'
     AND consume_by > NOW()
     ORDER BY created_at DESC
     LIMIT 5"
);
$recentDonations = $stmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>NGO Dashboard - FoodBridge</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
.dashboard {
    padding: 40px 0;
}

.dashboard h1 {
    color: #176b45;
    margin-bottom: 10px;
}

.welcome {
    color: #555;
    font-size: 17px;
}

.dashboard-buttons {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 22px;
}

.dashboard-btn {
    display: inline-block;
    background: #218c5a;
    color: white;
    padding: 12px 22px;
    border-radius: 6px;
    font-weight: bold;
}

.dashboard-btn:hover {
    background: #176b45;
    color: white;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
    text-align: center;
}

.stat-card h2 {
    color: #218c5a;
    font-size: 32px;
    margin-bottom: 8px;
}

.stat-card p {
    color: #555;
}

.section-title {
    margin: 30px 0 15px;
    color: #222;
}

.table-container {
    overflow-x: auto;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #e9f7ef;
    color: #176b45;
}

.empty-message {
    text-align: center;
    padding: 20px;
    color: #666;
}

@media(max-width:600px) {
    .dashboard {
        padding: 25px 0;
    }

    .table-container {
        padding: 10px;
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

<section class="container dashboard">

    <h1>NGO Dashboard</h1>

    <p class="welcome">
        Welcome, <?php echo e($_SESSION["full_name"]); ?>!
    </p>

    <div class="dashboard-buttons">
        <a href="donations.php" class="dashboard-btn">
            Browse Donations
        </a>

        <a href="my-requests.php" class="dashboard-btn">
            My Requests
        </a>
    </div>

    <div class="stats">

        <div class="stat-card">
            <h2><?php echo (int)$availableDonations; ?></h2>
            <p>Available Food Donations</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$totalRequests; ?></h2>
            <p>Total Requests</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$pendingRequests; ?></h2>
            <p>Pending Requests</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$approvedRequests; ?></h2>
            <p>Approved Requests</p>
        </div>

    </div>

    <h2 class="section-title">Recent Available Food Donations</h2>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Food Name</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Consume Before</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($recentDonations) > 0): ?>

                <?php foreach ($recentDonations as $donation): ?>
                    <tr>
                        <td><?php echo (int)$donation["id"]; ?></td>

                        <td><?php echo e($donation["food_name"]); ?></td>

                        <td><?php echo e($donation["food_category"]); ?></td>

                        <td>
                            <?php echo e($donation["quantity"]); ?>
                            <?php echo e($donation["unit"]); ?>
                        </td>

                        <td>
                            <?php echo e(date(
                                "d-m-Y h:i A",
                                strtotime($donation["consume_by"])
                            )); ?>
                        </td>

                        <td>Available</td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="empty-message">
                        No available food donations found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</section>

<footer class="footer">
    <p>© 2026 FoodBridge. All Rights Reserved.</p>
    <p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
