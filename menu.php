<?php
include 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_to_cart'])) {
        $menu_id = $_POST['menu_id'];
        $quantity = $_POST['quantity'];
        $_SESSION['cart'][$menu_id] = $quantity;
    } elseif (isset($_POST['place_order'])) {
        if (!empty($_SESSION['cart'])) {
            $user_id = $_SESSION['user_id'];
            $conn->query("INSERT INTO orders (user_id) VALUES ($user_id)");
            $order_id = $conn->insert_id;

            foreach ($_SESSION['cart'] as $menu_id => $qty) {
                $conn->query("INSERT INTO order_items (order_id, menu_id, quantity) VALUES ($order_id, $menu_id, $qty)");
            }

            unset($_SESSION['cart']);
            echo "<script>alert('Order placed successfully!'); window.location='customer_dashboard.php';</script>";
        }
    } elseif (isset($_POST['remove_item'])) {
        $menu_id = $_POST['menu_id'];
        unset($_SESSION['cart'][$menu_id]);
    }
}

include 'includes/header.php';
?>

<h2>Menu</h2>
<div class="menu-layout">
    <div class="menu-container">
    <?php
    $result = $conn->query("SELECT * FROM menu");
    while ($row = $result->fetch_assoc()) {
        $image_urls = [
            'burger.jpg' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
            'pizza.jpg' => 'https://images.unsplash.com/photo-1604382355076-af4b0eb60143?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
            'salad.jpg' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
            'salmon.jpg' => 'https://images.unsplash.com/photo-1485921325833-c519f76c4927?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
            'cake.jpg' => 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
            'pasta.jpg' => 'https://images.unsplash.com/photo-1473093295043-cdd812d0e601?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
            'wings.jpg' => 'https://images.unsplash.com/photo-1527477396000-e27163b481c2?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80',
            'sushi.jpg' => 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80'
        ];
        
        $image_url = $image_urls[$row['image']] ?? 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80';
        
        echo "<div class='menu-item'>
                <img src='{$image_url}' alt='{$row['name']}'><br>
                <strong>{$row['name']}</strong><br>
                <p>{$row['description']}</p>
                <p>₹{$row['price']}</p>
                <form method='post'>
                    <input type='hidden' name='menu_id' value='{$row['id']}'>
                    <input type='number' name='quantity' value='1' min='1'>
                    <button type='submit' name='add_to_cart'>Add to Cart</button>
                </form>
              </div>";
    }
    ?>
    </div>
    
    <div class="cart-container">
        <div class="cart-box">
            <h3>Your Cart</h3>
            <?php
            $total = 0;
            if (!empty($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $menu_id => $qty) {
                    $result = $conn->query("SELECT * FROM menu WHERE id = $menu_id");
                    $item = $result->fetch_assoc();
                    $price = $item['price'] * $qty;
                    $total += $price;
                    echo "<div class='cart-item'>
                            <span>{$item['name']} x $qty</span>
                            <span>₹{$price}</span>
                            <form method='post' style='display:inline;'>
                                <input type='hidden' name='menu_id' value='$menu_id'>
                                <button type='submit' name='remove_item'>❌</button>
                            </form>
                          </div>";
                }
                echo "<div class='cart-total'>Total: ₹$total</div>";
                echo "<form method='post'>
                        <button type='submit' name='place_order' style='width:100%;margin-top:10px;'>Place Order</button>
                      </form>";
            } else {
                echo "<p>Your cart is empty.</p>";
            }
            ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
