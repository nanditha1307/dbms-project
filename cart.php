<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $menu_id = $_POST['menu_id'];
    $quantity = $_POST['quantity'];
    $_SESSION['cart'][$menu_id] = $quantity;
}

include 'includes/header.php';
?>

<h2>Your Cart</h2>

<?php
$total = 0;
if (!empty($_SESSION['cart'])) {
    echo "<form method='post' action='edit_order.php'>";
    foreach ($_SESSION['cart'] as $menu_id => $qty) {
        $result = $conn->query("SELECT * FROM menu WHERE id = $menu_id");
        $item = $result->fetch_assoc();
        $price = $item['price'] * $qty;
        $total += $price;
        echo "<p>{$item['name']} - Quantity: $qty - \${$price}</p>";
    }
    echo "<p>Total: \$$total</p>";
    echo "<button type='submit' name='place_order'>Place Order</button>";
    echo "</form>";
} else {
    echo "<p>Your cart is empty.</p>";
}
?>

<?php include 'includes/footer.php'; ?>
