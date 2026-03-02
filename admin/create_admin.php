<?php
// Temporary script to create admin user
// Run this once, then delete this file

require_once 'config/database.php';

// Create admin user
$username = 'admin';
$email = 'admin@newsadmin.com';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$full_name = 'Admin User';
$role = 'admin';
$status = 'active';

// Check if admin already exists
$check = $conn->query("SELECT id FROM users WHERE username = 'admin'");
if ($check->num_rows > 0) {
    echo "Admin user already exists. Updating password...<br>";
    $sql = "UPDATE users SET password = ? WHERE username = 'admin'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $password);
} else {
    echo "Creating new admin user...<br>";
    $sql = "INSERT INTO users (username, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $username, $email, $password, $full_name, $role, $status);
}

if ($stmt->execute()) {
    echo "<h2 style='color: green;'>✅ Success!</h2>";
    echo "<p>Admin user created/updated successfully!</p>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><a href='login'>Go to Login Page</a></p>";
    echo "<hr>";
    echo "<p style='color: red;'><strong>IMPORTANT:</strong> Delete this file (create_admin.php) after use for security!</p>";
} else {
    echo "<h2 style='color: red;'>❌ Error!</h2>";
    echo "<p>Error: " . $conn->error . "</p>";
}
?>
