<?php
require_once 'config/database.php';
check_login();

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Fetch news to get featured image path
    $fetch_sql = "SELECT featured_image FROM news WHERE id = ?";
    $fetch_stmt = $conn->prepare($fetch_sql);
    $fetch_stmt->bind_param("i", $id);
    $fetch_stmt->execute();
    $fetch_result = $fetch_stmt->get_result();
    
    if ($fetch_result->num_rows > 0) {
        $news_row = $fetch_result->fetch_assoc();
        
        // Delete featured image file if it exists
        if (!empty($news_row['featured_image']) && file_exists($news_row['featured_image'])) {
            @unlink($news_row['featured_image']);
        }
        
        // Delete position images from database and filesystem
        $pos_sql = "SELECT image_path FROM position_images WHERE news_id = ?";
        $pos_stmt = $conn->prepare($pos_sql);
        $pos_stmt->bind_param("i", $id);
        $pos_stmt->execute();
        $pos_result = $pos_stmt->get_result();
        
        while ($pos_row = $pos_result->fetch_assoc()) {
            if (!empty($pos_row['image_path']) && file_exists($pos_row['image_path'])) {
                @unlink($pos_row['image_path']);
            }
        }
        $pos_stmt->close();
        
        // Delete position images records
        $del_pos_sql = "DELETE FROM position_images WHERE news_id = ?";
        $del_pos_stmt = $conn->prepare($del_pos_sql);
        $del_pos_stmt->bind_param("i", $id);
        $del_pos_stmt->execute();
        $del_pos_stmt->close();
    }
    $fetch_stmt->close();
    
    // Delete news categories
    $del_cat_sql = "DELETE FROM news_categories WHERE news_id = ?";
    $del_cat_stmt = $conn->prepare($del_cat_sql);
    $del_cat_stmt->bind_param("i", $id);
    $del_cat_stmt->execute();
    $del_cat_stmt->close();
    
    // Delete news
    $sql = "DELETE FROM news WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: news.php?msg=deleted");
    exit();
}

// Pagination variables
$limit = 10; // Number of items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1); // Ensure page is at least 1
$offset = ($page - 1) * $limit;

// Get total count of news
$count_sql = "SELECT COUNT(*) as total FROM news";
$count_result = $conn->query($count_sql);
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch news with pagination and category names AND subcategories using JOIN
$sql = "SELECT n.*, u.full_name as author_name, 
        GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as category_names,
        GROUP_CONCAT(DISTINCT nc.subcategory SEPARATOR ' | ') as subcategories
        FROM news n 
        LEFT JOIN users u ON n.author_id = u.id 
        LEFT JOIN news_categories nc ON n.id = nc.news_id
        LEFT JOIN categories c ON nc.category_id = c.id
        GROUP BY n.id
        ORDER BY n.created_at DESC 
        LIMIT ? OFFSET ?";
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
    <title>News - News Admin</title>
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
        .gradient-bg {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .bg-gradient{
            background: linear-gradient(90deg, var(--primary), var(--primary-dark));
            color: white;
        }
        
        /* Pagination base styles */
        .pagination {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 20px;
            gap: 4px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 6px;
            color: #333;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }
        
        .pagination a:hover {
            background-color: #f1f5f9;
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }
        
        .pagination .active {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border-color: var(--primary);
            box-shadow: 0 2px 4px rgba(7, 69, 117, 0.2);
        }
        
        .pagination .disabled {
            color: #94a3b8;
            cursor: not-allowed;
            background-color: #f8fafc;
        }
        
        .pagination .prev, .pagination .next {
            background-color: white;
            border: 1px solid #e2e8f0;
            padding: 8px 16px;
            font-weight: 500;
        }
        
        .pagination .prev:hover, .pagination .next:hover {
            background-color: #f1f5f9;
            border-color: #cbd5e1;
        }
        
        .pagination .dots {
            color: #64748b;
            background: none;
            border: none;
            min-width: 20px;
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
        
        /* Mobile Responsive Styles with proper margins */
        @media (max-width: 640px) {
            /* Layout adjustments */
            .lg\:ml-64 {
                margin-left: 0 !important;
            }
            
            .p-4 {
                padding: 1rem;
            }
            
            .lg\:p-8 {
                padding: 1rem !important;
            }
            
            /* Margin adjustments for mobile */
            .mt-8 {
                margin-top: 1.5rem !important;
            }
            
            .mb-6 {
                margin-bottom: 1.25rem !important;
            }
            
            .mb-4 {
                margin-bottom: 1rem !important;
            }
            
            .mt-6 {
                margin-top: 1.25rem !important;
            }
            
            /* Header adjustments */
            .flex-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
                margin-bottom: 1.5rem !important;
            }
            
            .flex-row a {
                width: 100%;
                text-align: center;
                padding: 0.75rem 1rem;
                margin-top: 0.5rem;
            }
            
            /* Table container - Show all columns with scroll */
            .overflow-x-auto {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                width: 100%;
                margin-bottom: 1rem;
                display: block;
            }
            
            .overflow-x-auto table {
                min-width: 900px;
                font-size: 0.75rem;
                margin-bottom: 0.5rem;
            }
            
            /* Table cell adjustments */
            .px-3, .lg\:px-6 {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }
            
            .py-3, .lg\:py-3 {
                padding-top: 0.75rem !important;
                padding-bottom: 0.75rem !important;
            }
            
            .py-4, .lg\:py-4 {
                padding-top: 0.75rem !important;
                padding-bottom: 0.75rem !important;
            }
            
            /* Make all columns visible */
            table th,
            table td {
                display: table-cell !important;
            }
            
            /* Column width adjustments for mobile */
            table th:nth-child(1),
            table td:nth-child(1) {
                width: 70px;
                min-width: 70px;
            }
            
            table th:nth-child(2),
            table td:nth-child(2) {
                width: 150px;
                min-width: 150px;
            }
            
            table th:nth-child(3),
            table td:nth-child(3) {
                width: 120px;
                min-width: 120px;
            }
            
            table th:nth-child(4),
            table td:nth-child(4) {
                width: 120px;
                min-width: 120px;
            }
            
            table th:nth-child(5),
            table td:nth-child(5) {
                width: 100px;
                min-width: 100px;
            }
            
            table th:nth-child(6),
            table td:nth-child(6) {
                width: 100px;
                min-width: 100px;
            }
            
            table th:nth-child(7),
            table td:nth-child(7) {
                width: 80px;
                min-width: 80px;
            }
            
            /* Text size adjustments */
            .text-3xl {
                font-size: 1.75rem !important;
                margin-bottom: 0.25rem !important;
            }
            
            .text-sm {
                font-size: 0.875rem !important;
            }
            
            .text-xs {
                font-size: 0.75rem !important;
            }
            
            /* Image adjustments */
            .w-10, .lg\:w-16 {
                width: 2.5rem !important;
            }
            
            .h-8, .lg\:h-12 {
                height: 2rem !important;
            }
            
            /* Category badges */
            .px-1\.5, .lg\:px-2 {
                padding-left: 0.375rem !important;
                padding-right: 0.375rem !important;
            }
            
            .py-0\.5, .lg\:py-1 {
                padding-top: 0.25rem !important;
                padding-bottom: 0.25rem !important;
            }
            
            /* Breadcrumbs */
            .space-x-2 > :not([hidden]) ~ :not([hidden]) {
                margin-right: 0.375rem;
                margin-left: 0.375rem;
            }
            
            /* Success message */
            .bg-blue-100 {
                padding: 0.875rem !important;
                margin-bottom: 1.25rem !important;
                font-size: 0.875rem;
            }
            
            /* Pagination - mobile optimized */
            .pagination-wrapper {
                margin-top: 1.5rem !important;
                margin-bottom: 1rem !important;
            }
            
            .pagination {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                padding-bottom: 0.5rem;
                margin-bottom: 0.5rem;
                flex-wrap: nowrap;
                justify-content: flex-start;
                width: 100%;
                margin-top: 1rem !important;
            }
            
            .pagination > * {
                flex-shrink: 0;
                padding: 0.5rem 0.75rem;
                min-width: 36px;
                font-size: 0.8rem;
                margin: 0 2px;
            }
            
            .pagination .prev span,
            .pagination .next span {
                display: none;
            }
            
            .pagination .prev,
            .pagination .next {
                padding: 0.5rem 0.875rem;
            }
            
            /* Pagination info text */
            .text-sm.mb-4 {
                font-size: 0.875rem !important;
                margin-bottom: 1rem !important;
                text-align: center;
                padding: 0.5rem;
            }
            
            /* Card spacing */
            .card {
                margin-bottom: 1.5rem !important;
                padding: 1.25rem !important;
            }
            
            /* Actions column spacing */
            .space-x-2, .lg\:space-x-3 {
                gap: 0.75rem !important;
            }
            
            /* Truncated text */
            .max-w-\[120px\], .lg\:max-w-xs {
                max-width: 120px !important;
            }
            
            .max-w-\[80px\], .lg\:max-w-none {
                max-width: 80px !important;
            }
            
            /* Mobile modal adjustments */
            #imageModal .bg-white {
                max-width: 95vw;
                max-height: 85vh;
            }
            
            #modalImage {
                max-height: 50vh;
            }
            
            /* Subcategories display */
            .subcategory-badge {
                display: inline-block;
                max-width: 100px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        }
        
        @media (min-width: 641px) and (max-width: 768px) {
            /* Tablet styles */
            .lg\:ml-64 {
                margin-left: 0 !important;
            }
            
            .p-4 {
                padding: 1.25rem;
            }
            
            .lg\:p-8 {
                padding: 1.5rem !important;
            }
            
            /* Margin adjustments for tablet */
            .mt-8 {
                margin-top: 2rem !important;
            }
            
            .mb-6 {
                margin-bottom: 1.5rem !important;
            }
            
            .mb-4 {
                margin-bottom: 1.25rem !important;
            }
            
            .mt-6 {
                margin-top: 1.5rem !important;
            }
            
            /* Table adjustments */
            .overflow-x-auto table {
                min-width: 100%;
                font-size: 0.875rem;
            }
            
            .flex-row {
                flex-direction: row;
                align-items: center;
                margin-bottom: 1.75rem !important;
            }
            
            /* Card spacing */
            .card {
                margin-bottom: 2rem !important;
                padding: 1.5rem !important;
            }
            
            /* Pagination adjustments */
            .pagination {
                flex-wrap: wrap;
                justify-content: center;
                margin-top: 1.5rem !important;
            }
            
            .pagination > * {
                padding: 0.625rem 0.875rem;
                font-size: 0.875rem;
                margin: 0 2px;
            }
            
            .pagination .prev span,
            .pagination .next span {
                display: inline;
            }
            
            .pagination-wrapper {
                margin-top: 2rem !important;
                margin-bottom: 1.5rem !important;
            }
        }
        
        @media (min-width: 769px) and (max-width: 1024px) {
            /* Small desktop styles */
            .lg\:ml-64 {
                margin-left: 16rem !important;
            }
            
            /* Margin adjustments */
            .mt-8 {
                margin-top: 2.5rem !important;
            }
            
            .mb-6 {
                margin-bottom: 2rem !important;
            }
            
            .mb-4 {
                margin-bottom: 1.5rem !important;
            }
            
            .mt-6 {
                margin-top: 2rem !important;
            }
            
            .card {
                margin-bottom: 2.5rem !important;
            }
            
            .pagination-wrapper {
                margin-top: 2.5rem !important;
                margin-bottom: 2rem !important;
            }
        }
        
        @media (min-width: 1025px) {
            /* Large desktop styles */
            .lg\:ml-64 {
                margin-left: 16rem !important;
            }
            
            /* Margin adjustments */
            .mt-8 {
                margin-top: 3rem !important;
            }
            
            .mb-6 {
                margin-bottom: 2.5rem !important;
            }
            
            .mb-4 {
                margin-bottom: 2rem !important;
            }
            
            .mt-6 {
                margin-top: 2.5rem !important;
            }
            
            .card {
                margin-bottom: 3rem !important;
            }
            
            .pagination-wrapper {
                margin-top: 3rem !important;
                margin-bottom: 2.5rem !important;
            }
            
            /* Desktop pagination styling */
            .pagination {
                gap: 6px;
            }
            
            .pagination a, .pagination span {
                padding: 10px 16px;
                min-width: 44px;
                font-size: 0.9375rem;
            }
            
            .pagination .prev, .pagination .next {
                padding: 10px 20px;
            }
        }
        
        /* Desktop enhancements */
        @media (min-width: 769px) {
            .pagination-wrapper {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 1rem;
            }
            
            .text-sm.mb-4 {
                font-size: 0.875rem;
                color: #64748b;
                font-weight: 500;
            }
        }
        
        /* Universal table styles */
        .overflow-x-auto table td {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: middle;
        }
        
        .overflow-x-auto table th {
            white-space: nowrap;
            vertical-align: middle;
        }
        
        /* Hover effects */
        tr:hover {
            background-color: #f9fafb !important;
        }
        
        /* Loading state */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
        
        /* Empty state */
        .empty-state {
            padding: 3rem 1rem;
            text-align: center;
            color: #6b7280;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        /* Subcategory badge styles */
        .subcategory-badge {
            display: inline-block;
            padding: 2px 6px;
            margin: 1px;
            background-color: #e0f7fa;
            color: #006064;
            border-radius: 4px;
            font-size: 0.75rem;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="lg:ml-64 p-4 lg:p-8 transition-all duration-300">
        <?php include 'includes/header.php'; ?>
        
        <div class="mt-8">
            <!-- Breadcrumbs -->
            <div class="hidden lg:flex items-center space-x-2 text-sm text-gray-500 mb-6 flex-wrap">
                <i class="fas fa-home"></i>
                <span>/</span>
                <a href="dashboard" class="hover:text-gray-700">Dashboard</a>
                <span>/</span>
                <span class="text-gray-800">News</span>
            </div>

            <!-- Success Message -->
            <?php if (isset($_GET['msg'])): ?>
            <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded relative mb-4">
                <span class="block sm:inline">
                    <?php 
                    if ($_GET['msg'] == 'added') echo 'News added successfully!';
                    if ($_GET['msg'] == 'updated') echo 'News updated successfully!';
                    if ($_GET['msg'] == 'deleted') echo 'News deleted successfully!';
                    ?>
                </span>
            </div>
            <?php endif; ?>

            <!-- Header -->
            <div class="flex flex-row justify-between items-center mb-6 gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">NewsArticles</h1>
                    <p class="text-gray-600 text-sm mt-1">Total: <?php echo $total_rows; ?> articles</p>
                </div>
                <a href="add_news" class="bg-gradient text-white px-4 py-2 lg:px-6 lg:py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    <span class="lg:hidden">Add Article</span>
                    <span class="hidden lg:inline">Add Article</span>
                </a>
            </div>

            <!-- News Table -->
            <div class="card bg-white p-4 lg:p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                                <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                                <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Categories</th>
                                <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subcategories</th>
                                <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Author</th>
                                <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-3 lg:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while ($row = $result->fetch_assoc()): 
                                // Process subcategories
                                $subcategories_display = '';
                                if (!empty($row['subcategories'])) {
                                    // Split by pipe separator
                                    $subcat_array = explode(' | ', $row['subcategories']);
                                    // Remove empty entries and unique values
                                    $subcat_array = array_filter(array_unique($subcat_array));
                                    if (!empty($subcat_array)) {
                                        $subcategories_display = implode(', ', $subcat_array);
                                    }
                                }
                            ?>
                            <tr class="hover:bg-gray-50 transition-colors duration-200">
                                <td class="px-3 lg:px-6 py-4">
                                    <?php if ($row['featured_image']): ?>
                                    <img src="<?php echo htmlspecialchars($row['featured_image']); ?>" 
                                         class="w-10 h-8 lg:w-16 lg:h-12 rounded-lg object-cover cursor-pointer hover:opacity-90 transition-opacity"
                                         alt="Featured Image"
                                         onclick="openImageModal('<?php echo htmlspecialchars($row['featured_image']); ?>', '<?php echo htmlspecialchars($row['title']); ?>')">
                                    <?php else: ?>
                                    <div class="w-10 h-8 lg:w-16 lg:h-12 bg-gray-200 rounded-lg flex items-center justify-center cursor-not-allowed">
                                        <i class="fas fa-image text-gray-400 text-xs lg:text-sm"></i>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 lg:px-6 py-4">
                                    <div class="flex flex-col">
                                        <p class="font-medium text-gray-900 text-xs lg:text-sm truncate max-w-[120px] lg:max-w-xs" title="<?php echo htmlspecialchars($row['title']); ?>">
                                            <?php echo htmlspecialchars(substr($row['title'], 0, 25)); ?><?php echo strlen($row['title']) > 25 ? '...' : ''; ?>
                                        </p>
                                        <p class="text-xs text-gray-500 mt-1"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></p>
                                    </div>
                                </td>
                                <td class="px-3 lg:px-6 py-4">
                                    <div class="flex flex-wrap gap-1 max-w-[100px] lg:max-w-[200px]">
                                        <?php if (!empty($row['category_names'])): 
                                            $category_names = explode(', ', $row['category_names']);
                                            $display_limit = (count($category_names) > 2) ? 2 : count($category_names);
                                            foreach (array_slice($category_names, 0, $display_limit) as $cat_name):
                                        ?>
                                            <span class="px-1.5 py-0.5 lg:px-2 lg:py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 truncate max-w-[80px] lg:max-w-none">
                                                <?php echo htmlspecialchars(trim($cat_name)); ?>
                                            </span>
                                        <?php endforeach; 
                                            if (count($category_names) > $display_limit): ?>
                                            <span class="px-1.5 py-0.5 lg:px-2 lg:py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                                +<?php echo count($category_names) - $display_limit; ?>
                                            </span>
                                        <?php endif; else: ?>
                                            <span class="px-1.5 py-0.5 lg:px-2 lg:py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                                Uncategorized
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-3 lg:px-6 py-4">
                                    <div class="flex flex-wrap gap-1 max-w-[120px] lg:max-w-[200px]">
                                        <?php if (!empty($subcategories_display)): 
                                            $subcat_list = explode(', ', $subcategories_display);
                                            $subcat_limit = (count($subcat_list) > 2) ? 2 : count($subcat_list);
                                            foreach (array_slice($subcat_list, 0, $subcat_limit) as $subcat):
                                                if (!empty(trim($subcat))):
                                        ?>
                                            <span class="subcategory-badge truncate" title="<?php echo htmlspecialchars(trim($subcat)); ?>">
                                                <?php echo htmlspecialchars(trim($subcat)); ?>
                                            </span>
                                        <?php 
                                                endif;
                                            endforeach; 
                                            if (count($subcat_list) > $subcat_limit): ?>
                                            <span class="px-1.5 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                                +<?php echo count($subcat_list) - $subcat_limit; ?>
                                            </span>
                                        <?php endif; else: ?>
                                            <span class="text-xs text-gray-500 italic">-</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-3 lg:px-6 py-4 text-xs lg:text-sm text-gray-900 truncate max-w-[80px] lg:max-w-none" title="<?php echo htmlspecialchars($row['author_name'] ?? 'Unknown'); ?>">
                                    <?php echo htmlspecialchars($row['author_name'] ?? 'Unknown'); ?>
                                </td>
                                <td class="px-3 lg:px-6 py-4">
                                    <div class="flex flex-col gap-1">
                                        <span class="px-1.5 py-0.5 lg:px-2 lg:py-1 text-xs font-semibold rounded-full 
                                            <?php 
                                            if ($row['status'] == 'published') echo 'bg-blue-100 text-blue-800';
                                            elseif ($row['status'] == 'draft') echo 'bg-yellow-100 text-yellow-800';
                                            else echo 'bg-gray-100 text-gray-800';
                                            ?>">
                                            <?php echo ucfirst($row['status'] ?? 'Unknown'); ?>
                                        </span>
                                        <?php if ($row['is_featured']): ?>
                                        <span class="px-1.5 py-0.5 lg:px-2 lg:py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">
                                            Featured
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-3 lg:px-6 py-4 text-sm font-medium">
                                    <div class="flex space-x-2 lg:space-x-3">
                                        <a href="edit_news?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-blue-900 transition-colors duration-200" title="Edit">
                                            <i class="fas fa-edit text-xs lg:text-sm"></i>
                                        </a>
                                        <a href="news?delete=<?php echo $row['id']; ?>" 
                                           onclick="return confirm('Are you sure you want to delete this article?')" 
                                           class="text-red-600 hover:text-red-900 transition-colors duration-200" title="Delete">
                                            <i class="fas fa-trash text-xs lg:text-sm"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if ($result->num_rows === 0): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-newspaper text-4xl mb-3 text-gray-300"></i>
                                    <p class="text-lg">No news articles found</p>
                                    <p class="text-sm mt-2">Get started by adding your first news article</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="mt-6 flex flex-col lg:flex-row justify-between items-center gap-4">
                    <!-- Showing count -->
                    <p class="text-gray-600 text-sm">
                        Showing <?php echo min($limit, $result->num_rows); ?> of <?php echo $total_rows; ?> articles • Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </p>
                    
                    <!-- Pagination controls -->
                    <div class="pagination flex items-center gap-1">
                        <!-- Previous button -->
                        <?php if ($page > 1): ?>
                        <a href="news?page=<?php echo $page - 1; ?>" class="prev px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <?php else: ?>
                        <span class="disabled prev px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-200 rounded text-gray-400 cursor-not-allowed"><i class="fas fa-chevron-left"></i></span>
                        <?php endif; ?>

                        <!-- First page -->
                        <?php if ($page > 1): ?>
                        <a href="news?page=1" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors <?php if ($page == 1) echo 'bg-blue-500 text-white border-blue-500'; ?>">1</a>
                        <?php endif; ?>
                        
                        <!-- Dots after first page -->
                        <?php if ($page > 3): ?>
                        <span class="dots px-1 text-xs lg:text-sm text-gray-500">...</span>
                        <?php endif; ?>
                        
                        <!-- Page before current (if exists) -->
                        <?php if ($page - 1 > 1): ?>
                        <a href="news?page=<?php echo $page - 1; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors"><?php echo $page - 1; ?></a>
                        <?php endif; ?>
                        
                        <!-- Current page -->
                        <?php if ($page > 1 && $page < $total_pages): ?>
                        <a href="news?page=<?php echo $page; ?>" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500"><?php echo $page; ?></a>
                        <?php elseif ($page == 1): ?>
                        <a href="news?page=1" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500">1</a>
                        <?php elseif ($page == $total_pages): ?>
                        <a href="news?page=<?php echo $total_pages; ?>" class="active px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border rounded bg-green-500 text-white border-green-500"><?php echo $total_pages; ?></a>
                        <?php endif; ?>
                        
                        <!-- Page after current (if exists) -->
                        <?php if ($page + 1 < $total_pages): ?>
                        <a href="news?page=<?php echo $page + 1; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors"><?php echo $page + 1; ?></a>
                        <?php endif; ?>
                        
                        <!-- Dots before last page -->
                        <?php if ($page < $total_pages - 2): ?>
                        <span class="dots px-1 text-xs lg:text-sm text-gray-500">...</span>
                        <?php endif; ?>
                        
                        <!-- Last page -->
                        <?php if ($page < $total_pages): ?>
                        <a href="news?page=<?php echo $total_pages; ?>" class="px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors <?php if ($page == $total_pages) echo 'bg-blue-500 text-white border-blue-500'; ?>"><?php echo $total_pages; ?></a>
                        <?php endif; ?>

                        <!-- Next button -->
                        <?php if ($page < $total_pages): ?>
                        <a href="news?page=<?php echo $page + 1; ?>" class="next px-2 py-1 lg:px-3 lg:py-1.5 text-xs lg:text-sm border border-gray-300 rounded hover:bg-gray-100 transition-colors">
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

    <script>
        // JavaScript for better pagination experience
        document.addEventListener('DOMContentLoaded', function() {
            // Add active class to current page link
            const currentPage = <?php echo $page; ?>;
            const pageLinks = document.querySelectorAll('.pagination a');
            pageLinks.forEach(link => {
                const pageNum = new URLSearchParams(link.search).get('page');
                if (pageNum == currentPage) {
                    link.classList.add('active');
                }
            });
            
            // Confirm delete with custom message
            const deleteLinks = document.querySelectorAll('a[href*="delete"]');
            deleteLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this article? This action cannot be undone.')) {
                        e.preventDefault();
                    }
                });
            });
            
            // Mobile pagination optimization
            function optimizeMobilePagination() {
                if (window.innerWidth < 640) {
                    const pagination = document.querySelector('.pagination');
                    if (!pagination) return;
                    
                    const items = pagination.querySelectorAll('a, span');
                    const currentPage = <?php echo $page; ?>;
                    const totalPages = <?php echo $total_pages; ?>;
                    
                    items.forEach(item => {
                        if (item.classList.contains('prev') || item.classList.contains('next')) {
                            return; // Keep prev/next buttons
                        }
                        
                        if (item.classList.contains('dots')) {
                            item.style.display = 'none';
                            return;
                        }
                        
                        const href = item.getAttribute('href');
                        if (href) {
                            const pageMatch = href.match(/page=(\d+)/);
                            if (pageMatch) {
                                const pageNum = parseInt(pageMatch[1]);
                                // Show only: first, current, last pages on mobile
                                if (pageNum === 1 || 
                                    pageNum === currentPage ||
                                    pageNum === totalPages) {
                                    item.style.display = 'inline-flex';
                                } else {
                                    item.style.display = 'none';
                                }
                            }
                        }
                    });
                } else {
                    // Reset on desktop
                    const items = document.querySelectorAll('.pagination a, .pagination span');
                    items.forEach(item => {
                        item.style.display = 'inline-flex';
                    });
                }
            }
            
            // Run on load and resize
            optimizeMobilePagination();
            window.addEventListener('resize', optimizeMobilePagination);
            
            // Add smooth scroll to top when changing pages
            const paginationLinks = document.querySelectorAll('.pagination a[href*="page"]');
            paginationLinks.forEach(link => {
                link.addEventListener('click', function() {
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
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
            // This is a simple estimation - for accurate file size you'd need server-side processing
            try {
                // You can implement AJAX call here to get actual file size from server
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