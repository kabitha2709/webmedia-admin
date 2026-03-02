<?php
require_once 'config/database.php';
check_login();

$error = '';
$user = null;

if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit();
}

$id = intval($_GET['id']);

$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: users.php");
    exit();
}

$user = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize_input($_POST['username']);
    $email = sanitize_input($_POST['email']);
    $full_name = sanitize_input($_POST['full_name']);
    $role = sanitize_input($_POST['role']);
    $status = sanitize_input($_POST['status']);
    
    // Handle password change
    $new_password = !empty($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = !empty($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Check if trying to change password
    if (!empty($new_password) || !empty($confirm_password)) {
        // Validate password fields
        if (empty($new_password)) {
            $error = "New password is required.";
        } elseif (empty($confirm_password)) {
            $error = "Please confirm your new password.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New password and confirm password do not match.";
        } elseif (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters long.";
        } else {
            // Hash new password
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET username = ?, email = ?, password = ?, full_name = ?, role = ?, status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssi", $username, $email, $password_hash, $full_name, $role, $status, $id);
            
            if ($stmt->execute()) {
                header("Location: users?msg=updated");
                exit();
            } else {
                $error = "Error updating user: " . $conn->error;
            }
        }
    } else {
        // No password change, update other fields only
        $sql = "UPDATE users SET username = ?, email = ?, full_name = ?, role = ?, status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $username, $email, $full_name, $role, $status, $id);
        
        if ($stmt->execute()) {
            header("Location: users.php?msg=updated");
            exit();
        } else {
            $error = "Error updating user: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - News Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #198754;
            --primary-dark: #063921ff;
            --secondary: #50ffadff;
        }
        .gradient-bg { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); }
        .card { border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .password-section {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            background-color: #f9fafb;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6b7280;
        }
        .password-toggle:hover {
            color: #374151;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="lg:ml-64 p-4 lg:p-8 transition-all duration-300">
        <?php include 'includes/header.php'; ?>
        
        <div class="mt-8">
            <div class="hidden lg:flex items-center space-x-2 text-sm text-gray-500 mb-6">
                <i class="fas fa-home"></i>
                <span>/</span>
                <a href="users" class="hover:text-gray-700">Users</a>
                <span>/</span>
                <span class="text-gray-800">Edit User</span>
            </div>

            <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit User</h1>

            <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <div class="card bg-white p-8 max-w-2xl">
                <form method="POST" action="" id="editUserForm">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                            <input type="text" name="full_name" required value="<?php echo htmlspecialchars($user['full_name']); ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Username *</label>
                            <input type="text" name="username" required value="<?php echo htmlspecialchars($user['username']); ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                            <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="md:col-span-2">
                            <div class="password-section">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Change Password</h3>
                                <p class="text-sm text-gray-500 mb-4">Leave these fields blank if you don't want to change the password.</p>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="relative">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                        <input type="password" name="new_password" id="new_password"
                                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                               placeholder="Enter new password">
                                        <span class="password-toggle" onclick="togglePassword('new_password')">
                                            <i class="fas fa-eye"></i>
                                        </span>
                                    </div>

                                    <div class="relative">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                                        <input type="password" name="confirm_password" id="confirm_password"
                                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                               placeholder="Confirm new password">
                                        <span class="password-toggle" onclick="togglePassword('confirm_password')">
                                            <i class="fas fa-eye"></i>
                                        </span>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Password Strength</label>
                                        <div class="mt-2">
                                            <div id="password-strength" class="h-2 rounded-full bg-gray-200"></div>
                                            <p id="password-strength-text" class="text-xs mt-1"></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <p class="text-xs text-gray-500">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        Password must be at least 6 characters long. For better security, use a mix of letters, numbers, and special characters.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Role *</label>
                            <select name="role" required 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="editor" <?php echo $user['role'] == 'editor' ? 'selected' : ''; ?>>Editor</option>
                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                            <select name="status" required 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4 mt-8">
                        <a href="users" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                            Cancel
                        </a>
                        <button type="submit" class="px-6 py-2 gradient-bg text-white rounded-lg hover:opacity-90">
                            <i class="fas fa-save mr-2"></i>Update User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Password strength checker
        document.getElementById('new_password').addEventListener('input', function(e) {
            const password = e.target.value;
            const strengthBar = document.getElementById('password-strength');
            const strengthText = document.getElementById('password-strength-text');
            
            let strength = 0;
            let text = '';
            let color = 'bg-red-500';
            
            if (password.length >= 6) strength += 1;
            if (password.length >= 8) strength += 1;
            if (/[A-Z]/.test(password)) strength += 1;
            if (/[0-9]/.test(password)) strength += 1;
            if (/[^A-Za-z0-9]/.test(password)) strength += 1;
            
            // Calculate percentage (0-100)
            const percentage = (strength / 5) * 100;
            
            // Update strength bar
            strengthBar.style.width = percentage + '%';
            
            // Update text and color based on strength
            if (password.length === 0) {
                text = '';
                color = 'bg-gray-200';
            } else if (strength <= 1) {
                text = 'Very Weak';
                color = 'bg-red-500';
            } else if (strength <= 2) {
                text = 'Weak';
                color = 'bg-orange-500';
            } else if (strength <= 3) {
                text = 'Fair';
                color = 'bg-yellow-500';
            } else if (strength <= 4) {
                text = 'Good';
                color = 'bg-blue-500';
            } else {
                text = 'Strong';
                color = 'bg-green-500';
            }
            
            strengthBar.className = 'h-2 rounded-full ' + color;
            strengthText.textContent = text;
        });
        
        // Form validation
        document.getElementById('editUserForm').addEventListener('submit', function(e) {
            const newPassword = document.querySelector('input[name="new_password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            // If either password field is filled, both must be filled
            if (newPassword || confirmPassword) {
                if (!newPassword) {
                    e.preventDefault();
                    alert('Please enter a new password.');
                    return false;
                }
                
                if (!confirmPassword) {
                    e.preventDefault();
                    alert('Please confirm your new password.');
                    return false;
                }
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    alert('New password and confirm password do not match.');
                    return false;
                }
                
                if (newPassword.length < 6) {
                    e.preventDefault();
                    alert('New password must be at least 6 characters long.');
                    return false;
                }
            }
            
            return true;
        });
    </script>
</body>
</html>