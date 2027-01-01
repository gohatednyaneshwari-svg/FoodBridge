
<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set("Asia/Kolkata");

// Only NGO users can access this page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "ngo"
) {
    header("Location: ../login.php");
    exit;
}

$ngoId = $_SESSION["user_id"];

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Handle pickup and delivery confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";
    $requestId = filter_input(
        INPUT_POST,
        "request_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (
        !$token ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $error = "Invalid request. Please try again.";

    } elseif (!$requestId || $requestId <= 0) {
        $error = "Invalid request ID.";

    } else {

        try {

            $pdo->beginTransaction();

            // Fetch and lock request and donation
            $stmt = $pdo->prepare(
                "SELECT
                    r.id,
                    r.status AS request_status,
                    d.id AS donation_id,
                    d.donor_id,
                    d.food_name,
                    d.status AS donation_status
                 FROM requests r
                 INNER JOIN donations d ON r.donation_id = d.id
                 WHERE r.id = ?
                   AND r.ngo_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([$requestId, $ngoId]);
            $record = $stmt->fetch();

            if (!$record) {

                throw new Exception("Request not found.");

            } elseif ($record["request_status"] !== "approved") {

                throw new Exception("Only approved requests can be updated.");

            } else {

                // Determine the requested action
                if ($action === "pickup") {

                    $oldStatus = "reserved";
                    $newStatus = "picked_up";
                    $successMessage = "Food pickup confirmed successfully!";

                    $notificationTitle = "Food Pickup Confirmed";

                    $notificationMessage =
                        "The NGO " .
                        ($_SESSION["full_name"] ?? "NGO Partner") .
                        " has confirmed pickup of your food donation: " .
                        $record["food_name"] . ".";

                } elseif ($action === "deliver") {

                    $oldStatus = "picked_up";
                    $newStatus = "delivered";
                    $successMessage = "Food delivery confirmed successfully!";

                    $notificationTitle = "Food Delivery Confirmed";

                    $notificationMessage =
                        "The NGO " .
                        ($_SESSION["full_name"] ?? "NGO Partner") .
                        " has confirmed delivery of your food donation: " .
                        $record["food_name"] . ".";

                } else {

                    throw new Exception("Invalid action.");
                }

                // Check current donation status
                if ($record["donation_status"] !== $oldStatus) {

                    throw new Exception(
                        "This donation cannot be updated in its current status."
                    );
                }

                // Update donation status
                $update = $pdo->prepare(
                    "UPDATE donations
                     SET status = ?
                     WHERE id = ?
                       AND status = ?"
                );

                $update->execute([
                    $newStatus,
                    $record["donation_id"],
                    $oldStatus
                ]);

                if ($update->rowCount() !== 1) {

                    throw new Exception(
                        "Donation status could not be updated."
                    );
                }

                // Send notification to donor
                $notify = $pdo->prepare(
                    "INSERT INTO notifications
                     (user_id, title, message)
                     VALUES (?, ?, ?)"
                );

                $notify->execute([
                    $record["donor_id"],
                    $notificationTitle,
                    $notificationMessage
                ]);

                // Save donation update and notification together
                $pdo->commit();

                $message = $successMessage;
            }

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

// Fetch NGO requests
$stmt = $pdo->prepare(
    "SELECT
        r.id AS request_id,
        r.message,
        r.status AS request_status,
        r.requested_at,
        d.id AS donation_id,
        d.food_name,
        d.food_category,
        d.quantity,
        d.unit,
        d.consume_by,
        d.status AS donation_status,
        d.pickup_address,
        d.contact_number,
        u.full_name AS donor_name
     FROM requests r
     INNER JOIN donations d ON r.donation_id = d.id
     INNER JOIN users u ON d.donor_id = u.id
     WHERE r.ngo_id = ?
     ORDER BY r.requested_at DESC"
);

$stmt->execute([$ngoId]);
$requests = $stmt->fetchAll();

// Count request statuses
$totalRequests = count($requests);
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

foreach ($requests as $request) {

    if ($request["request_status"] === "pending") {
        $pendingCount++;

    } elseif ($request["request_status"] === "approved") {
        $approvedCount++;

    } elseif ($request["request_status"] === "rejected") {
        $rejectedCount++;
    }
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Requests - FoodBridge</title>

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

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 18px;
    margin: 25px 0;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

.stat-card h2 {
    color: #218c5a;
    font-size: 30px;
}

.stat-card p {
    color: #555;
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
    min-width: 850px;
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
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
    text-transform: capitalize;
}

.pending {
    background: #fff4d6;
    color: #946200;
}

.approved {
    background: #e9f7ef;
    color: #176b45;
}

.rejected {
    background: #fdecec;
    color: #b42318;
}

.cancelled {
    background: #eeeeee;
    color: #555;
}

.pickup-details {
    background: #e9f7ef;
    border: 1px solid #b7dfc8;
    padding: 18px;
    border-radius: 8px;
    margin-top: 18px;
    line-height: 1.8;
}

.pickup-details h3 {
    color: #176b45;
    margin-bottom: 10px;
}

.action-btn {
    color: white;
    border: none;
    padding: 11px 18px;
    border-radius: 6px;
    cursor: pointer;
    margin-top: 12px;
    font-weight: bold;
}

.pickup-btn {
    background: #218c5a;
}

.pickup-btn:hover {
    background: #176b45;
}

.deliver-btn {
    background: #1769aa;
}

.deliver-btn:hover {
    background: #105184;
}

.message {
    background: #e9f7ef;
    color: #176b45;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.error {
    background: #fdecec;
    color: #b42318;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.empty-message {
    background: white;
    padding: 25px;
    border-radius: 8px;
    text-align: center;
    color: #666;
}

@media(max-width:600px) {

    .page-section {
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

        <a href="../index.php" class="logo">
            FoodBridge NGO
        </a>

        <a href="../logout.php" class="btn">
            Logout
        </a>

    </div>

</nav>

<section class="container page-section">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <h1>My Food Requests</h1>

    <p class="subtitle">
        View your food requests and confirm pickup and delivery.
    </p>

    <?php if ($message): ?>

        <div class="message">
            <?php echo e($message); ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="error">
            <?php echo e($error); ?>
        </div>

    <?php endif; ?>

    <div class="stats">

        <div class="stat-card">
            <h2><?php echo (int)$totalRequests; ?></h2>
            <p>Total Requests</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$pendingCount; ?></h2>
            <p>Pending</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$approvedCount; ?></h2>
            <p>Approved</p>
        </div>

        <div class="stat-card">
            <h2><?php echo (int)$rejectedCount; ?></h2>
            <p>Rejected</p>
        </div>

    </div>

    <h2 style="margin-bottom:15px;">
        Request History
    </h2>

    <?php if (count($requests) > 0): ?>

        <div class="table-container">

            <table>

                <thead>

                    <tr>
                        <th>Request ID</th>
                        <th>Food Name</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Donor</th>
                        <th>Requested On</th>
                        <th>Consume Before</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($requests as $request): ?>

                    <tr>

                        <td>
                            <?php echo (int)$request["request_id"]; ?>
                        </td>

                        <td>
                            <?php echo e($request["food_name"]); ?>
                        </td>

                        <td>
                            <?php echo e($request["food_category"]); ?>
                        </td>

                        <td>
                            <?php echo e($request["quantity"]); ?>
                            <?php echo e($request["unit"]); ?>
                        </td>

                        <td>
                            <?php echo e($request["donor_name"]); ?>
                        </td>

                        <td>
                            <?php echo e(date(
                                "d-m-Y h:i A",
                                strtotime($request["requested_at"])
                            )); ?>
                        </td>

                        <td>
                            <?php echo e(date(
                                "d-m-Y h:i A",
                                strtotime($request["consume_by"])
                            )); ?>
                        </td>

                        <td>

                            <span class="status <?php echo e($request["request_status"]); ?>">
                                <?php echo e($request["request_status"]); ?>
                            </span>

                        </td>

                    </tr>

                    <?php if ($request["request_status"] === "approved"): ?>

                    <tr>

                        <td colspan="8">

                            <div class="pickup-details">

                                <h3>Pickup and Delivery Details</h3>

                                <strong>Pickup Address:</strong>
                                <?php echo e($request["pickup_address"]); ?>

                                <br>

                                <strong>Donor Contact Number:</strong>
                                <?php echo e($request["contact_number"]); ?>

                                <br>

                                <strong>Donation Status:</strong>
                                <?php echo e($request["donation_status"]); ?>

                                <?php if ($request["donation_status"] === "reserved"): ?>

                                    <form method="POST"
                                          onsubmit="return confirm('Have you collected this food donation from the donor?');">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo e($_SESSION["csrf_token"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="request_id"
                                            value="<?php echo (int)$request["request_id"]; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="pickup"
                                        >

                                        <button
                                            type="submit"
                                            class="action-btn pickup-btn"
                                        >
                                            Mark as Picked Up
                                        </button>

                                    </form>

                                <?php elseif ($request["donation_status"] === "picked_up"): ?>

                                    <p>
                                        <strong>Pickup Confirmed Successfully!</strong>
                                    </p>

                                    <form method="POST"
                                          onsubmit="return confirm('Has this food been delivered to the needy people?');">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo e($_SESSION["csrf_token"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="request_id"
                                            value="<?php echo (int)$request["request_id"]; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="deliver"
                                        >

                                        <button
                                            type="submit"
                                            class="action-btn deliver-btn"
                                        >
                                            Mark as Delivered
                                        </button>

                                    </form>

                                <?php elseif ($request["donation_status"] === "delivered"): ?>

                                    <p>
                                        <strong>Food Delivered Successfully!</strong>
                                    </p>

                                    <p>
                                        Thank you for helping people in need.
                                    </p>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                    <?php endif; ?>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="empty-message">

            <h3>No Requests Found</h3>

            <p>
                You have not submitted any food donation requests yet.
            </p>

        </div>

    <?php endif; ?>

</section>

<footer class="footer">

    <p>© 2026 FoodBridge. All Rights Reserved.</p>

    <p>Share Food. Spread Happiness.</p>

</footer>

</body>
</html>

