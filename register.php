<?php
include 'includes/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email    = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'customer')");
    $stmt->bind_param("sss", $username, $email, $password);

    if ($stmt->execute()) {
        $_SESSION['user_id'] = $conn->insert_id;
        $_SESSION['role'] = 'customer';
        header("Location: customer_dashboard.php");
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>

<?php include 'includes/header.php'; ?>
<div class="register-form">
  <h2>Register</h2>
  <form method="post">
    <input type="text" name="username" placeholder="Username" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Register</button>
  </form>
  <p>Already registered? <a href="login.php">Login here</a></p>
</div>
<?php include 'includes/footer.php'; ?>
</head>
<body class="register-page">
