<?php
include 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
include 'includes/header.php';
?>

<div class="dashboard-container">
    <h2 class="dashboard-title">Admin Dashboard</h2>

    <div class="card orders-card">
        <h3>Registered Customers</h3>
        <div class="admin-grid">
            <?php
            $result = $conn->query("SELECT * FROM users WHERE role = 'customer'");
            while ($row = $result->fetch_assoc()) {
                echo "<div class='admin-item'>
                        <i class='fas fa-user'></i>
                        <h4>{$row['username']}</h4>
                        <p>{$row['email']}</p>
                      </div>";
            }
            ?>
        </div>
    </div>

    <div class="card orders-card">
        <h3>Table Bookings</h3>
        <div class="admin-grid">
            <?php
            $query = "SELECT b.*, u.username 
                      FROM bookings b 
                      JOIN users u ON b.user_id = u.id 
                      ORDER BY b.booking_date DESC";
            $result = $conn->query($query);
            while ($row = $result->fetch_assoc()) {
                echo "<div class='admin-item'>
                        <i class='fas fa-calendar'></i>
                        <h4>{$row['username']}</h4>
                        <p>Date: {$row['booking_date']}</p>
                        <p>Time: {$row['time_slot']}</p>
                        <p>Guests: {$row['num_guests']}</p>
                      </div>";
            }
            ?>
        </div>
    </div>

    <div class="card orders-card">
        <h3>Recent Orders</h3>
        <div class="admin-grid">
            <?php
            $query = "SELECT o.*, u.username, 
                      GROUP_CONCAT(m.name SEPARATOR ', ') as items,
                      SUM(m.price * oi.quantity) as total
                      FROM orders o 
                      JOIN users u ON o.user_id = u.id
                      JOIN order_items oi ON o.id = oi.order_id
                      JOIN menu m ON oi.menu_id = m.id
                      GROUP BY o.id
                      ORDER BY o.created_at DESC";
            $result = $conn->query($query);
            while ($row = $result->fetch_assoc()) {
                $status_class = $row['status'] === 'pending' ? 'status-pending' : 'status-completed';
                echo "<div class='admin-item'>
                        <i class='fas fa-utensils'></i>
                        <h4>Order #{$row['id']}</h4>
                        <p>Customer: {$row['username']}</p>
                        <p>Items: {$row['items']}</p>
                        <p>Total: ₹" . number_format($row['total'], 2) . "</p>
                        <span class='status-badge {$status_class}'>{$row['status']}</span>
                        " . ($row['status'] === 'pending' ? 
                        "<form method='post'>
                            <input type='hidden' name='order_id' value='{$row['id']}'>
                            <button type='submit' name='complete_order' class='btn-primary'>Mark Complete</button>
                         </form>" : "") . "
                      </div>";
            }
            ?>
        </div>
    </div>
</div>

<?php
// Handle order completion
if (isset($_POST['complete_order'])) {
    $order_id = $_POST['order_id'];
    $conn->query("UPDATE orders SET status = 'completed' WHERE id = $order_id");
    echo "<script>window.location.reload();</script>";
}

include 'includes/footer.php';
?>
