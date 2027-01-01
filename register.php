
<?php
require_once "config/database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";

    if (
        $full_name === "" ||
        $email === "" ||
        $phone === "" ||
        $password === "" ||
        !in_array($role, ["donor", "ngo"], true)
    ) {
        $message = "Please fill all fields correctly.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } else {

        try {
            $check = $pdo->prepare(
                "SELECT id FROM users WHERE email = ?"
            );
            $check->execute([$email]);

            if ($check->fetch()) {
                $message = "This email is already registered.";
                $messageType = "error";

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $status = "pending";

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (full_name, email, password, phone, role, status)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $hashedPassword,
                    $phone,
                    $role,
                    $status
                ]);

                $message = "Registration successful! Your account is pending admin approval.";
                $messageType = "success";
            }

        } catch (PDOException $e) {
            $message = "Registration failed. Please try again.";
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
<title>Register - FoodBridge</title>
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
<h1>Join FoodBridge</h1>
<p>Create your account and become a part of food sharing.</p>
</div>
</section>

<section class="container" style="max-width:600px; padding:50px 0;">
<div class="card">

<h2 style="text-align:center; margin-bottom:25px;">
Create Your Account
</h2>

<?php if ($message !== ""): ?>
<div style="padding:12px; margin-bottom:20px; border-radius:6px;
background:<?php echo $messageType === 'success' ? '#d4edda' : '#f8d7da'; ?>;
color:<?php echo $messageType === 'success' ? '#155724' : '#721c24'; ?>;">
<?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<form action="register.php" method="POST">

<div class="form-group">
<label for="full_name">Full Name</label>
<input type="text" id="full_name" name="full_name"
placeholder="Enter your full name" required
value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
</div>

<div class="form-group">
<label for="email">Email Address</label>
<input type="email" id="email" name="email"
placeholder="Enter your email" required
value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
</div>

<div class="form-group">
<label for="phone">Phone Number</label>
<input type="tel" id="phone" name="phone"
placeholder="Enter your phone number" required>
</div>

<div class="form-group">
<label for="password">Password</label>
<input type="password" id="password" name="password"
placeholder="Create a password" minlength="8" required>
</div>

<div class="form-group">
<label for="role">Register As</label>
<select id="role" name="role" required>
<option value="">Select your role</option>
<option value="donor">Food Donor</option>
<option value="ngo">NGO Partner</option>
</select>
</div>

<button type="submit" class="btn" style="width:100%;">
Create Account
</button>

</form>

<p style="text-align:center; margin-top:20px;">
Already have an account?
<a href="login.php">Login Here</a>
</p>

</div>
</section>

<footer class="footer">
<p>© 2026 FoodBridge. All Rights Reserved.</p>
<p>Share Food. Spread Happiness.</p>
</footer>

</body>
</html>
