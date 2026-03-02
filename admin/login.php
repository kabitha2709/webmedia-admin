<?php
session_start();
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];
    $role = sanitize_input($_POST['role']);
    
    $sql = "SELECT * FROM users WHERE username = ? AND role = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $role);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['admin_name'] = $user['full_name'];
            $_SESSION['admin_email'] = $user['email'];
            
            // Redirect based on role
            if ($user['role'] == 'admin') {
                header("Location: dashboard");
            } else {
                header("Location: dashboard");
            }
            exit();
        } else {
            $error = "Invalid username or password";
        }
    } else {
        $error = "Invalid username or password for selected role";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login - News Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --yale-blue: #074575;
            --silver: #c0c0c0;
            --pale-blue: #e3f2fd;
            --white: #ffffff;
            --light-gray: #f4f4f4;
            --dark-bg: #002347;
            --border-color: #ddd;

            --primary: var(--yale-blue);
            --primary-dark: var(--dark-bg);
            --secondary: var(--silver);
        }
        
        .bg-primary {
            background-color: var(--primary);
        }
        
        .text-primary {
            color: var(--primary);
        }
        
        .border-primary {
            border-color: var(--primary);
        }
        
        .hover-bg-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .focus-ring-primary:focus {
            ring-color: var(--primary);
            border-color: var(--primary);
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        
        .gradient-bg-reverse {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }
        
        .gradient-bg-secondary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        }
        
        .gradient-text {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .role-card {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .role-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(7, 69, 117, 0.1);
        }
        
        .role-card.selected {
            border-color: var(--primary);
            background-color: rgba(7, 69, 117, 0.05);
        }

        .role-card.selected::after {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 8px;
            right: 8px;
            color: var(--primary);
            font-size: 14px;
        }
        
        .role-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }
        
        .admin-icon {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        
        .reporter-icon {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        
        .editor-icon {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Mobile specific enhancements */
        .mobile-bg-shape {
            position: fixed;
            border-radius: 50%;
            filter: blur(40px);
            z-index: -1;
            opacity: 0.15;
            display: none;
        }

        @media (max-width: 1024px) {
            .mobile-bg-shape {
                display: block;
            }
            
            body {
                background-color: #f8fafc;
            }

            .glass-effect {
                background: rgba(255, 255, 255, 0.85);
                backdrop-filter: blur(12px);
                box-shadow: 0 8px 32px rgba(31, 38, 135, 0.1);
            }
        }
        
        .info-box {
            background: linear-gradient(135deg, rgba(7, 69, 117, 0.1) 0%, rgba(192, 192, 192, 0.1) 100%);
            border: 1px solid rgba(7, 69, 117, 0.2);
            border-radius: 12px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .feature-box {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.7) 100%);
            backdrop-filter: blur(5px);
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }

        /* Mobile bottom safety */
        @media (max-width: 768px) {
            body {
                padding-bottom: 40px;
            }
        }
    </style>
</head>
<body class="bg-gray-50 overflow-x-hidden">
    <!-- Mobile Background Shapes -->
    <div class="mobile-bg-shape w-64 h-64 bg-blue-500 top-[-50px] left-[-50px]"></div>
    <div class="mobile-bg-shape w-64 h-64 bg-indigo-600 bottom-[-50px] right-[-50px]"></div>
    <div class="mobile-bg-shape w-48 h-48 bg-sky-400 top-[40%] right-[-20px]"></div>

    <div class="min-h-screen flex">
        <!-- Left side - Branding/Info -->
        <div class="hidden lg:flex lg:w-1/2 gradient-bg p-12 relative overflow-hidden">
            <!-- Background pattern or decoration -->
            <div class="absolute inset-0 opacity-10">
                <div class="absolute top-10 left-10 w-64 h-64 rounded-full" style="background: radial-gradient(circle, var(--secondary) 0%, transparent 70%);"></div>
                <div class="absolute bottom-10 right-10 w-80 h-80 rounded-full" style="background: radial-gradient(circle, var(--primary) 0%, transparent 70%);"></div>
            </div>
            
            <div class="max-w-lg mx-auto my-auto relative z-10">
                <!-- Branding -->
                <div class="flex items-center space-x-3 mb-12">
                    <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-newspaper text-2xl gradient-text"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-white">NewsPortal</h1>
                        <p class="text-sm text-white/80">Admin Dashboard</p>
                    </div>
                </div>
                
                <!-- Content with gradient background -->
                <div class="feature-box shadow-xl">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Welcome Users!</h2>
                    <p class="text-gray-600 mb-6">Sign in to manage your news portal content, users, and analytics with full control.</p>
                    
                    <div class="space-y-5">
                        <div class="flex items-start space-x-3">
                            <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                <i class="fas fa-edit text-white"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Content Management</h4>
                                <p class="text-sm text-gray-600">Create, edit, publish, and organize news articles with ease</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                <i class="fas fa-users text-white"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">User Management</h4>
                                <p class="text-sm text-gray-600">Manage users, roles, permissions, and access controls</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                <i class="fas fa-chart-line text-white"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Analytics Dashboard</h4>
                                <p class="text-sm text-gray-600">Track performance, insights, and reader engagement</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="w-10 h-10 gradient-bg rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                <i class="fas fa-cog text-white"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">System Control</h4>
                                <p class="text-sm text-gray-600">Configure settings, backups, and system preferences</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Additional info box -->
                <div class="info-box mt-8">
                    <div class="flex items-start space-x-3">
                        <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                            <i class="fas fa-shield-alt gradient-text"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold text-white">Secure Access</h4>
                            <p class="text-sm text-white/90">Enterprise-grade security with role-based access control</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right side - Login Form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-4 sm:p-6 lg:p-12 relative z-10">
            <div class="w-full max-w-md">
                <!-- Mobile Branding -->
                <div class="text-center lg:text-left mb-8 lg:hidden animate-fade-in-down">
                    <div class="flex items-center justify-center space-x-3 mb-4">
                        <div class="w-12 h-12 gradient-bg rounded-xl flex items-center justify-center shadow-lg transform rotate-3">
                            <i class="fas fa-newspaper text-white text-xl"></i>
                        </div>
                        <div class="text-left">
                            <h1 class="text-2xl font-bold text-gray-800">NewsPortal</h1>
                            <p class="text-xs text-gray-600 font-medium tracking-wide">ADMIN DASHBOARD</p>
                        </div>
                    </div>
                </div>
                
                <!-- Login Form Card -->
                <div class="glass-effect rounded-2xl shadow-2xl p-6 sm:p-8 relative overflow-hidden">
                    <!-- Top accent line -->
                    <div class="absolute top-0 left-0 w-full h-1 gradient-bg"></div>
                    
                    <h2 class="text-2xl font-bold text-center text-gray-800 mb-2">Welcome Back</h2>
                    <p class="text-center text-gray-500 mb-8 text-sm">Please enter your details to sign in</p>
                    
                    <?php if ($error): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg mb-6 flex items-start space-x-3 shadow-sm" role="alert">
                        <i class="fas fa-exclamation-circle mt-1 text-red-500"></i>
                        <span class="text-sm font-medium"><?php echo $error; ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <form class="space-y-5" method="POST" action="">
                        <!-- Role Selection -->
                        <div class="mb-5">
                            <label class="block text-sm font-semibold text-gray-700 mb-3">Select Role</label>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="role-card" onclick="selectRole('admin')" id="roleAdmin">
                                    <div class="role-icon admin-icon shadow-md">
                                        <i class="fas fa-user-shield text-white text-lg"></i>
                                    </div>
                                    <h4 class="text-center font-bold text-gray-800 text-sm">Admin</h4>
                                    <input type="radio" name="role" value="admin" class="hidden" required>
                                </div>
                                
                                <div class="role-card" onclick="selectRole('editor')" id="roleEditor">
                                    <div class="role-icon editor-icon shadow-md">
                                        <i class="fas fa-edit text-white text-lg"></i>
                                    </div>
                                    <h4 class="text-center font-bold text-gray-800 text-sm">Editor</h4>
                                    <input type="radio" name="role" value="editor" class="hidden">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form Fields -->
                        <div class="space-y-4">
                            <div>
                                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">
                                    Username
                                </label>
                                <div class="relative group">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-user text-gray-400 group-focus-within:text-primary transition-colors"></i>
                                    </div>
                                    <input id="username" name="username" type="text" required 
                                        class="pl-10 block w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary focus:outline-none transition-all text-base bg-gray-50 focus:bg-white" 
                                        placeholder="Enter your username">
                                </div>
                            </div>
                            
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                                    Password
                                </label>
                                <div class="relative group">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-lock text-gray-400 group-focus-within:text-primary transition-colors"></i>
                                    </div>
                                    <input id="password" name="password" type="password" required 
                                        class="pl-10 block w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary focus:outline-none transition-all text-base bg-gray-50 focus:bg-white" 
                                        placeholder="Enter your password">
                                    <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                        <i class="fas fa-eye text-gray-400 hover:text-primary transition-colors cursor-pointer p-2"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Login Button -->
                        <button type="submit" 
                            class="w-full flex justify-center items-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg shadow-blue-200 text-sm font-bold text-white gradient-bg hover:opacity-95 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-transform transform hover:-translate-y-0.5 active:translate-y-0">
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Sign In
                        </button>
                        
                        <!-- Terms 
                        <div class="text-center pt-2">
                            <p class="text-xs text-gray-500">
                                Protected by reCAPTCHA and subject to the
                                <a href="#" class="font-medium text-primary hover:text-primary-dark underline decoration-dotted">Privacy Policy</a>
                            </p>
                        </div>-->
                    </form>
                </div>
                
                <!-- Footer -->
                <div class="mt-8 text-center">
                    <p class="text-xs text-gray-500 font-medium">
                        &copy; <?php echo date('Y'); ?> NewsPortal. <span class="hidden sm:inline">All rights reserved.</span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Role selection
        function selectRole(role) {
            // Remove selected class from all cards
            document.querySelectorAll('.role-card').forEach(card => {
                card.classList.remove('selected');
                card.querySelector('input[type="radio"]').checked = false;
            });
            
            // Add selected class to clicked card
            const card = document.getElementById('role' + role.charAt(0).toUpperCase() + role.slice(1));
            card.classList.add('selected');
            card.querySelector('input[type="radio"]').checked = true;
        }
        
        // Set admin as default selected role
        document.addEventListener('DOMContentLoaded', function() {
            selectRole('admin');
        });
        
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = event.currentTarget.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const roleSelected = document.querySelector('input[name="role"]:checked');
            if (!roleSelected) {
                e.preventDefault();
                alert('Please select a role');
                return false;
            }
        });
        
        // Auto-focus username field
        document.getElementById('username').focus();
    </script>
</body>
</html>