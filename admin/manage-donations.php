
<?php
session_start();

require_once '../config/database.php';

// Check admin login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Fetch all donations with donor details
try {
    $stmt = $pdo->prepare("
        SELECT 
            d.id,
            d.food_name,
            d.food_category,
            d.description,
            d.quantity,
            d.unit,
            d.preparation_time,
            d.consume_by,
            d.pickup_address,
            d.contact_number,
            d.status,
            d.created_at,
            u.full_name AS donor_name,
            u.email AS donor_email
        FROM donations d
        INNER JOIN users u ON d.donor_id = u.id
        ORDER BY d.created_at DESC
    ");

    $stmt->execute();
    $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Unable to fetch donation records.";
    $donations = [];
}

// Status badge colors
function getStatusColor($status) {
    switch ($status) {
        case 'available':
            return '#16a34a';
        case 'reserved':
            return '#2563eb';
        case 'picked_up':
            return '#d97706';
        case 'delivered':
            return '#7c3aed';
        case 'cancelled':
            return '#dc2626';
        case 'expired':
            return '#64748b';
        default:
            return '#64748b';
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Donations - FoodBridge Admin</title>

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
            border-collapse: collapse;
            min-width: 1050px;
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

    <h1>Manage Food Donations</h1>

    <p class="subtitle">
        View and monitor all food donations shared by donors.
    </p>

    <?php if (isset($error)): ?>
        <div class="error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="table-box">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Food Name</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Donor Name</th>
                    <th>Donor Email</th>
                    <th>Preparation Time</th>
                    <th>Consume Before</th>
                    <th>Status</th>
                    <th>Date Added</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($donations) > 0): ?>

                <?php foreach ($donations as $donation): ?>

                    <tr>
                        <td><?php echo e($donation['id']); ?></td>

                        <td>
                            <strong><?php echo e($donation['food_name']); ?></strong>
                        </td>

                        <td><?php echo e($donation['food_category']); ?></td>

                        <td>
                            <?php
                            echo e($donation['quantity']) . ' ' .
                                 e($donation['unit']);
                            ?>
                        </td>

                        <td><?php echo e($donation['donor_name']); ?></td>

                        <td><?php echo e($donation['donor_email']); ?></td>

                        <td><?php echo e($donation['preparation_time']); ?></td>

                        <td><?php echo e($donation['consume_by']); ?></td>

                        <td>
                            <span class="status"
                                style="background: <?php echo e(getStatusColor($donation['status'])); ?>">
                                <?php echo e(ucwords(str_replace('_', ' ', $donation['status']))); ?>
                            </span>
                        </td>

                        <td><?php echo e($donation['created_at']); ?></td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="10" class="empty">
                        No food donations found.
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
