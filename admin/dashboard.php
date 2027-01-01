
<?php
session_start();
require_once "../config/database.php";

// Only admin can access this page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Get dashboard statistics
$totalUsers = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role IN ('donor','ngo')"
)->fetchColumn();

$totalDonors = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role='donor'"
)->fetchColumn();

$totalNGOs = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role='ngo'"
)->fetchColumn();

$pendingUsers = $pdo->query(
    "SELECT COUNT(*) FROM users
     WHERE status='pending'
     AND role IN ('donor','ngo')"
)->fetchColumn();

$totalDonations = $pdo->query(
    "SELECT COUNT(*) FROM donations"
)->fetchColumn();

// Total Food Requests
$totalRequests = $pdo->query(
    "SELECT COUNT(*) FROM requests"
)->fetchColumn();

// Get pending registrations
$stmt = $pdo->query(
    "SELECT id, full_name, email, phone, role, created_at
     FROM users
     WHERE status='pending'
     AND role IN ('donor','ngo')
     ORDER BY created_at DESC"
);

$pendingList = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard - FoodBridge</title>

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

/* Management Buttons */
.manage-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 20px;
}

.manage-btn {
    display: inline-block;
    background: #218c5a;
    color: white;
    padding: 12px 22px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
    transition: 0.3s;
}

.manage-btn:hover {
    background: #176b45;
    color: white;
}

/* Dashboard Statistics */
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

/* Pending Registration Table */
.table-container {
    overflow-x: auto;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
    margin-top: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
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

.pending {
    color: #b7791f;
    font-weight: bold;
}

.section-title {
    margin-top: 35px;
    color: #222;
}

@media(max-width:600px) {

    .table-container {
        padding: 10px;
    }

    .dashboard {
        padding: 25px 0;
    }

    .manage-buttons {
        flex-direction: column;
    }

    .manage-btn {
        text-align: center;
    }
}

</style>

</head>

<body>

<!-- Navigation Bar -->
<nav class="navbar">

    <div class="container">

        <a href="../index.php" class="logo">
            FoodBridge Admin
        </a>

        <a href="../logout.php" class="btn">
            Logout
        </a>

    </div>

</nav>


<!-- Dashboard Section -->
<section class="container dashboard">

    <h1>Admin Dashboard</h1>

    <p class="welcome">
        Welcome,
        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
    </p>


    <!-- Admin Management Buttons -->
    <div class="manage-buttons">

        <a href="manage-users.php" class="manage-btn">
            Manage Users
        </a>

        <a href="manage-donations.php" class="manage-btn">
            Manage Food Donations
        </a>

        <a href="manage-requests.php" class="manage-btn">
            Manage Food Requests
        </a>

    </div>


    <!-- Dashboard Statistics -->
    <div class="stats">

        <div class="stat-card">
            <h2><?php echo (int)$totalUsers; ?></h2>
            <p>Total Users</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$totalDonors; ?></h2>
            <p>Food Donors</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$totalNGOs; ?></h2>
            <p>NGO Partners</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$pendingUsers; ?></h2>
            <p>Pending Approvals</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$totalDonations; ?></h2>
            <p>Total Donations</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$totalRequests; ?></h2>
            <p>Total Food Requests</p>
        </div>

    </div>


    <!-- Pending Registrations -->
    <h2 class="section-title">
        Pending User Registrations
    </h2>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($pendingList) > 0): ?>

                    <?php foreach ($pendingList as $user): ?>

                        <tr>

                            <td>
                                <?php echo (int)$user["id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user["phone"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(ucfirst($user["role"])); ?>
                            </td>

                            <td class="pending">
                                Pending
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">
                            No pending registrations found.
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
