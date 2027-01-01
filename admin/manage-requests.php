
<?php
session_start();

require_once '../config/database.php';

// Check admin login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Fetch all food requests
try {
    $stmt = $pdo->prepare("
        SELECT
            r.id AS request_id,
            r.message,
            r.status AS request_status,
            r.requested_at,
            d.food_name,
            d.food_category,
            d.quantity,
            d.unit,
            d.status AS donation_status,
            donor.full_name AS donor_name,
            ngo.full_name AS ngo_name,
            ngo.email AS ngo_email
        FROM requests r
        INNER JOIN donations d ON r.donation_id = d.id
        INNER JOIN users donor ON d.donor_id = donor.id
        INNER JOIN users ngo ON r.ngo_id = ngo.id
        ORDER BY r.requested_at DESC
    ");

    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Unable to fetch request records.";
    $requests = [];
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function getStatusColor($status) {
    switch ($status) {
        case 'pending':
            return '#d97706';
        case 'approved':
            return '#16a34a';
        case 'rejected':
            return '#dc2626';
        case 'cancelled':
            return '#64748b';
        default:
            return '#64748b';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Requests - FoodBridge Admin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7f6;
            color: #333;
        }

        header {
            background: #166534;
            color: white;
            padding: 18px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h2 {
            margin: 0;
        }

        header a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .container {
            width: 94%;
            max-width: 1400px;
            margin: 30px auto;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #166534;
            text-decoration: none;
            font-weight: bold;
        }

        h1 {
            color: #166534;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 25px;
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        th {
            background: #ecfdf5;
            color: #166534;
        }

        tr:hover {
            background: #f9fafb;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            color: white;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .error {
            color: #b91c1c;
            background: #fee2e2;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #666;
            margin-top: 35px;
        }
    </style>
</head>

<body>

<header>
    <h2>FoodBridge Admin</h2>
    <a href="../logout.php">Logout</a>
</header>

<div class="container">

    <a class="back-link" href="dashboard.php">
        ← Back to Dashboard
    </a>

    <h1>Manage Food Requests</h1>

    <p class="subtitle">
        View and monitor all food requests submitted by NGO partners.
    </p>

    <?php if (isset($error)): ?>
        <div class="error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="table-box">

        <table>
            <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Food Name</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Donor Name</th>
                    <th>NGO Name</th>
                    <th>NGO Email</th>
                    <th>Request Date</th>
                    <th>Request Status</th>
                    <th>Donation Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($requests) > 0): ?>

                <?php foreach ($requests as $request): ?>

                    <tr>
                        <td><?php echo e($request['request_id']); ?></td>

                        <td>
                            <strong><?php echo e($request['food_name']); ?></strong>
                        </td>

                        <td><?php echo e($request['food_category']); ?></td>

                        <td>
                            <?php
                            echo e($request['quantity']) . ' ' .
                                 e($request['unit']);
                            ?>
                        </td>

                        <td><?php echo e($request['donor_name']); ?></td>

                        <td><?php echo e($request['ngo_name']); ?></td>

                        <td><?php echo e($request['ngo_email']); ?></td>

                        <td><?php echo e($request['requested_at']); ?></td>

                        <td>
                            <span class="status"
                                style="background: <?php echo e(getStatusColor($request['request_status'])); ?>">
                                <?php echo e(ucfirst($request['request_status'])); ?>
                            </span>
                        </td>

                        <td><?php echo e(ucwords(str_replace('_', ' ', $request['donation_status']))); ?></td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="10" class="empty">
                        No food requests found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

<footer>
    © 2026 FoodBridge. All Rights Reserved.
    <br><br>
    Share Food. Spread Happiness.
</footer>

</body>
</html>
