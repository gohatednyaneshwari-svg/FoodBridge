
<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set("Asia/Kolkata");

// Only donor can access this page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "donor"
) {
    header("Location: ../login.php");
    exit;
}

$donorId = (int) $_SESSION["user_id"];
$message = "";
$messageType = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle approve or reject action
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";
    $requestId = filter_input(
        INPUT_POST,
        "request_id",
        FILTER_VALIDATE_INT
    );
    $action = $_POST["action"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } elseif (!$requestId || !in_array($action, ["approve", "reject"], true)) {
        $message = "Invalid action selected.";
        $messageType = "error";

    } else {

        try {
            $pdo->beginTransaction();

            // Verify that this request belongs to the donor
            $stmt = $pdo->prepare(
                "SELECT r.id, r.donation_id, r.status,
                        r.ngo_id,
                        d.status AS donation_status,
                        d.consume_by,
                        d.food_name
                 FROM requests r
                 INNER JOIN donations d ON r.donation_id = d.id
                 WHERE r.id = ?
                 AND d.donor_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([$requestId, $donorId]);
            $request = $stmt->fetch();

            if (!$request || $request["status"] !== "pending") {

                $pdo->rollBack();
                $message = "Request not found or already processed.";
                $messageType = "error";

            } elseif ($action === "approve") {

                if (
                    $request["donation_status"] !== "available" ||
                    strtotime($request["consume_by"]) <= time()
                ) {
                    $pdo->rollBack();
                    $message = "This donation is no longer available for approval.";
                    $messageType = "error";

                } else {

                    // Approve selected NGO request
                    $update = $pdo->prepare(
                        "UPDATE requests
                         SET status = 'approved'
                         WHERE id = ? AND status = 'pending'"
                    );
                    $update->execute([$requestId]);

                    // Reserve the donation
                    $updateDonation = $pdo->prepare(
                        "UPDATE donations
                         SET status = 'reserved'
                         WHERE id = ?
                         AND donor_id = ?
                         AND status = 'available'"
                    );

                    $updateDonation->execute([
                        $request["donation_id"],
                        $donorId
                    ]);

                    if ($updateDonation->rowCount() !== 1) {
                        throw new Exception("Donation could not be reserved.");
                    }

                    // Notify approved NGO
                    $notifyApproved = $pdo->prepare(
                        "INSERT INTO notifications
                         (user_id, title, message)
                         VALUES (?, ?, ?)"
                    );

                    $notifyApproved->execute([
                        $request["ngo_id"],
                        "Food Request Approved",
                        "Your request for " . $request["food_name"] .
                        " has been approved by the donor."
                    ]);

                    // Find other pending requests for this donation
                    $otherRequests = $pdo->prepare(
                        "SELECT id, ngo_id
                         FROM requests
                         WHERE donation_id = ?
                         AND id != ?
                         AND status = 'pending'"
                    );

                    $otherRequests->execute([
                        $request["donation_id"],
                        $requestId
                    ]);

                    $rejectedRequests = $otherRequests->fetchAll();

                    // Reject other pending requests
                    $rejectOthers = $pdo->prepare(
                        "UPDATE requests
                         SET status = 'rejected'
                         WHERE donation_id = ?
                         AND id != ?
                         AND status = 'pending'"
                    );

                    $rejectOthers->execute([
                        $request["donation_id"],
                        $requestId
                    ]);

                    // Notify other NGOs whose requests were rejected
                    $notifyRejected = $pdo->prepare(
                        "INSERT INTO notifications
                         (user_id, title, message)
                         VALUES (?, ?, ?)"
                    );

                    foreach ($rejectedRequests as $otherRequest) {
                        $notifyRejected->execute([
                            $otherRequest["ngo_id"],
                            "Food Request Rejected",
                            "Your request for " . $request["food_name"] .
                            " was not approved because another NGO's request was accepted."
                        ]);
                    }

                    $pdo->commit();

                    $message = "NGO request approved successfully. Donation reserved.";
                    $messageType = "success";
                }

            } else {

                // Reject selected request
                $update = $pdo->prepare(
                    "UPDATE requests
                     SET status = 'rejected'
                     WHERE id = ? AND status = 'pending'"
                );
                $update->execute([$requestId]);

                // Notify rejected NGO
                $notify = $pdo->prepare(
                    "INSERT INTO notifications
                     (user_id, title, message)
                     VALUES (?, ?, ?)"
                );

                $notify->execute([
                    $request["ngo_id"],
                    "Food Request Rejected",
                    "Your request for " . $request["food_name"] .
                    " has been rejected by the donor."
                ]);

                $pdo->commit();

                $message = "NGO request rejected successfully.";
                $messageType = "success";
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Request Processing Error: " . $e->getMessage());

            $message = "Unable to process the request. Please try again.";
            $messageType = "error";
        }
    }
}

// Fetch requests received for this donor's donations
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
        d.status AS donation_status,
        u.full_name AS ngo_name,
        u.email AS ngo_email,
        u.phone AS ngo_phone
     FROM requests r
     INNER JOIN donations d ON r.donation_id = d.id
     INNER JOIN users u ON r.ngo_id = u.id
     WHERE d.donor_id = ?
     ORDER BY r.requested_at DESC"
);

$stmt->execute([$donorId]);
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
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Food Requests - FoodBridge</title>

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

.request-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
}

.request-card {
    background: white;
    padding: 23px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

.request-card h2 {
    color: #176b45;
    margin-bottom: 12px;
}

.request-card p {
    margin: 9px 0;
    color: #555;
    overflow-wrap: anywhere;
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

.action-buttons {
    display: flex;
    gap: 10px;
    margin-top: 18px;
}

.action-buttons button {
    flex: 1;
    padding: 11px;
    border: none;
    border-radius: 6px;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

.approve-btn {
    background: #218c5a;
}

.approve-btn:hover {
    background: #176b45;
}

.reject-btn {
    background: #c0392b;
}

.reject-btn:hover {
    background: #922b21;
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

@media(max-width:600px) {
    .page-section {
        padding: 25px 0;
    }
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

<section class="container page-section">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <h1>Manage Food Requests</h1>

    <p class="subtitle">
        View NGO requests received for your food donations.
    </p>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo e($messageType); ?>">
            <?php echo e($message); ?>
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

    <h2 style="margin-bottom:15px;">Received Requests</h2>

    <?php if (count($requests) > 0): ?>

        <div class="request-grid">

            <?php foreach ($requests as $request): ?>

                <div class="request-card">

                    <h2><?php echo e($request["food_name"]); ?></h2>

                    <p>
                        <strong>NGO Name:</strong>
                        <?php echo e($request["ngo_name"]); ?>
                    </p>

                    <p>
                        <strong>NGO Email:</strong>
                        <?php echo e($request["ngo_email"]); ?>
                    </p>

                    <p>
                        <strong>NGO Phone:</strong>
                        <?php echo e($request["ngo_phone"]); ?>
                    </p>

                    <p>
                        <strong>Category:</strong>
                        <?php echo e($request["food_category"]); ?>
                    </p>

                    <p>
                        <strong>Quantity:</strong>
                        <?php echo e($request["quantity"]); ?>
                        <?php echo e($request["unit"]); ?>
                    </p>

                    <p>
                        <strong>Request Message:</strong>
                        <?php echo e($request["message"]); ?>
                    </p>

                    <p>
                        <strong>Requested On:</strong>
                        <?php echo e(date(
                            "d-m-Y h:i A",
                            strtotime($request["requested_at"])
                        )); ?>
                    </p>

                    <p>
                        <strong>Donation Status:</strong>
                        <?php echo e($request["donation_status"]); ?>
                    </p>

                    <p>
                        <strong>Request Status:</strong>
                        <span class="status <?php echo e($request["request_status"]); ?>">
                            <?php echo e($request["request_status"]); ?>
                        </span>
                    </p>

                    <?php if (
                        $request["request_status"] === "pending" &&
                        $request["donation_status"] === "available"
                    ): ?>

                        <div class="action-buttons">

                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="csrf_token"
                                    value="<?php echo e($_SESSION["csrf_token"]); ?>">

                                <input type="hidden" name="request_id"
                                    value="<?php echo (int)$request["request_id"]; ?>">

                                <button type="submit" name="action"
                                    value="approve" class="approve-btn"
                                    style="width:100%;"
                                    onclick="return confirm('Are you sure you want to approve this NGO request?');">
                                    Approve
                                </button>
                            </form>

                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="csrf_token"
                                    value="<?php echo e($_SESSION["csrf_token"]); ?>">

                                <input type="hidden" name="request_id"
                                    value="<?php echo (int)$request["request_id"]; ?>">

                                <button type="submit" name="action"
                                    value="reject" class="reject-btn"
                                    style="width:100%;"
                                    onclick="return confirm('Are you sure you want to reject this NGO request?');">
                                    Reject
                                </button>
                            </form>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-message">
            <h3>No Requests Received</h3>
            <p>No NGO has requested your food donations yet.</p>
        </div>

    <?php endif; ?>

</section>

<footer class="footer">
    <p>© 2026 FoodBridge. All Rights Reserved.</p>
    <p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
