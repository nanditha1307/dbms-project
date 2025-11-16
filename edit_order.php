<?php
include 'includes/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_changes'])) {
        // Update quantities
        foreach ($_POST['quantities'] as $item_id => $quantity) {
            if ($quantity > 0) {
                $stmt = $conn->prepare("UPDATE order_items SET quantity = ? WHERE id = ? AND order_id IN (SELECT id FROM orders WHERE user_id = ?)");
                $stmt->bind_param("iii", $quantity, $item_id, $user_id);
                $stmt->execute();
            } else {
                // Delete item if quantity is 0
                $stmt = $conn->prepare("DELETE FROM order_items WHERE id = ? AND order_id IN (SELECT id FROM orders WHERE user_id = ?)");
                $stmt->bind_param("ii", $item_id, $user_id);
                $stmt->execute();
            }
        }
        header("Location: customer_dashboard.php");
        exit;
    }
}

$order_id = isset($_POST['order_id']) ? $_POST['order_id'] : 0;

include 'includes/header.php';
?>

<div class="dashboard-container">
    <h2 class="dashboard-title">Edit Order #<?php echo $order_id; ?></h2>
    
    <div class="card orders-card">
        <form method="post">
            <?php
            $query = "SELECT oi.id, oi.quantity, m.name, m.price, o.status
                      FROM order_items oi 
                      JOIN orders o ON oi.order_id = o.id 
                      JOIN menu m ON oi.menu_id = m.id 
                      WHERE o.id = ? AND o.user_id = ? AND o.status = 'pending'";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ii", $order_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $total = 0;
            while ($row = $result->fetch_assoc()) {
                $item_total = $row['price'] * $row['quantity'];
                $total += $item_total;
                echo "<div class='order-item'>
                        <span>" . htmlspecialchars($row['name']) . " - ₹" . number_format($row['price'], 2) . "</span>
                        <input type='number' name='quantities[{$row['id']}]' value='{$row['quantity']}' min='0' max='99'>
                        <span>₹" . number_format($item_total, 2) . "</span>
                      </div>";
            }
            ?>
            <div class="order-total">Total: ₹<?php echo number_format($total, 2); ?></div>
            <div class="form-actions">
                <button type="submit" name="save_changes" class="btn-primary">Save Changes</button>
                <a href="customer_dashboard.php" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>