<?php
require_once 'config/database.php';
check_login();

// Handle status update
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $sql = "UPDATE feedbacks SET status = 'approved' WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: feedbacks?msg=approved");
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $sql = "DELETE FROM feedbacks WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: feedbacks?msg=deleted");
    exit();
}

// Handle status update
if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    $sql = "UPDATE feedbacks SET status = 'read' WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: feedbacks?msg=updated");
    exit();
}

// Pagination settings
$limit = 10; // 10 rows per page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM feedbacks";
$count_result = $conn->query($count_sql);
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch feedbacks with pagination
$sql = "SELECT * FROM feedbacks ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedbacks - News Admin</title>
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
                <span class="text-gray-800">Feedbacks</span>
            </div>

            <?php if (isset($_GET['msg'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php 
                if ($_GET['msg'] == 'updated') echo 'Feedback marked as read!';
                if ($_GET['msg'] == 'deleted') echo 'Feedback deleted successfully!';
                if ($_GET['msg'] == 'approved') echo 'Feedback approved successfully!';
                ?>
            </div>
            <?php endif; ?>

            <h1 class="text-3xl font-bold text-gray-800 mb-6">User Feedbacks</h1>

            <div class="card bg-white p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Subject</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while ($row = $result->fetch_assoc()): ?>
                            <tr class="<?php echo $row['status'] == 'new' ? 'bg-blue-50' : ''; ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-gradient-to-r from-purple-500 to-purple-600 rounded-full flex items-center justify-center">
                                            <span class="text-white font-semibold"><?php echo strtoupper(substr($row['name'], 0, 2)); ?></span>
                                        </div>
                                        <div class="ml-4">
                                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($row['name']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($row['email']); ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <?php echo htmlspecialchars($row['subject'] ?? 'No Subject'); ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <div class="max-w-xs truncate" title="<?php echo htmlspecialchars($row['message']); ?>">
                                        <?php echo htmlspecialchars(substr($row['message'], 0, 50)) . '...'; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        <?php 
                                        if ($row['status'] == 'new') echo 'bg-blue-100 text-blue-800';
                                        elseif ($row['status'] == 'read') echo 'bg-gray-100 text-gray-800';
                                        else echo 'bg-green-100 text-green-800';
                                        ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <?php if ($row['status'] != 'approved'): ?>
                                    <a href="feedbacks?approve=<?php echo $row['id']; ?>" 
                                       class="text-green-600 hover:text-green-900 mr-3" title="Approve">
                                        <i class="fas fa-check-circle"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="feedbacks?delete=<?php echo $row['id']; ?>" 
                                       onclick="return confirm('Are you sure?')" 
                                       class="text-red-600 hover:text-red-900" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="mt-6 flex flex-col lg:flex-row justify-between items-center gap-4">
                    <!-- Showing count -->
                    <p class="text-gray-600 text-sm">
                        Showing <?php echo min($limit, $result->num_rows); ?> of <?php echo $total_rows; ?> feedbacks • Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </p>
                    
                    <!-- Pagination controls -->
                    <div class="pagination flex items-center gap-1">
                        <!-- Previous button -->
                        <?php if ($page > 1): ?>
                        <a href="feedbacks?page=<?php echo $page - 1; ?>" class="prev px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <?php else: ?>
                        <span class="disabled prev px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-200 rounded text-gray-400 cursor-not-allowed"><i class="fas fa-chevron-left"></i></span>
                        <?php endif; ?>

                        <!-- First page -->
                        <?php if ($page > 1): ?>
                        <a href="feedbacks?page=1" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors <?php if ($page == 1) echo 'bg-green-500 text-white border-green-500'; ?>">1</a>
                        <?php endif; ?>
                        
                        <!-- Dots after first page -->
                        <?php if ($page > 3): ?>
                        <span class="dots px-1 text-xs lg:text-sm text-gray-500">...</span>
                        <?php endif; ?>
                        
                        <!-- Page before current (if exists) -->
                        <?php if ($page - 1 > 1): ?>
                        <a href="feedbacks?page=<?php echo $page - 1; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors"><?php echo $page - 1; ?></a>
                        <?php endif; ?>
                        
                        <!-- Current page -->
                        <?php if ($page > 1 && $page < $total_pages): ?>
                        <a href="feedbacks?page=<?php echo $page; ?>" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500"><?php echo $page; ?></a>
                        <?php elseif ($page == 1): ?>
                        <a href="feedbacks?page=1" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500">1</a>
                        <?php elseif ($page == $total_pages): ?>
                        <a href="feedbacks?page=<?php echo $total_pages; ?>" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500"><?php echo $total_pages; ?></a>
                        <?php endif; ?>
                        
                        <!-- Page after current (if exists) -->
                        <?php if ($page + 1 < $total_pages): ?>
                        <a href="feedbacks?page=<?php echo $page + 1; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors"><?php echo $page + 1; ?></a>
                        <?php endif; ?>
                        
                        <!-- Dots before last page -->
                        <?php if ($page < $total_pages - 2): ?>
                        <span class="dots px-1 text-xs lg:text-sm text-gray-500">...</span>
                        <?php endif; ?>
                        
                        <!-- Last page -->
                        <?php if ($page < $total_pages): ?>
                        <a href="feedbacks?page=<?php echo $total_pages; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors <?php if ($page == $total_pages) echo 'bg-green-500 text-white border-green-500'; ?>"><?php echo $total_pages; ?></a>
                        <?php endif; ?>

                        <!-- Next button -->
                        <?php if ($page < $total_pages): ?>
                        <a href="feedbacks?page=<?php echo $page + 1; ?>" class="next px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php else: ?>
                        <span class="disabled next px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-200 rounded text-gray-400 cursor-not-allowed"><i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
