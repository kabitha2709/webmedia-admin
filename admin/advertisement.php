<?php
require_once 'config/database.php';
check_login();

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $sql = "DELETE FROM advertisements WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: advertisement?msg=deleted");
    exit();
}

// Pagination settings
$limit = 10; // 10 rows per page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM advertisements";
$count_result = $conn->query($count_sql);
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch advertisements with pagination
// Warning: This assumes 'advertisements' table exists. 
// If it doesn't, you need to create it:
// CREATE TABLE advertisements (
//   id INT AUTO_INCREMENT PRIMARY KEY,
//   title VARCHAR(255) NOT NULL,
//   image VARCHAR(255),
//   link VARCHAR(500),
//   status ENUM('active', 'inactive') DEFAULT 'active',
//   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
// );
$sql = "SELECT * FROM advertisements ORDER BY created_at DESC LIMIT ? OFFSET ?";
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
    <title>Advertisements - News Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #198754;
            --primary-dark: #063921ff;
            --secondary: #50ffadff;
        }
        .bg-gradient{
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        .card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="lg:ml-64 p-4 lg:p-8 transition-all duration-300">
        <?php include 'includes/header.php'; ?>
        
        <div class="mt-8">
            <!-- Breadcrumbs -->
            <div class="hidden lg:flex items-center space-x-2 text-sm text-gray-500 mb-6">
                <i class="fas fa-home"></i>
                <span>/</span>
                <a href="dashboard" class="hover:text-gray-700">Dashboard</a>
                <span>/</span>
                <span class="text-gray-800">Advertisements</span>
            </div>

            <!-- Success Message -->
            <?php if (isset($_GET['msg'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline">
                    <?php 
                    if ($_GET['msg'] == 'added') echo 'Advertisement added successfully!';
                    if ($_GET['msg'] == 'updated') echo 'Advertisement updated successfully!';
                    if ($_GET['msg'] == 'deleted') echo 'Advertisement deleted successfully!';
                    ?>
                </span>
            </div>
            <?php endif; ?>

            <!-- Header -->
            <div class="flex flex-row justify-between items-center mb-6 gap-4">
                <h1 class="text-3xl font-bold text-gray-800">Advertisements</h1>
                <a href="add_advertisement" class="bg-gradient text-white px-4 py-2 lg:px-6 lg:py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    <span class="lg:hidden">Add</span>
                    <span class="hidden lg:inline">Add Advertisement</span>
                </a>
            </div>

            <!-- Advertisements Table -->
            <div class="card bg-white p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Advertisement</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Link</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $row['id']; ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <?php if (!empty($row['image'])): ?>
                                                <img src="../<?php echo htmlspecialchars($row['image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($row['title']); ?>" 
                                                     data-title="<?php echo htmlspecialchars($row['title']); ?>"
                                                     class="h-10 w-16 object-cover rounded mr-3 cursor-pointer hover:shadow-md transition-all border border-gray-200"
                                                     onclick="openImageModal(this.src, this.dataset.title)">
                                            <?php else: ?>
                                                <div class="h-10 w-16 bg-gray-200 rounded mr-3 flex items-center justify-center cursor-default">
                                                    <i class="fas fa-image text-gray-400"></i>
                                                </div>
                                            <?php endif; ?>
                                            <span class="font-medium text-gray-900"><?php echo htmlspecialchars($row['title']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-500">
                                        <a href="<?php echo htmlspecialchars($row['link']); ?>" target="_blank" class="hover:underline">
                                            <?php echo htmlspecialchars(substr($row['link'], 0, 30)) . (strlen($row['link']) > 30 ? '...' : ''); ?>
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $row['status'] == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="edit_advertisement?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="advertisement?delete=<?php echo $row['id']; ?>" 
                                           onclick="return confirm('Are you sure you want to delete this advertisement?')" 
                                           class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-gray-500">No advertisements found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="mt-6 flex flex-col lg:flex-row justify-between items-center gap-4">
                    <!-- Showing count -->
                    <p class="text-gray-600 text-sm">
                        Showing <?php echo min($limit, $result->num_rows); ?> of <?php echo $total_rows; ?> advertisements • Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </p>
                    
                    <!-- Pagination controls -->
                    <div class="pagination flex items-center gap-1">
                        <!-- Previous button -->
                        <?php if ($page > 1): ?>
                        <a href="advertisement?page=<?php echo $page - 1; ?>" class="prev px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <?php else: ?>
                        <span class="disabled prev px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-200 rounded text-gray-400 cursor-not-allowed"><i class="fas fa-chevron-left"></i></span>
                        <?php endif; ?>

                        <!-- First page -->
                        <?php if ($page > 1): ?>
                        <a href="advertisement?page=1" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors <?php if ($page == 1) echo 'bg-green-500 text-white border-green-500'; ?>">1</a>
                        <?php endif; ?>
                        
                        <!-- Dots after first page -->
                        <?php if ($page > 3): ?>
                        <span class="dots px-1 text-xs lg:text-sm text-gray-500">...</span>
                        <?php endif; ?>
                        
                        <!-- Page before current (if exists) -->
                        <?php if ($page - 1 > 1): ?>
                        <a href="advertisement?page=<?php echo $page - 1; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors"><?php echo $page - 1; ?></a>
                        <?php endif; ?>
                        
                        <!-- Current page -->
                        <?php if ($page > 1 && $page < $total_pages): ?>
                        <a href="advertisement?page=<?php echo $page; ?>" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500"><?php echo $page; ?></a>
                        <?php elseif ($page == 1): ?>
                        <a href="advertisement?page=1" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500">1</a>
                        <?php elseif ($page == $total_pages): ?>
                        <a href="advertisement?page=<?php echo $total_pages; ?>" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500"><?php echo $total_pages; ?></a>
                        <?php endif; ?>
                        
                        <!-- Page after current (if exists) -->
                        <?php if ($page + 1 < $total_pages): ?>
                        <a href="advertisement?page=<?php echo $page + 1; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors"><?php echo $page + 1; ?></a>
                        <?php endif; ?>
                        
                        <!-- Dots before last page -->
                        <?php if ($page < $total_pages - 2): ?>
                        <span class="dots px-1 text-xs lg:text-sm text-gray-500">...</span>
                        <?php endif; ?>
                        
                        <!-- Last page -->
                        <?php if ($page < $total_pages): ?>
                        <a href="advertisement?page=<?php echo $total_pages; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors <?php if ($page == $total_pages) echo 'bg-green-500 text-white border-green-500'; ?>"><?php echo $total_pages; ?></a>
                        <?php endif; ?>

                        <!-- Next button -->
                        <?php if ($page < $total_pages): ?>
                        <a href="advertisement?page=<?php echo $page + 1; ?>" class="next px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors">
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

    <!-- Image View Modal -->
    <div id="imageModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/90 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop"></div>

        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <!-- Modal Panel -->
                <div class="relative transform overflow-hidden rounded-lg text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-4xl opacity-0 scale-95" id="modalPanel">
                    
                    <!-- Close Button -->
                    <button onclick="closeImageModal()" class="absolute top-2 right-2 z-20 p-2 bg-black/50 text-white rounded-full hover:bg-black/70 focus:outline-none transition-colors">
                        <i class="fas fa-times text-xl w-6 h-6 flex items-center justify-center"></i>
                    </button>

                    <!-- Image Container -->
                    <div class="bg-transparent flex flex-col items-center justify-center">
                        <img id="modalImage" src="" alt="Advertisement Preview" class="max-w-full max-h-[85vh] object-contain rounded-lg shadow-2xl">
                        <p id="modalCaption" class="mt-4 text-white text-lg font-medium text-center px-4"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('imageModal');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const modalPanel = document.getElementById('modalPanel');
        const modalImg = document.getElementById('modalImage');
        const modalCaption = document.getElementById('modalCaption');
        const body = document.body;

        function openImageModal(src, title) {
            // Set content
            modalImg.src = src;
            modalCaption.textContent = title || 'Advertisement Preview';
            
            // Show modal
            modal.classList.remove('hidden');
            
            // Animate in
            requestAnimationFrame(() => {
                modalBackdrop.classList.remove('opacity-0');
                modalPanel.classList.remove('opacity-0', 'scale-95');
                modalPanel.classList.add('opacity-100', 'scale-100');
            });
            
            // Prevent scrolling
            body.style.overflow = 'hidden';
        }

        function closeImageModal() {
            // Animate out
            modalBackdrop.classList.add('opacity-0');
            modalPanel.classList.remove('opacity-100', 'scale-100');
            modalPanel.classList.add('opacity-0', 'scale-95');
            
            // Wait for animation to finish
            setTimeout(() => {
                modal.classList.add('hidden');
                modalImg.src = '';
                body.style.overflow = '';
            }, 300);
        }

        // Close on click outside
        modal.addEventListener('click', function(e) {
            if (e.target.closest('#modalPanel') === null) {
                closeImageModal();
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeImageModal();
            }
        });
    </script>
</body>
</html>
