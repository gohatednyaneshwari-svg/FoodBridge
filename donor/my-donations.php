
<?php
session_start();
require_once "../config/database.php";

// Only donor can access this page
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

$message = "";

// Handle donation cancellation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $message = "Invalid request. Please try again.";
    } else {

        $donationId = filter_input(INPUT_POST, "donation_id", FILTER_VALIDATE_INT);

        if (!$donationId) {
            $message = "Invalid donation selected.";
        } else {
            $cancelStmt = $pdo->prepare(
                "UPDATE donations
                 SET status = 'cancelled'
                 WHERE id = ?
                 AND donor_id = ?
                 AND status = 'available'"
            );

            $cancelStmt->execute([
                $donationId,
                $_SESSION["user_id"]
            ]);

            if ($cancelStmt->rowCount() > 0) {
                $message = "Food donation cancelled successfully!";
            } else {
                $message = "This donation cannot be cancelled.";
            }
        }
    }
}

// Show update success message
if (isset($_GET["updated"]) && $_GET["updated"] == "1") {
    $message = "Food donation updated successfully!";
}

// Fetch donor's donations
$stmt = $pdo->prepare(
    "SELECT * FROM donations
     WHERE donor_id = ?
     ORDER BY created_at DESC"
);
$stmt->execute([$_SESSION["user_id"]]);
$donations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Donations - FoodBridge</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
.page {
    padding: 40px 0;
}
.page h1 {
    color: #176b45;
    margin-bottom: 10px;
}
.subtitle {
    color: #666;
    margin-bottom: 25px;
}
.back-btn {
    display: inline-block;
    background: #218c5a;
    color: white;
    padding: 10px 20px;
    border-radius: 6px;
    margin-bottom: 25px;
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
    min-width: 950px;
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
.status {
    font-weight: bold;
}
.message {
    padding: 12px;
    margin-bottom: 20px;
    background: #e9f7ef;
    color: #176b45;
    border-radius: 6px;
}
.cancel-btn {
    background: #dc3545;
    color: white;
    border: none;
    padding: 8px 13px;
    border-radius: 5px;
    cursor: pointer;
}
.edit-btn {
    display: inline-block;
    background: #218c5a;
    color: white;
    padding: 8px 13px;
    border-radius: 5px;
    text-decoration: none;
    margin-bottom: 6px;
}
.cancel-btn:hover {
    background: #b02a37;
}
.edit-btn:hover {
    background: #176b45;
}
.disabled-text {
    color: #888;
}
.empty {
    text-align: center;
    padding: 25px;
    color: #666;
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

    <h1>My Food Donations</h1>
    <p class="subtitle">
        View and manage all the food donations you have shared.
    </p>

    <a href="dashboard.php" class="back-btn">
        Back to Dashboard
    </a>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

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
                    <th>Date Added</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($donations) > 0): ?>

                    <?php foreach ($donations as $donation): ?>
                    <tr>
                        <td><?php echo (int)$donation["id"]; ?></td>

                        <td>
                            <?php echo htmlspecialchars($donation["food_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($donation["food_category"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($donation["quantity"] . " " . $donation["unit"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($donation["consume_by"]); ?>
                        </td>

                        <td class="status">
                            <?php echo htmlspecialchars(ucfirst($donation["status"])); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($donation["created_at"]); ?>
                        </td>

                        <td>
                            <?php if ($donation["status"] === "available"): ?>

                                <a class="edit-btn"
                                   href="edit-donation.php?id=<?php echo (int)$donation["id"]; ?>">
                                    Edit
                                </a>

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to cancel this food donation?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <input type="hidden" name="donation_id"
                                           value="<?php echo (int)$donation["id"]; ?>">

                                    <button type="submit" class="cancel-btn">
                                        Cancel
                                    </button>
                                </form>

                            <?php else: ?>

                                <span class="disabled-text">No Action</span>

                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            You have not added any food donations yet.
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
