// config.php
define('STRIPE_PUBLISHABLE_KEY', 'YOUR_STRIPE_KEY_HERE');


// pay_skill.php
echo '<script src="https://checkout.stripe.com/checkout.js" class="stripe-button" data-key="' . htmlspecialchars(STRIPE_PUBLISHABLE_KEY) . '" ...>';