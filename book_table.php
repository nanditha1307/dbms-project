<?php
include 'includes/db.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $date = $_POST['booking_date'];
    $time = $_POST['time_slot'];
    $guests = $_POST['guests'];
    
    // Validate date is not in the past
    if (strtotime($date) < strtotime(date('Y-m-d'))) {
        echo "<script>alert('Please select a future date');</script>";
    } else {
        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("INSERT INTO bookings (user_id, booking_date, time_slot, num_guests) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $user_id, $date, $time, $guests);
        
        if ($stmt->execute()) {
            echo "<script>alert('Table booked successfully!'); window.location='customer_dashboard.php';</script>";
        } else {
            echo "<script>alert('Error booking table. Please try again.');</script>";
        }
    }
}

include 'includes/header.php';
?>

<div class="card">
    <h2>Book a Table</h2>
    <form method="post" class="booking-form">
        <div class="form-group">
            <label>Date:</label>
            <input type="date" name="booking_date" required min="<?php echo date('Y-m-d'); ?>">
        </div>
        
        <div class="form-group">
            <label>Time Slot:</label>
            <select name="time_slot" required>
                <option value="">Select Time</option>
                <option value="11:00 AM">11:00 AM</option>
                <option value="12:00 PM">12:00 PM</option>
                <option value="1:00 PM">1:00 PM</option>
                <option value="2:00 PM">2:00 PM</option>
                <option value="6:00 PM">6:00 PM</option>
                <option value="7:00 PM">7:00 PM</option>
                <option value="8:00 PM">8:00 PM</option>
                <option value="9:00 PM">9:00 PM</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Number of Guests:</label>
            <input type="number" name="guests" required min="1" max="10">
        </div>
        
        <button type="submit" class="btn-primary">Book Table</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
