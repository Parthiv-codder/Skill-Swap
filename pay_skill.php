<?php
session_start();
include("includes/db_connect.php");

if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.html");
    exit();
}

// Fetch available paid skills
$stmt = $conn->prepare("
    SELECT s.id, s.title, s.description, s.price, u.username, u.id AS provider_id
    FROM skills s
    JOIN users u ON s.user_id = u.id
    WHERE s.skill_type = 'offer' AND s.price IS NOT NULL AND u.id != ?
");
$user_id = $_SESSION["user_id"];
$stmt->bind_param("i", $user_id);
$stmt->execute();
$paid_skills = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay for a Skill - Skill Swap</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://js.stripe.com/v3/"></script>
</head>
<body>
    <header>
        <div class="logo">Skill Swap</div>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                
                <li><a href="auth/logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <section class="dashboard">
        <h2>Pay for a Skill</h2>
        <p>No swaps available? Pay for these skills directly.</p>
        <?php if (!empty($paid_skills)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Provider</th>
                        <th>Skill</th>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paid_skills as $skill): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($skill['username']); ?></td>
                            <td><?php echo htmlspecialchars($skill['title']); ?></td>
                            <td><?php echo htmlspecialchars($skill['description']); ?></td>
                            <td>$<?php echo $skill['price']; ?></td>
                            <td>
                                <form action="charge.php" method="POST">
                                    <input type="hidden" name="skill_id" value="<?php echo $skill['id']; ?>">
                                    <input type="hidden" name="provider_id" value="<?php echo $skill['provider_id']; ?>">
                                    <input type="hidden" name="amount" value="<?php echo $skill['price'] * 100; ?>"> <!-- Stripe in cents -->
                                    <script
                                     src="https://checkout.stripe.com/checkout.js" class="stripe-button"
                                    data-key="pk_test_51S5LeGK7o8YMsVHjjZlBKXFOR8JhyaeEQbVV8BBcXZFRRlrwj6wBbKzGZkhfe3xd6lvjKuJv7QRk8o0F486EZAtH00e1bEOQDT"
                                    data-amount="<?php echo $skill['price'] * 100; ?>"
                                    data-name="Skill Swap"
                                    data-description="<?php echo htmlspecialchars($skill['title']); ?>"
                                    data-image="https://your-logo-url.com/logo.png"
                                    data-locale="auto">
                                    </script>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No paid skills available right now.</p>
        <?php endif; ?>
    </section>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Skill Swap. All Rights Reserved.</p>
    </footer>

    <script src="assets/js/script.js"></script>
</body>
</html>