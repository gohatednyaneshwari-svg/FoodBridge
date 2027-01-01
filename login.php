
<?php
session_start();
require_once "config/database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";

    if ($email === "" || $password === "" ||
        !in_array($role, ["donor", "ngo", "admin"], true)) {

        $message = "Please fill all fields correctly.";
        $messageType = "error";

    } else {

        try {
            $stmt = $pdo->prepare(
                "SELECT * FROM users WHERE email = ? AND role = ?"
            );

            $stmt->execute([$email, $role]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user["password"])) {

                $message = "Invalid email or password.";
                $messageType = "error";

            } elseif ($user["status"] !== "approved") {

                $message = "Your account is pending admin approval.";
                $messageType = "error";

            } else {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                if ($user["role"] === "admin") {
                    header("Location: admin/dashboard.php");
                    exit;

                } elseif ($user["role"] === "donor") {
                    header("Location: donor/dashboard.php");
                    exit;

                } elseif ($user["role"] === "ngo") {
                    header("Location: ngo/dashboard.php");
                    exit;
                }
            }

        } catch (PDOException $e) {
            $message = "Login failed. Please try again.";
            $messageType = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - FoodBridge</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
<div class="container">
<a href="index.php" class="logo">FoodBridge</a>

<ul class="nav-links">
<li><a href="index.php">Home</a></li>
<li><a href="about.php">About</a></li>
<li><a href="donations.php">Donations</a></li>
<li><a href="contact.php">Contact</a></li>
</ul>

<a href="login.php" class="btn">Login</a>
</div>
</nav>

<section class="hero">
<div class="container">
<h1>Welcome Back!</h1>
<p>Login to your FoodBridge account.</p>
</div>
</section>

<section class="container" style="max-width:550px; padding:50px 0;">

<div class="card">

<h2 style="text-align:center; margin-bottom:25px;">
Login to FoodBridge
</h2>

<?php if ($message !== ""): ?>
<div style="padding:12px; margin-bottom:20px; border-radius:6px;
background:<?php echo $messageType === 'success' ? '#d4edda' : '#f8d7da'; ?>;
color:<?php echo $messageType === 'success' ? '#155724' : '#721c24'; ?>;">
<?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<form action="login.php" method="POST">

<div class="form-group">
<label for="email">Email Address</label>
<input type="email" id="email" name="email"
placeholder="Enter your email" required>
</div>

<div class="form-group">
<label for="password">Password</label>
<input type="password" id="password" name="password"
placeholder="Enter your password" required>
</div>

<div class="form-group">
<label for="role">Login As</label>

<select id="role" name="role" required>
<option value="">Select your role</option>
<option value="donor">Food Donor</option>
<option value="ngo">NGO Partner</option>
<option value="admin">Administrator</option>
</select>
</div>

<button type="submit" class="btn" style="width:100%;">
Login
</button>

</form>

<p style="text-align:center; margin-top:20px;">
Don't have an account?
<a href="register.php">Register Here</a>
</p>

</div>
</section>

<footer class="footer">
<p>© 2026 FoodBridge. All Rights Reserved.</p>
<p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
