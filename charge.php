```php
<?php
session_start();
include("includes/db.php");

// Include the Stripe PHP library (you'll download this next)
require_once 'vendor/stripe/stripe-php/init.php';

// Set your Stripe secret key (replace with your own from Stripe Dashboard)
\Stripe\Stripe::setApiKey('sk_test_51RyuVgK369EDrkpwDYy7Hz803P5wETjIBYVM2AVutR7Q1D47UjWJWIvfOYJ7E3iCo1dJrgBHgCR4LizkdbnBV7dw00Kbj3GH2X'); // Get this from dashboard.stripe.com/test/apikeys

// Check if the form was submitted with a Stripe token (from pay_skill.php)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['stripeToken'])) {
    $token = $_POST['stripeToken']; // Stripe-generated token for the payment
    $amount = intval($_POST['amount']); // Payment amount in cents (e.g., $50.00 = 5000)
    $skill_id = intval($_POST['skill_id']); // ID of the skill being purchased
    $provider_id = intval($_POST['provider_id']); // ID of the user providing the skill
    $requester_id = $_SESSION["user_id"]; // ID of the logged-in user

    try {
        // Create a charge using Stripe's API
        $charge = \Stripe\Charge::create([
            'amount' => $amount, // Amount in cents
            'currency' => 'usd',
            'description' => 'Payment for Skill ID: ' . $skill_id,
            'source' => $token, // Payment token from Stripe
        ]);

        // Record the paid transaction in the swaps table
        $stmt = $conn->prepare("INSERT INTO swaps (requester_id, provider_id, provider_skill_id, is_paid, payment_amount, status) VALUES (?, ?, ?, TRUE, ?, 'completed')");
        $payment_amount = $amount / 100; // Convert cents to dollars for storage
        $stmt->bind_param("iiid", $requester_id, $provider_id, $skill_id, $payment_amount);
        $stmt->execute();

        // Redirect to dashboard with success message
        header("Location: dashboard.php?success=Payment successful! Skill access granted.");
    } catch (\Stripe\Exception\CardException $e) {
        // If payment fails (e.g., card declined), redirect with error
        header("Location: pay_skill.php?error=Payment failed: " . $e->getError()->message);
    }
} else {
    // If no valid POST request, redirect with error
    header("Location: pay_skill.php?error=Invalid request.");
}

$conn->close();
?>
```