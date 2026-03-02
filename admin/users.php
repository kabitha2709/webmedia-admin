<?php
require_once 'config/database.php';
check_login();

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $sql = "DELETE FROM users WHERE id = ? AND id != ?";
    $stmt = $conn->prepare($sql);
    $current_user = $_SESSION['admin_id'];
    $stmt->bind_param("ii", $id, $current_user);
    $stmt->execute();
    header("Location: users.php?msg=deleted");
    exit();
}

// Fetch all users
$sql = "SELECT * FROM users ORDER BY created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - News Admin</title>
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
        .bg-gradient { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); }
        .card { border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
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
                <a href="dashboard" class="hover:text-gray-700">Dashboard</a>
                <span>/</span>
                <span class="text-gray-800">Users</span>
            </div>

            <?php if (isset($_GET['msg'])): ?>
            <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">
                <?php 
                if ($_GET['msg'] == 'added') echo 'User added successfully!';
                if ($_GET['msg'] == 'updated') echo 'User updated successfully!';
                if ($_GET['msg'] == 'deleted') echo 'User deleted successfully!';
                ?>
            </div>
            <?php endif; ?>

            <div class="flex flex-row justify-between items-center mb-6 gap-4">
                <h1 class="text-3xl font-bold text-gray-800">User Management</h1>
                <a href="add_user" class="bg-gradient text-white px-4 py-2 lg:px-6 lg:py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    <span class="lg:hidden">Add</span>
                    <span class="hidden lg:inline">Add User</span>
                </a>
            </div>

            <div class="card bg-white p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Joined</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center">
                                            <span class="text-white font-semibold"><?php echo strtoupper(substr($row['full_name'], 0, 2)); ?></span>
                                        </div>
                                        <div class="ml-4">
                                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                            <div class="text-sm text-gray-500">@<?php echo htmlspecialchars($row['username']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($row['email']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        <?php 
                                        if ($row['role'] == 'admin') echo 'bg-purple-100 text-purple-800';
                                        elseif ($row['role'] == 'editor') echo 'bg-blue-100 text-blue-800';
                                        else echo 'bg-gray-100 text-gray-800';
                                        ?>">
                                        <?php echo ucfirst($row['role']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        <?php echo $row['status'] == 'active' ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="edit_user?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($row['id'] != $_SESSION['admin_id']): ?>
                                    <a href="users?delete=<?php echo $row['id']; ?>" 
                                       onclick="return confirm('Are you sure?')" 
                                       class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
