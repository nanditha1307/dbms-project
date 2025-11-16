<?php 
session_start();
include 'includes/header.php'; 
?>

<div class="hero-section">
    <div class="hero-content">
        <h1>Welcome to Our Restaurant</h1>
        <p>Experience the finest dining with our exquisite menu and ambiance</p>
        <div class="hero-buttons">
            <a href="menu.php" class="btn-primary">View Menu</a>
            <a href="book_table.php" class="btn-secondary">Book a Table</a>
        </div>
    </div>
</div>

<div class="features-section">
    <div class="feature-card">
        <i class="fas fa-utensils"></i>
        <h3>Exquisite Menu</h3>
        <p>Discover our carefully crafted dishes</p>
    </div>
    <div class="feature-card">
        <i class="fas fa-clock"></i>
        <h3>Quick Service</h3>
        <p>Efficient and friendly staff</p>
    </div>
    <div class="feature-card">
        <i class="fas fa-star"></i>
        <h3>Top Rated</h3>
        <p>Consistently high customer satisfaction</p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>