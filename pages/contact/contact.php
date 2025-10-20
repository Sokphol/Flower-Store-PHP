<?php

include_once('./database/db_config.php');

// Store contact details
$store = [
    'name'        => 'Our Amazing Flower Store - Phnom Penh Branch',
    'description' => 'We love hearing from our customers! Whether you have a question, feedback, or a special request, feel free to reach out to us.',
    'address'     => 'Royal Palace Area, Phnom Penh, Cambodia',
    'email'       => 'info@flowerstore.com',
    'phone'       => '+855 12 345 678'
];

$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $message = trim($_POST['message']);

    if (!$customer_id) {
        echo "<script>alert('⚠️ Please login first before sending a message.');</script>";
    } elseif (empty($message)) {
        echo "<script>alert('Please write your message before sending.');</script>";
    } else {
        // Save message in comments table (no product/order linked)
        $stmt = $conn->prepare("INSERT INTO comments (product_id, order_id, customer_id, comment_text, rating) VALUES (NULL, NULL, ?, ?, NULL)");
        $stmt->bind_param("is", $customer_id, $message);
        $stmt->execute();
        $stmt->close();

        echo "<script>alert('✅ Your message has been sent successfully!');</script>";
    }
}
?>

<section class="contact-new" id="contact">
    <h1 class="contact-new-heading"><span>Contact</span> Us</h1>

    <!-- Store Info Section -->
    <div class="contact-new-row">
        <div class="contact-new-image">
            <img src="assets/images/contect.jpg" alt="Flower Store Front">
        </div>

        <div class="contact-new-info">
            <h3><?php echo htmlspecialchars($store['name']); ?></h3>
            <p><?php echo htmlspecialchars($store['description']); ?></p>
            <p><strong>Address:</strong> <?php echo htmlspecialchars($store['address']); ?></p>
            <p><strong>Email:</strong> 
                <a href="mailto:<?php echo htmlspecialchars($store['email']); ?>">
                <?php echo htmlspecialchars($store['email']); ?></a></p>
            <p><strong>Phone:</strong> 
                <a href="tel:<?php echo htmlspecialchars($store['phone']); ?>">
                <?php echo htmlspecialchars($store['phone']); ?></a></p>
        </div>
    </div>

    <!-- Contact Form Section -->
    <div class="contact-new-row">
        <div class="contact-new-form">
            <h3>Send Us a Message</h3>
            <form method="post">
                <input type="text" name="name" placeholder="Your Name" required class="contact-input">
                <input type="email" name="email" placeholder="Your Email" required class="contact-input">
                <textarea name="message" placeholder="Your Message" required class="contact-input"></textarea>
                <button type="submit" name="send_message" class="contact-btn">Send Message</button>
            </form>
        </div>

        <div class="contact-new-image">
            <img src="assets/images/contact-img.svg" alt="Send Message">
        </div>
    </div>
</section>
