
<?php
$pageTitle = "FoodBridge - Share Food, Spread Happiness";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- Navigation Bar -->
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Share Food, Spread Happiness</h1>

            <p>
                Don't waste food. Share it with people who need it.
                Join FoodBridge and connect food donors with NGOs.
            </p>

            <a href="register.php" class="btn">Join FoodBridge</a>
        </div>
    </section>

    
<!-- About FoodBridge Section -->
<section class="about-section">
    <div class="container">
        <h2>About FoodBridge</h2>

        <p>
            FoodBridge is a food donation and redistribution platform
            that connects food donors with approved NGOs.
            Our mission is to reduce food waste and help communities
            by making surplus food available to people in need.
        </p>

        <a href="about.php" class="btn">Learn More</a>
    </div>
</section>


    <!-- Features -->
    <section class="container">
        <div class="card">
            <h3>Food Donors</h3>
            <p>Donate surplus food and help reduce food wastage.</p>
        </div>

        <div class="card">
            <h3>NGO Partners</h3>
            <p>Find available food donations and request them for people in need.</p>
        </div>

        <div class="card">
            <h3>Food Redistribution</h3>
            <p>Help connect surplus food with communities that need support.</p>
        </div>
    </section>

<!-- How It Works Section -->
<section class="container" style="padding: 50px 0; text-align: center;">

    <h2>How FoodBridge Works</h2>
    <p>Three simple steps to make a difference.</p>

    <div class="card">
        <h3>01. Donate Food</h3>
        <p>Donors share details of their surplus food.</p>
    </div>

    <div class="card">
        <h3>02. NGO Requests</h3>
        <p>Approved NGOs find food and send requests.</p>
    </div>

    <div class="card">
        <h3>03. Food Delivered</h3>
        <p>Approved food donations are collected and delivered.</p>
    </div>

</section>

    <!-- Footer -->
    <footer class="footer">
        <p>© 2026 FoodBridge. All Rights Reserved.</p>
        <p>Share Food. Spread Happiness.</p>
    </footer>

</body>
</html>
