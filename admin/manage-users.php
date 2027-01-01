
<?php
session_start();
require_once "../config/database.php";

// Check admin login
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Handle user actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $message = "Invalid request. Please try again.";
        $messageType = "error";

    } else {

        $userId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);
        $action = $_POST["action"] ?? "";

        $allowedActions = [
            "approve",
            "reject",
            "suspend",
            "reactivate"
        ];

        if (!$userId || !in_array($action, $allowedActions, true)) {

            $message = "Invalid user or action.";
            $messageType = "error";

        } else {

            $statusMap = [
                "approve" => ["pending", "approved"],
                "reject" => ["pending", "rejected"],
                "suspend" => ["approved", "suspended"],
                "reactivate" => ["suspended", "approved"]
            ];

            [$oldStatus, $newStatus] = $statusMap[$action];

            $stmt = $pdo->prepare(
                "UPDATE users
                 SET status = ?
                 WHERE id = ?
                 AND status = ?
                 AND role IN ('donor', 'ngo')"
            );

            $stmt->execute([
                $newStatus,
                $userId,
                $oldStatus
            ]);

            if ($stmt->rowCount() > 0) {

                $message = "User account " . $newStatus . " successfully.";
                $messageType = "success";

            } else {

                $message = "User not found or action already processed.";
                $messageType = "error";
            }
        }
    }
}

// Get all donor and NGO users
$stmt = $pdo->query(
    "SELECT id, full_name, email, phone, role, status, created_at
     FROM users
     WHERE role IN ('donor', 'ngo')
     ORDER BY created_at DESC"
);

$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Users - FoodBridge</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>

body {
    font-family: Arial, sans-serif;
    background: #f4f7f5;
}

.manage-container {
    width: 92%;
    max-width: 1200px;
    margin: 40px auto;
}

.manage-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.manage-header h1 {
    color: #176b45;
}

.back-btn {
    background: #555;
    color: white;
    padding: 10px 18px;
    border-radius: 5px;
    text-decoration: none;
}

.message {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.success {
    background: #d4edda;
    color: #155724;
}

.error {
    background: #f8d7da;
    color: #721c24;
}

.table-wrapper {
    background: white;
    padding: 20px;
    border-radius: 10px;
    overflow-x: auto;
    box-shadow: 0 3px 12px rgba(0,0,0,.07);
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

.role {
    text-transform: capitalize;
    font-weight: bold;
}

.status {
    font-weight: bold;
    text-transform: capitalize;
}

.pending-status {
    color: #b7791f;
}

.approved-status {
    color: #218c5a;
}

.rejected-status {
    color: #dc3545;
}

.suspended-status {
    color: #9b2c2c;
}

.action-form {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.action-btn {
    border: none;
    padding: 8px 11px;
    border-radius: 5px;
    color: white;
    cursor: pointer;
}

.approve-btn {
    background: #218c5a;
}

.reject-btn {
    background: #dc3545;
}

.suspend-btn {
    background: #e09b20;
}

.reactivate-btn {
    background: #218c5a;
}

.empty-message {
    text-align: center;
    padding: 30px;
    color: #666;
}

@media(max-width:600px) {
    .manage-container {
        width: 95%;
        margin: 20px auto;
    }

    .table-wrapper {
        padding: 10px;
    }
}

</style>

</head>

<body>

<div class="manage-container">

    <div class="manage-header">

        <h1>Manage User Accounts</h1>

        <a href="dashboard.php" class="back-btn">
            Back to Dashboard
        </a>

    </div>


    <?php if ($message !== ""): ?>

        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>


    <div class="table-wrapper">

        <h2>All User Accounts</h2>
        <br>

        <?php if (count($users) > 0): ?>

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registration Date</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

            <?php foreach ($users as $user): ?>

                <tr>

                    <td>
                        <?= (int)$user["id"] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($user["full_name"]) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($user["email"]) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($user["phone"]) ?>
                    </td>

                    <td class="role">
                        <?= htmlspecialchars($user["role"]) ?>
                    </td>

                    <td class="status <?= htmlspecialchars($user["status"]) ?>-status">
                        <?= htmlspecialchars(ucfirst($user["status"])) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($user["created_at"]) ?>
                    </td>

                    <td>

                    <form method="POST" class="action-form"
                          onsubmit="return confirm('Are you sure?');">

                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                        <input type="hidden" name="user_id"
                               value="<?= (int)$user["id"] ?>">

                        <?php if ($user["status"] === "pending"): ?>

                            <button type="submit" name="action"
                                    value="approve" class="action-btn approve-btn">
                                Approve
                            </button>

                            <button type="submit" name="action"
                                    value="reject" class="action-btn reject-btn">
                                Reject
                            </button>

                        <?php elseif ($user["status"] === "approved"): ?>

                            <button type="submit" name="action"
                                    value="suspend" class="action-btn suspend-btn">
                                Suspend
                            </button>

                        <?php elseif ($user["status"] === "suspended"): ?>

                            <button type="submit" name="action"
                                    value="reactivate" class="action-btn reactivate-btn">
                                Reactivate
                            </button>

                        <?php else: ?>

                            <span>No Action</span>

                        <?php endif; ?>

                    </form>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

        <?php else: ?>

            <div class="empty-message">
                <h3>No Users Found</h3>
                <p>No donor or NGO accounts are available.</p>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
