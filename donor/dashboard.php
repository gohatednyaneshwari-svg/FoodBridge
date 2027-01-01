
<?php
session_start();
require_once "../config/database.php";

// Check donor login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "donor"
) {
    header("Location: ../login.php");
    exit;
}

$donorId = (int) $_SESSION["user_id"];

// Get donor statistics
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM donations WHERE donor_id = ?"
);
$stmt->execute([$donorId]);
$totalDonations = $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM donations
     WHERE donor_id = ? AND status = 'available'"
);
$stmt->execute([$donorId]);
$availableDonations = $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM donations
     WHERE donor_id = ? AND status = 'delivered'"
);
$stmt->execute([$donorId]);
$completedDonations = $stmt->fetchColumn();

// Get recent donations
$stmt = $pdo->prepare(
    "SELECT id, food_name, quantity, unit, status, created_at
     FROM donations
     WHERE donor_id = ?
     ORDER BY created_at DESC
     LIMIT 5"
);
$stmt->execute([$donorId]);
$recentDonations = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Donor Dashboard - FoodBridge</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
.donor-dashboard {
    padding: 40px 0;
}

.donor-dashboard h1 {
    color: #176b45;
    margin-bottom: 10px;
}

.welcome {
    color: #555;
    font-size: 17px;
}

.dashboard-actions {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin: 25px 0;
}

.action-btn {
    display: inline-block;
    background: #218c5a;
    color: white;
    padding: 12px 20px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
}

.action-btn:hover {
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
    text-align: center;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

.stat-card h2 {
    color: #218c5a;
    font-size: 32px;
}

.table-container {
    overflow-x: auto;
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-top: 20px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #e9f7ef;
    color: #176b45;
}

.status {
    font-weight: bold;
    text-transform: capitalize;
}

@media(max-width:600px) {
    .table-container {
        padding: 10px;
    }
}
</style>

</head>

<body>

<!-- Navigation -->
<nav class="navbar">
    <div class="container">

        <a href="../index.php" class="logo">
            FoodBridge Donor
        </a>

        <a href="../logout.php" class="btn">
            Logout
        </a>

    </div>
</nav>


<!-- Dashboard -->
<section class="container donor-dashboard">

    <h1>Donor Dashboard</h1>

    <p class="welcome">
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>

    <p>Thank you for helping reduce food waste and feed people in need.</p>


    <!-- Dashboard Actions -->
    <div class="dashboard-actions">

        <a href="add-donation.php" class="action-btn">
            + Add Food Donation
        </a>

        <a href="my-donations.php" class="action-btn">
            My Donations
        </a>

    </div>


    <!-- Statistics -->
    <div class="stats">

        <div class="stat-card">
            <h2><?php echo (int)$totalDonations; ?></h2>
            <p>Total Donations</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$availableDonations; ?></h2>
            <p>Available Donations</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$completedDonations; ?></h2>
            <p>Completed Donations</p>
        </div>

    </div>


    <!-- Recent Donations -->
    <h2>Recent Donations</h2>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Food Name</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($recentDonations) > 0): ?>

                <?php foreach ($recentDonations as $donation): ?>

                    <tr>

                        <td>
                            <?php echo (int)$donation["id"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($donation["food_name"]); ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($donation["quantity"])
                                . " "
                                . htmlspecialchars($donation["unit"]);
                            ?>
                        </td>

                        <td class="status">
                            <?php echo htmlspecialchars($donation["status"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($donation["created_at"]); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5">
                        You have not added any food donations yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>


<!-- Footer -->
<footer class="footer">
    <p>© 2026 FoodBridge. All Rights Reserved.</p>
    <p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
