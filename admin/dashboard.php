<?php
require_once 'config/database.php';
check_login();

// Get statistics
$stats = [];

// Total news count
$result = $conn->query("SELECT COUNT(*) as count FROM news");
$stats['total_news'] = $result->fetch_assoc()['count'];

// Published news count
$result = $conn->query("SELECT COUNT(*) as count FROM news WHERE status = 'published'");
$stats['published_news'] = $result->fetch_assoc()['count'];

// Total categories
$result = $conn->query("SELECT COUNT(*) as count FROM categories");
$stats['total_categories'] = $result->fetch_assoc()['count'];

// Total users
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $result->fetch_assoc()['count'];

// New feedbacks
$result = $conn->query("SELECT COUNT(*) as count FROM feedbacks WHERE status = 'new'");
$stats['new_feedbacks'] = $result->fetch_assoc()['count'];

// Recent news - Only 10 most recent articles WITH CATEGORIES AND SUBCATEGORIES
$recent_news_sql = "SELECT n.*, u.full_name as author_name, 
                   GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as category_names,
                   GROUP_CONCAT(DISTINCT nc.subcategory SEPARATOR ' | ') as subcategories
                   FROM news n 
                   LEFT JOIN users u ON n.author_id = u.id 
                   LEFT JOIN news_categories nc ON n.id = nc.news_id
                   LEFT JOIN categories c ON nc.category_id = c.id
                   GROUP BY n.id
                   ORDER BY n.created_at DESC LIMIT 10";
$recent_news = $conn->query($recent_news_sql);

// Get all categories for mapping (to convert IDs to names)
$categories_sql = "SELECT id, name FROM categories";
$categories_result = $conn->query($categories_sql);
$categories_map = [];
while ($cat = $categories_result->fetch_assoc()) {
    $categories_map[$cat['id']] = $cat['name'];
}

// Top categories
$top_categories = $conn->query("SELECT c.*, COUNT(n.id) as news_count 
                                FROM categories c 
                                LEFT JOIN news n ON c.id = n.category_id 
                                GROUP BY c.id 
                                ORDER BY news_count DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - News Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .gradient-bg {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        }
        .gradient-bg-2 {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
        }
        .gradient-bg-3 {
            background: linear-gradient(135deg, #f54ea2 0%, #ff7676 100%);
        }
        .gradient-bg-4 {
            background: linear-gradient(135deg, var(--primary-dark) 0%, #198754 100%);
        }
        .card {
            transition: all 0.3s ease;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        
        /* Image Modal Styles */
        #imageModal {
            backdrop-filter: blur(4px);
            transition: all 0.3s ease;
            z-index: 9999;
        }

        #imageModal .bg-white {
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        #imageModal.hidden {
            opacity: 0;
            pointer-events: none;
        }

        #imageModal:not(.hidden) {
            opacity: 1;
            pointer-events: all;
        }

        #modalImage {
            transition: transform 0.3s ease;
        }

        #modalImage:hover {
            transform: scale(1.02);
        }

        /* Prevent body scroll when modal is open */
        body.modal-open {
            overflow: hidden;
        }

        /* Toast Animations */
        @keyframes fade-in {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fade-out {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(20px);
            }
        }

        .animate-fade-in {
            animation: fade-in 0.3s ease-out;
        }

        .animate-fade-out {
            animation: fade-out 0.3s ease-out;
        }
        
        /* Custom responsive styles */
        @media (max-width: 640px) {
            .mobile-grid {
                display: grid;
                grid-template-columns: repeat(1, 1fr);
                gap: 0.75rem;
            }
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.75rem;
            }
            .quick-actions-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.75rem;
            }
            
            /* Mobile table styles - show all columns */
            .table-container table {
                min-width: 100%;
                font-size: 0.75rem;
            }
            
            .table-container th,
            .table-container td {
                padding: 0.5rem;
                white-space: nowrap;
            }
            
            /* Increase image size on mobile */
            .table-container .flex-shrink-0 {
                height: 32px;
                width: 32px;
            }
            
            .table-container img,
            .table-container .bg-gray-200 {
                height: 32px;
                width: 32px;
                border-radius: 6px;
                cursor: pointer;
            }
            
            /* Mobile modal adjustments */
            #imageModal .bg-white {
                max-width: 95vw;
                max-height: 85vh;
            }
            
            #modalImage {
                max-height: 50vh;
            }
            
            /* Subcategory badges */
            .subcategory-badge {
                display: inline-block;
                max-width: 100px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                font-size: 0.7rem;
            }
        }
        
        @media (min-width: 641px) and (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
                margin-bottom: 1.5rem;
            }
            .quick-actions-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            /* Tablet table styles */
            .table-container table {
                min-width: 100%;
                font-size: 0.875rem;
            }
            
            .table-container th:nth-child(4),
            .table-container td:nth-child(4) {
                display: table-cell;
            }
            
            /* Tablet image size */
            .table-container .flex-shrink-0 {
                height: 40px;
                width: 40px;
            }
            
            .table-container img,
            .table-container .bg-gray-200 {
                height: 40px;
                width: 40px;
                border-radius: 8px;
                cursor: pointer;
            }
            
            .subcategory-badge {
                font-size: 0.8rem;
            }
        }
        
        @media (min-width: 769px) and (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 1rem;
                margin-bottom: 2rem;
            }
            .quick-actions-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 1rem;
            }
            
            /* Desktop image size */
            .table-container .flex-shrink-0 {
                height: 40px;
                width: 40px;
            }
            
            .table-container img,
            .table-container .bg-gray-200 {
                height: 40px;
                width: 40px;
                border-radius: 8px;
                cursor: pointer;
            }
            
            .subcategory-badge {
                font-size: 0.85rem;
            }
        }
        
        @media (min-width: 1025px) {
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 1.5rem;
                margin-bottom: 2rem;
            }
            .quick-actions-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 1.5rem;
            }
            
            /* Desktop image size */
            .table-container .flex-shrink-0 {
                height: 40px;
                width: 40px;
            }
            
            .table-container img,
            .table-container .bg-gray-200 {
                height: 40px;
                width: 40px;
                border-radius: 8px;
                cursor: pointer;
            }
            
            .subcategory-badge {
                font-size: 0.9rem;
            }
        }
        
        /* Hover effects for cards */
        .quick-action-card {
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        .quick-action-card:hover {
            border-color: var(--primary);
            box-shadow: 0 10px 25px -5px rgba(7, 69, 117, 0.1);
        }
        
        /* Responsive table text */
        @media (max-width: 768px) {
            .table-responsive-text {
                font-size: 0.75rem;
            }
            .table-responsive-padding {
                padding: 0.5rem;
            }
        }
        
        /* Better spacing for mobile */
        @media (max-width: 640px) {
            .lg\:ml-64 {
                margin-left: 0;
            }
            
            .p-4 {
                padding: 1rem;
            }
            
            .mt-8 {
                margin-top: 1.5rem;
            }
            
            .mb-8 {
                margin-bottom: 1.5rem;
            }
            
            .mb-4 {
                margin-bottom: 0.75rem;
            }
            
            .mb-6 {
                margin-bottom: 1rem;
            }
            
            .card {
                margin-bottom: 1rem;
            }
            
            /* Adjust table row spacing */
            .table-container tr {
                border-bottom: 1px solid #e5e7eb;
            }
            
            .table-container td {
                padding-top: 0.75rem;
                padding-bottom: 0.75rem;
            }
        }
        
        /* Tablet spacing */
        @media (min-width: 641px) and (max-width: 768px) {
            .lg\:ml-64 {
                margin-left: 0;
            }
            
            .p-4 {
                padding: 1.5rem;
            }
            
            .mt-8 {
                margin-top: 2rem;
            }
            
            .mb-8 {
                margin-bottom: 2rem;
            }
            
            .card {
                margin-bottom: 1.5rem;
            }
        }
        
        /* Desktop spacing */
        @media (min-width: 769px) {
            .mt-8 {
                margin-top: 2rem;
            }
            
            .mb-8 {
                margin-bottom: 2rem;
            }
        }
        
        /* Subcategory badge styles */
        .subcategory-badge {
            display: inline-block;
            padding: 2px 6px;
            margin: 1px;
            background-color: #e0f7fa;
            color: #006064;
            border-radius: 4px;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .category-badge {
            display: inline-block;
            padding: 2px 8px;
            margin: 1px;
            background-color: #e3f2fd;
            color: #1565c0;
            border-radius: 4px;
            font-weight: 500;
            font-size: 0.75rem;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="lg:ml-64 p-4 lg:p-8 transition-all duration-300">
        
        <?php include 'includes/header.php'; ?>
        
        <div class="mt-8">
            <!-- Stats Cards -->
            <div class="stats-grid grid mb-6 lg:mb-8">
                <div class="card bg-white p-4 lg:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-2xl lg:text-3xl font-bold text-gray-800"><?php echo $stats['total_news']; ?></p>
                            <p class="text-xs lg:text-sm text-gray-500">Total Articles</p>
                        </div>
                        <div class="w-10 h-10 lg:w-12 lg:h-12 gradient-bg-2 rounded-lg flex items-center justify-center">
                            <i class="fas fa-newspaper text-white text-sm lg:text-base"></i>
                        </div>
                    </div>
                </div>

                <div class="card bg-white p-4 lg:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-2xl lg:text-3xl font-bold text-gray-800"><?php echo $stats['published_news']; ?></p>
                            <p class="text-xs lg:text-sm text-gray-500">Published Articles</p>
                        </div>
                        <div class="w-10 h-10 lg:w-12 lg:h-12 gradient-bg-4 rounded-lg flex items-center justify-center">
                            <i class="fas fa-check-circle text-white text-sm lg:text-base"></i>
                        </div>
                    </div>
                </div>

                <div class="card bg-white p-4 lg:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-2xl lg:text-3xl font-bold text-gray-800"><?php echo $stats['total_categories']; ?></p>
                            <p class="text-xs lg:text-sm text-gray-500">Categories</p>
                        </div>
                        <div class="w-10 h-10 lg:w-12 lg:h-12 gradient-bg rounded-lg flex items-center justify-center">
                            <i class="fas fa-tags text-white text-sm lg:text-base"></i>
                        </div>
                    </div>
                </div>

                <div class="card bg-white p-4 lg:p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-2xl lg:text-3xl font-bold text-gray-800"><?php echo $stats['total_users']; ?></p>
                            <p class="text-xs lg:text-sm text-gray-500">Total Users</p>
                        </div>
                        <div class="w-10 h-10 lg:w-12 lg:h-12 gradient-bg-2 rounded-lg flex items-center justify-center">
                            <i class="fas fa-users text-white text-sm lg:text-base"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Area - Recent Articles Table (Full Width) -->
            <div class="mb-8">
                <div class="card bg-white p-4 lg:p-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 lg:mb-6">
                        <h3 class="text-lg lg:text-xl font-semibold text-gray-800 mb-2 sm:mb-0">Recent Articles</h3>
                        <div class="flex items-center space-x-2">
                            <?php if ($stats['new_feedbacks'] > 0): ?>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                <i class="fas fa-comment mr-1"></i> <?php echo $stats['new_feedbacks']; ?> new feedbacks
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="table-container">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 lg:px-6 py-3 text-left text-xs lg:text-sm font-medium text-gray-500 uppercase tracking-wider">Article</th>
                                    <th class="px-3 lg:px-6 py-3 text-left text-xs lg:text-sm font-medium text-gray-500 uppercase tracking-wider">Categories</th>
                                    <th class="px-3 lg:px-6 py-3 text-left text-xs lg:text-sm font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-3 lg:px-6 py-3 text-left text-xs lg:text-sm font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php while ($news = $recent_news->fetch_assoc()): 
                                    // Process subcategories from news_categories table
                                    $subcategories_display = '';
                                    $subcategories_array = [];
                                    if (!empty($news['subcategories'])) {
                                        // Split by pipe separator
                                        $subcat_raw = explode(' | ', $news['subcategories']);
                                        // Remove empty entries and get unique values
                                        $subcat_raw = array_filter(array_unique($subcat_raw));
                                        if (!empty($subcat_raw)) {
                                            $subcategories_array = $subcat_raw;
                                            $subcategories_display = implode(', ', array_slice($subcat_raw, 0, 3));
                                        }
                                    }
                                    
                                    // Process categories from news_categories table
                                    $categories_display = '';
                                    $categories_array = [];
                                    if (!empty($news['category_names'])) {
                                        $categories_array = explode(', ', $news['category_names']);
                                        $categories_display = implode(', ', array_slice($categories_array, 0, 2));
                                    }
                                ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-3 lg:px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0">
                                                <?php if ($news['featured_image']): ?>
                                                <img class="rounded-lg object-cover hover:opacity-90 transition-opacity cursor-pointer" 
                                                     src="<?php echo htmlspecialchars($news['featured_image']); ?>" 
                                                     alt="Featured Image"
                                                     onclick="openImageModal('<?php echo htmlspecialchars($news['featured_image']); ?>', '<?php echo htmlspecialchars($news['title']); ?>')">
                                                <?php else: ?>
                                                <div class="bg-gray-200 flex items-center justify-center cursor-not-allowed">
                                                    <i class="fas fa-image text-gray-400"></i>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="ml-2 lg:ml-4">
                                                <div class="text-xs lg:text-sm font-medium text-gray-900 truncate max-w-[150px] lg:max-w-xs" title="<?php echo htmlspecialchars($news['title']); ?>">
                                                    <?php echo htmlspecialchars($news['title']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 lg:px-6 py-4">
                                        <div class="flex flex-wrap gap-1 max-w-[120px] lg:max-w-[150px]">
                                            <?php if (!empty($categories_array)): 
                                                $display_limit = (count($categories_array) > 2) ? 2 : count($categories_array);
                                                foreach (array_slice($categories_array, 0, $display_limit) as $cat_name):
                                            ?>
                                                <span class="category-badge truncate" title="<?php echo htmlspecialchars(trim($cat_name)); ?>">
                                                    <?php echo htmlspecialchars(trim($cat_name)); ?>
                                                </span>
                                            <?php endforeach; 
                                                if (count($categories_array) > $display_limit): ?>
                                                <span class="px-1.5 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                                    +<?php echo count($categories_array) - $display_limit; ?>
                                                </span>
                                            <?php endif; else: ?>
                                                <span class="text-xs lg:text-sm text-gray-500 italic">-</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <!-- <td class="px-3 lg:px-6 py-4">
                                        <div class="flex flex-wrap gap-1 max-w-[120px] lg:max-w-[150px]">
                                            <?php if (!empty($subcategories_array)): 
                                                $subcat_limit = (count($subcategories_array) > 2) ? 2 : count($subcategories_array);
                                                foreach (array_slice($subcategories_array, 0, $subcat_limit) as $subcat):
                                                    if (!empty(trim($subcat))):
                                            ?>
                                                <span class="subcategory-badge truncate" title="<?php echo htmlspecialchars(trim($subcat)); ?>">
                                                    <?php echo htmlspecialchars(trim($subcat)); ?>
                                                </span>
                                            <?php 
                                                    endif;
                                                endforeach; 
                                                if (count($subcategories_array) > $subcat_limit): ?>
                                                <span class="px-1.5 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                                    +<?php echo count($subcategories_array) - $subcat_limit; ?>
                                                </span>
                                            <?php endif; else: ?>
                                                <span class="text-xs lg:text-sm text-gray-500 italic">-</span>
                                            <?php endif; ?>
                                        </div>
                                    </td> -->
                                    <td class="px-3 lg:px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?php echo $news['status'] == 'published' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                            <?php echo ucfirst($news['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-3 lg:px-6 py-4 whitespace-nowrap text-xs lg:text-sm text-gray-500">
                                        <?php echo date('M d, Y', strtotime($news['created_at'])); ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-6 text-left">
                        <a href="news" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white gradient-bg hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            <i class="fas fa-list mr-2"></i> View All Articles
                        </a>
                    </div>
                </div>
            </div>

            <!-- Quick Actions (Now at Bottom) -->
            <div class="mt-8">
                <h3 class="text-lg lg:text-xl font-semibold text-gray-800 mb-4">Quick Actions</h3>
                <div class="quick-actions-grid grid">
                    <a href="add_news" class="quick-action-card block bg-white p-4 lg:p-5 hover:shadow-lg transition-all">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 lg:w-14 lg:h-14 gradient-bg rounded-lg flex items-center justify-center mb-3">
                                <i class="fas fa-plus text-white text-lg lg:text-xl"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm lg:text-base text-gray-800">Add News</p>
                                <p class="text-xs lg:text-sm text-gray-500 mt-1">Create new article</p>
                            </div>
                        </div>
                    </a>

                    <a href="add_category" class="quick-action-card block bg-white p-4 lg:p-5 hover:shadow-lg transition-all">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 lg:w-14 lg:h-14 gradient-bg-2 rounded-lg flex items-center justify-center mb-3">
                                <i class="fas fa-folder-plus text-white text-lg lg:text-xl"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm lg:text-base text-gray-800">Add Category</p>
                                <p class="text-xs lg:text-sm text-gray-500 mt-1">Manage categories</p>
                            </div>
                        </div>
                    </a>

                    <a href="users" class="quick-action-card block bg-white p-4 lg:p-5 hover:shadow-lg transition-all">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 lg:w-14 lg:h-14 gradient-bg-3 rounded-lg flex items-center justify-center mb-3">
                                <i class="fas fa-users text-white text-lg lg:text-xl"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm lg:text-base text-gray-800">Manage Users</p>
                                <p class="text-xs lg:text-sm text-gray-500 mt-1">View all users</p>
                            </div>
                        </div>
                    </a>

                    <a href="feedbacks" class="quick-action-card block bg-white p-4 lg:p-5 hover:shadow-lg transition-all">
                        <div class="flex flex-col items-center text-center">
                            <div class="w-12 h-12 lg:w-14 lg:h-14 gradient-bg-4 rounded-lg flex items-center justify-center mb-3">
                                <i class="fas fa-comments text-white text-lg lg:text-xl"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm lg:text-base text-gray-800">Feedbacks</p>
                                <p class="text-xs lg:text-sm text-gray-500 mt-1">
                                    <?php echo $stats['new_feedbacks']; ?> new
                                </p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
            
        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 hidden p-4">
        <div class="bg-white rounded-lg max-w-4xl w-full max-h-[90vh] overflow-hidden shadow-2xl">
            <!-- Modal Header -->
            <div class="flex justify-between items-center p-4 border-b border-gray-200">
                <h3 id="modalTitle" class="text-lg font-semibold text-gray-800 truncate"></h3>
                <button onclick="closeImageModal()" class="text-gray-400 hover:text-gray-600 text-xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <!-- Modal Body -->
            <div class="p-4 overflow-auto max-h-[70vh]">
                <div class="flex flex-col items-center">
                    <img id="modalImage" src="" alt="" class="max-w-full max-h-[60vh] object-contain rounded-lg shadow-lg">
                    <div class="mt-4 text-center w-full">
                        <p id="imageInfo" class="text-sm text-gray-500 mt-2"></p>
                        <a id="imageLink" href="" target="_blank" class="inline-block mt-3 text-blue-600 hover:text-blue-800 text-sm font-medium">
                            <i class="fas fa-external-link-alt mr-1"></i> Open in new tab
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="p-4 border-t border-gray-200 bg-gray-50">
                <div class="flex justify-end space-x-3">
                    <button onclick="closeImageModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors">
                        Close
                    </button>
                    <button onclick="downloadImage()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-download mr-2"></i> Download
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Make table rows clickable on mobile
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('click', function(e) {
                    if (window.innerWidth < 768) {
                        const titleCell = this.querySelector('td:first-child');
                        const title = titleCell.textContent.trim();
                        console.log('Clicked on:', title);
                    }
                });
            });
            
            // Add keyboard support for modal
            document.addEventListener('keydown', function(e) {
                const modal = document.getElementById('imageModal');
                if (!modal.classList.contains('hidden')) {
                    if (e.key === 'Escape') {
                        closeImageModal();
                    }
                    if (e.key === 'd' || e.key === 'D') {
                        downloadImage();
                    }
                }
            });
            
            // Add click outside to close modal
            const modal = document.getElementById('imageModal');
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeImageModal();
                }
            });
            
            // Add tooltip for subcategory badges on hover
            const subcategoryBadges = document.querySelectorAll('.subcategory-badge');
            subcategoryBadges.forEach(badge => {
                const title = badge.getAttribute('title');
                if (title) {
                    badge.addEventListener('mouseenter', function(e) {
                        const tooltip = document.createElement('div');
                        tooltip.className = 'fixed bg-gray-800 text-white text-xs px-2 py-1 rounded shadow-lg z-50';
                        tooltip.textContent = title;
                        document.body.appendChild(tooltip);
                        
                        const rect = badge.getBoundingClientRect();
                        tooltip.style.left = (rect.left + window.scrollX) + 'px';
                        tooltip.style.top = (rect.top + window.scrollY - 30) + 'px';
                        
                        badge._tooltip = tooltip;
                    });
                    
                    badge.addEventListener('mouseleave', function() {
                        if (badge._tooltip) {
                            badge._tooltip.remove();
                            delete badge._tooltip;
                        }
                    });
                }
            });
            
            // Add tooltip for category badges on hover
            const categoryBadges = document.querySelectorAll('.category-badge');
            categoryBadges.forEach(badge => {
                const title = badge.getAttribute('title');
                if (title) {
                    badge.addEventListener('mouseenter', function(e) {
                        const tooltip = document.createElement('div');
                        tooltip.className = 'fixed bg-gray-800 text-white text-xs px-2 py-1 rounded shadow-lg z-50';
                        tooltip.textContent = title;
                        document.body.appendChild(tooltip);
                        
                        const rect = badge.getBoundingClientRect();
                        tooltip.style.left = (rect.left + window.scrollX) + 'px';
                        tooltip.style.top = (rect.top + window.scrollY - 30) + 'px';
                        
                        badge._tooltip = tooltip;
                    });
                    
                    badge.addEventListener('mouseleave', function() {
                        if (badge._tooltip) {
                            badge._tooltip.remove();
                            delete badge._tooltip;
                        }
                    });
                }
            });
        });
        
        // Image Modal Functions
        function openImageModal(imageSrc, title) {
            const modal = document.getElementById('imageModal');
            const modalImage = document.getElementById('modalImage');
            const modalTitle = document.getElementById('modalTitle');
            const imageInfo = document.getElementById('imageInfo');
            const imageLink = document.getElementById('imageLink');
            
            // Set modal content
            modalImage.src = imageSrc;
            modalTitle.textContent = title;
            imageLink.href = imageSrc;
            
            // Get image dimensions and info
            const img = new Image();
            img.onload = function() {
                const fileSize = getFileSizeFromURL(imageSrc);
                imageInfo.innerHTML = `
                    Dimensions: ${this.width} × ${this.height} pixels<br>
                    ${fileSize ? `Size: ${fileSize}` : ''}
                `;
            };
            img.src = imageSrc;
            
            // Show modal
            modal.classList.remove('hidden');
            document.body.classList.add('modal-open');
            
            // Focus on close button for accessibility
            setTimeout(() => {
                modal.querySelector('button[onclick="closeImageModal()"]').focus();
            }, 100);
        }
        
        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.add('hidden');
            document.body.classList.remove('modal-open');
        }
        
        function downloadImage() {
            const imageSrc = document.getElementById('modalImage').src;
            const title = document.getElementById('modalTitle').textContent;
            
            // Create a temporary link element
            const link = document.createElement('a');
            link.href = imageSrc;
            
            // Extract filename from URL or use title
            const filename = imageSrc.split('/').pop() || 'image';
            const cleanTitle = title.replace(/[^a-z0-9]/gi, '_').toLowerCase();
            link.download = `${cleanTitle}_${filename}`;
            
            // Trigger download
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Show download confirmation
            showToast('Image download started!');
        }
        
        function getFileSizeFromURL(url) {
            try {
                return '';
            } catch (e) {
                return '';
            }
        }
        
        function showToast(message) {
            // Create toast element
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-4 right-4 bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg z-50 animate-fade-in';
            toast.textContent = message;
            
            // Add to document
            document.body.appendChild(toast);
            
            // Remove after 3 seconds
            setTimeout(() => {
                toast.classList.add('animate-fade-out');
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 3000);
        }
    </script>
</body>
</html>