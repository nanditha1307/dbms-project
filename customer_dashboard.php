<?php
include 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_item'])) {
    $item_id = $_POST['item_id'];
    $user_id = $_SESSION['user_id'];
    
    // Delete the order item and check if it was the last item in the order
    $stmt = $conn->prepare("DELETE FROM order_items WHERE id = ? AND order_id IN (SELECT id FROM orders WHERE user_id = ?)");
    $stmt->bind_param("ii", $item_id, $user_id);
    if ($stmt->execute()) {
        // Check if this was the last item in the order
        $order_id = $_POST['order_id'];
        $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM order_items WHERE order_id = ?");
        $check_stmt->bind_param("i", $order_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        // If no items left, delete the order
        if ($count == 0) {
            $delete_order = $conn->prepare("DELETE FROM orders WHERE id = ? AND user_id = ?");
            $delete_order->bind_param("ii", $order_id, $user_id);
            $delete_order->execute();
        }
        
        echo "<script>showToast('Item deleted successfully');</script>";
    }
}

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_booking'])) {
    $booking_id = $_POST['booking_id'];
    $user_id = $_SESSION['user_id'];
    
    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $booking_id, $user_id);
    
    if ($stmt->execute()) {
        echo "<script>showToast('Booking cancelled successfully');</script>";
    } else {
        echo "<script>showToast('Error cancelling booking');</script>";
    }
}

// Get user details
$user_id = $_SESSION['user_id'];
$user_query = "SELECT username FROM users WHERE id = $user_id";
$user_result = $conn->query($user_query);
$user = $user_result->fetch_assoc();

include 'includes/header.php';
?>

<div class="dashboard-container">
    <h2 class="dashboard-title">Welcome, <?php echo htmlspecialchars($user['username']); ?>!</h2>

    <div class="card orders-card">
        <h3>Your Table Bookings</h3>
        <?php
        $booking_query = "SELECT * FROM bookings WHERE user_id = ? ORDER BY booking_date DESC";
        $stmt = $conn->prepare($booking_query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $bookings = $stmt->get_result();
        
        if ($bookings->num_rows > 0) {
            while ($booking = $bookings->fetch_assoc()) {
                echo "<div class='order-item'>
                        <div>
                            <h4>Booking #" . $booking['id'] . "</h4>
                            <p><i class='fas fa-calendar'></i> " . date('F j, Y', strtotime($booking['booking_date'])) . "</p>
                            <p><i class='fas fa-clock'></i> " . $booking['time_slot'] . "</p>
                            <p><i class='fas fa-users'></i> " . $booking['num_guests'] . " Guests</p>
                        </div>";
                
                if (strtotime($booking['booking_date']) > time()) {
                    echo "<form method='post'>
                            <input type='hidden' name='booking_id' value='" . $booking['id'] . "'>
                            <button type='submit' name='cancel_booking' class='btn-delete' 
                                    onclick='return confirm(\"Are you sure you want to cancel this booking?\")'>
                                <i class='fas fa-times'></i> Cancel Booking
                            </button>
                          </form>";
                }
                echo "</div>";
            }
        } else {
            echo "<p class='no-bookings'>You haven't made any table bookings yet.</p>";
        }
        ?>
    </div>

    <div class="card orders-card">
        <h3>Your Orders</h3>
        <?php
        $query = "SELECT o.id, o.status, o.created_at, m.name, m.price, oi.quantity, oi.id as item_id, m.id as menu_id
                  FROM orders o 
                  JOIN order_items oi ON o.id = oi.order_id 
                  JOIN menu m ON oi.menu_id = m.id 
                  WHERE o.user_id = $user_id
                  ORDER BY o.created_at DESC, o.id DESC";
        
        $result = $conn->query($query);
        
        if ($result->num_rows > 0) {
            $current_order_id = 0;
            $total = 0;
            
            while ($row = $result->fetch_assoc()) {
                if ($current_order_id != $row['id']) {
                    if ($current_order_id != 0) {
                        echo "<div class='order-total'>Total: ₹" . number_format($total, 2) . "</div>";
                        echo "<hr>";
                    }
                    echo "<h4>Order #" . $row['id'] . " 
                          <span class='status-badge " . ($row['status'] === 'pending' ? 'status-pending' : 'status-completed') . "'>
                            " . ucfirst($row['status']) . "
                          </span></h4>";
                    echo "<p>Ordered on: " . date('F j, Y, g:i a', strtotime($row['created_at'])) . "</p>";
                    $current_order_id = $row['id'];
                    $total = 0;
                }
                
                $item_total = $row['price'] * $row['quantity'];
                $total += $item_total;
                
                echo "<div class='order-item'>
                        <span>" . htmlspecialchars($row['name']) . " - Quantity: " . $row['quantity'] . " - ₹" . number_format($item_total, 2) . "</span>";
                
                if ($row['status'] === 'pending') {
                    echo "<div class='order-actions'>
                            <form method='post' action='edit_order.php' style='display:inline;'>
                                <input type='hidden' name='item_id' value='{$row['item_id']}'>
                                <input type='hidden' name='order_id' value='{$row['id']}'>
                                <button type='submit' class='btn-edit'>Edit</button>
                            </form>
                            <form method='post' style='display:inline;'>
                                <input type='hidden' name='item_id' value='{$row['item_id']}'>
                                <input type='hidden' name='order_id' value='{$row['id']}'>
                                <button type='submit' name='delete_item' class='btn-delete' onclick='return confirm(\"Are you sure you want to delete this item?\")'>Delete</button>
                            </form>
                          </div>";
                }
                
                echo "</div>";
            }
            echo "<div class='order-total'>Total: ₹" . number_format($total, 2) . "</div>";
        } else {
            echo "<p>You haven't placed any orders yet.</p>";
        }
        ?>
    </div>

    <div class="card actions-card">
        <h3>Quick Actions</h3>
        <div class="quick-actions">
            <h3>Quick Actions</h3>
            
            <div class="quick-action-item" onclick="window.location.href='menu.php'">
                <div class="quick-action-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="quick-action-content">
                    <h4>Browse Menu</h4>
                    <p>Explore our delicious dishes and place your order</p>
                </div>
                <a href="menu.php" class="quick-action-btn">View Menu</a>
            </div>
            
            <div class="quick-action-item" onclick="window.location.href='book_table.php'">
                <div class="quick-action-icon">
                    <i class="fas fa-chair"></i>
                </div>
                <div class="quick-action-content">
                    <h4>Book Table</h4>
                    <p>Reserve a table for your dining experience</p>
                </div>
                <a href="book_table.php" class="quick-action-btn">Make Reservation</a>
            </div>
        </div>
    </div>
</div>

<?php
include 'includes/footer.php';
?>
