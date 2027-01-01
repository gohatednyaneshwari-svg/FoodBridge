
<?php
session_start();
require_once "config/database.php";

date_default_timezone_set("Asia/Kolkata");

// Check login
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$message = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Mark notification as read
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $message = "Invalid request. Please refresh the page.";
    } else {

        $notificationId = filter_input(
            INPUT_POST,
            "notification_id",
            FILTER_VALIDATE_INT
        );

        if ($notificationId) {
            $stmt = $pdo->prepare(
                "UPDATE notifications
                 SET is_read = 1
                 WHERE id = ? AND user_id = ?"
            );

            $stmt->execute([$notificationId, $userId]);
            $message = "Notification marked as read.";
        }
    }
}

// Fetch notifications
$stmt = $pdo->prepare(
    "SELECT id, title, message, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

// Count unread notifications
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM notifications
     WHERE user_id = ? AND is_read = 0"
);

$stmt->execute([$userId]);
$unreadCount = (int)$stmt->fetchColumn();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Notifications - FoodBridge</title>

<link rel="stylesheet" href="assets/css/style.css">

<style>
.page-section {
    padding: 40px 0;
}

.page-section h1 {
    color: #176b45;
    margin-bottom: 10px;
}

.subtitle {
    color: #666;
    margin-bottom: 25px;
}

.notification-card {
    background: white;
    padding: 20px;
    margin-bottom: 15px;
    border-radius: 9px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
    border-left: 5px solid #218c5a;
}

.notification-card.unread {
    background: #f0faf4;
}

.notification-card h3 {
    color: #176b45;
    margin-bottom: 8px;
}

.notification-card p {
    color: #555;
    margin-bottom: 10px;
}

.notification-date {
    color: #888;
    font-size: 13px;
}

.unread-label {
    color: #218c5a;
    font-size: 13px;
    font-weight: bold;
}

.read-label {
    color: #888;
    font-size: 13px;
}

.read-btn {
    background: #218c5a;
    color: white;
    border: none;
    padding: 9px 15px;
    border-radius: 5px;
    margin-top: 12px;
    cursor: pointer;
}

.empty-message {
    background: white;
    padding: 30px;
    text-align: center;
    border-radius: 8px;
    color: #666;
}

.message {
    background: #e9f7ef;
    color: #176b45;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.back-link {
    display: inline-block;
    margin-bottom: 20px;
    font-weight: bold;
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo">FoodBridge</a>
        <a href="logout.php" class="btn">Logout</a>
    </div>
</nav>

<section class="container page-section">

    <a href="<?php
        echo $_SESSION["role"] === "admin"
            ? "admin/dashboard.php"
            : ($_SESSION["role"] === "donor"
                ? "donor/dashboard.php"
                : "ngo/dashboard.php");
    ?>" class="back-link">
        ← Back to Dashboard
    </a>

    <h1>My Notifications 🔔</h1>

    <p class="subtitle">
        View your latest FoodBridge updates and activities.
    </p>

    <p>
        <strong>Unread Notifications:</strong>
        <?php echo $unreadCount; ?>
    </p>

    <?php if ($message !== ""): ?>
        <div class="message"><?php echo e($message); ?></div>
    <?php endif; ?>

    <?php if (count($notifications) > 0): ?>

        <?php foreach ($notifications as $notification): ?>

            <div class="notification-card <?php
                echo $notification["is_read"] ? "" : "unread";
            ?>">

                <h3><?php echo e($notification["title"]); ?></h3>

                <p><?php echo e($notification["message"]); ?></p>

                <div class="<?php
                    echo $notification["is_read"]
                        ? "read-label"
                        : "unread-label";
                ?>">
                    <?php
                    echo $notification["is_read"]
                        ? "Read"
                        : "Unread";
                    ?>
                </div>

                <div class="notification-date">
                    <?php
                    echo e(date(
                        "d-m-Y h:i A",
                        strtotime($notification["created_at"])
                    ));
                    ?>
                </div>

                <?php if (!$notification["is_read"]): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo e($_SESSION["csrf_token"]); ?>"
                        >

                        <input
                            type="hidden"
                            name="notification_id"
                            value="<?php echo (int)$notification["id"]; ?>"
                        >

                        <button type="submit" class="read-btn">
                            Mark as Read
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-message">
            <h3>No Notifications Yet</h3>
            <p>Your FoodBridge notifications will appear here.</p>
        </div>

    <?php endif; ?>

</section>

<footer class="footer">
    <p>© 2026 FoodBridge. All Rights Reserved.</p>
    <p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
