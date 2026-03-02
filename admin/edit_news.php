<?php
require_once 'config/database.php';
check_login();

$error = '';
$success = '';

// Get news ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: news.php");
    exit();
}

$news_id = intval($_GET['id']);

// Fetch news details
$sql = "SELECT * FROM news WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $news_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: news.php?error=notfound");
    exit();
}

$news = $result->fetch_assoc();
$stmt->close();

// Fetch categories with their subcategories
$categories_sql = "SELECT id, name, subcategories FROM categories WHERE status = 'active' ORDER BY name";
$categories_result = $conn->query($categories_sql);

// Prepare categories array with subcategories
$categories_with_subcats = [];
while ($cat = $categories_result->fetch_assoc()) {
    $subcategories = [];
    
    if (!empty($cat['subcategories'])) {
        // Try to parse as JSON first
        $subcat_data = json_decode($cat['subcategories'], true);
        
        if (json_last_error() === JSON_ERROR_NONE && is_array($subcat_data)) {
            // JSON format: [{"name":"Subcat1","slug":"subcat1"},{"name":"Subcat2","slug":"subcat2"}]
            foreach ($subcat_data as $subitem) {
                if (isset($subitem['name']) && !empty(trim($subitem['name']))) {
                    $subcategories[] = trim($subitem['name']);
                }
            }
        } else {
            // Fallback: old comma-separated format
            $raw_subcats = explode(',', $cat['subcategories']);
            foreach ($raw_subcats as $subcat) {
                $subcat = trim($subcat);
                if (!empty($subcat)) {
                    // Extract only the text part (before : or | if present)
                    if (strpos($subcat, ':') !== false) {
                        $parts = explode(':', $subcat);
                        $subcategories[] = trim($parts[0]);
                    } elseif (strpos($subcat, '|') !== false) {
                        $parts = explode('|', $subcat);
                        $subcategories[] = trim($parts[0]);
                    } else {
                        $subcategories[] = $subcat;
                    }
                }
            }
        }
    }
    
    $categories_with_subcats[] = [
        'id' => $cat['id'],
        'name' => $cat['name'],
        'subcategories' => $subcategories
    ];
}

// Fetch selected categories and subcategories from news_categories table
$selected_categories = [];
$selected_subcategories = [];

$cat_sql = "SELECT category_id, subcategory FROM news_categories WHERE news_id = ?";
$cat_stmt = $conn->prepare($cat_sql);
$cat_stmt->bind_param("i", $news_id);
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();

while ($cat_row = $cat_result->fetch_assoc()) {
    $selected_categories[] = $cat_row['category_id'];
    
    // Parse subcategories from news_categories table
    if (!empty($cat_row['subcategory'])) {
        // Subcategories are stored as comma-separated string
        $subcats = explode(',', $cat_row['subcategory']);
        foreach ($subcats as $subcat) {
            $subcat = trim($subcat);
            if (!empty($subcat)) {
                // Find the subcategory index in the categories_with_subcats array
                foreach ($categories_with_subcats as $cat) {
                    if ($cat['id'] == $cat_row['category_id']) {
                        $subcat_index = array_search($subcat, $cat['subcategories']);
                        if ($subcat_index !== false) {
                            $selected_subcategories[] = 'sub_' . $cat_row['category_id'] . '_' . $subcat_index;
                        }
                        break;
                    }
                }
            }
        }
    }
}
$cat_stmt->close();

// Fetch position images
$position_images = [];
$pos_sql = "SELECT * FROM position_images WHERE news_id = ? ORDER BY position, display_order";
$pos_stmt = $conn->prepare($pos_sql);
$pos_stmt->bind_param("i", $news_id);
$pos_stmt->execute();
$pos_result = $pos_stmt->get_result();

while ($pos_row = $pos_result->fetch_assoc()) {
    $position = $pos_row['position'];
    if (!isset($position_images[$position])) {
        $position_images[$position] = [];
    }
    $position_images[$position][] = $pos_row;
}
$pos_stmt->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize_input($_POST['title']);
    $slug = sanitize_input($_POST['slug']);
    $content = $_POST['content']; // Don't sanitize HTML content
    $status = sanitize_input($_POST['status']);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Handle categories - get category IDs
    $selected_categories = isset($_POST['categories']) ? $_POST['categories'] : array();
    
    // Handle subcategories
    $selected_subcategories = isset($_POST['subcategories']) ? $_POST['subcategories'] : array();
    
    // Convert categories array to comma-separated string for news table
    $categories_str = !empty($selected_categories) ? implode(',', $selected_categories) : '';
    
    // Handle file upload for featured image
    $featured_image = isset($_POST['image_url']) ? sanitize_input($_POST['image_url']) : ''; 
    
    // If no URL provided or file upload is preferred
    if (empty($featured_image)) {
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] == 0) {
            $upload_dir = 'uploads/news/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . '_' . basename($_FILES['featured_image']['name']);
            $target_path = $upload_dir . $file_name;
            
            // Check if image file is an actual image
            $check = getimagesize($_FILES['featured_image']['tmp_name']);
            if ($check !== false) {
                if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $target_path)) {
                    $featured_image = $target_path;
                }
            }
        }
    }
    
    // If no new image uploaded and no URL, keep existing image
    if (empty($featured_image)) {
        $featured_image = $news['featured_image'];
    }
    
    $video_link = !empty($_POST['video_link']) ? sanitize_input($_POST['video_link']) : '';
    $published_at = ($status == 'published' && $news['status'] != 'published') ? date('Y-m-d H:i:s') : $news['published_at'];
    
    // Validate required fields
    if (empty($title)) {
        $error = 'Title is required.';
    } elseif (empty($slug)) {
        $error = 'Slug is required.';
    } elseif (empty($content)) {
        $error = 'Content is required.';
    } elseif (!in_array($status, ['draft', 'published'])) {
        $error = 'Invalid status value.';
    }
    
    // If no error, proceed with database update
    if (empty($error)) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update news article
            $sql = "UPDATE news SET 
                    title = ?, 
                    slug = ?, 
                    content = ?, 
                    featured_image = ?, 
                    video_link = ?, 
                    status = ?, 
                    is_featured = ?, 
                    published_at = ?, 
                    categories = ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            
            $stmt->bind_param(
                "ssssssisss", 
                $title, 
                $slug, 
                $content, 
                $featured_image,
                $video_link, 
                $status,
                $is_featured,
                $published_at,
                $categories_str,
                $news_id
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating news: " . $stmt->error);
            }
            $stmt->close();
            
            // Delete existing categories for this news
            $del_cat_sql = "DELETE FROM news_categories WHERE news_id = ?";
            $del_cat_stmt = $conn->prepare($del_cat_sql);
            $del_cat_stmt->bind_param("i", $news_id);
            $del_cat_stmt->execute();
            $del_cat_stmt->close();
            
            // Insert into news_categories junction table with subcategories
            if (!empty($selected_categories)) {
                // First, create a mapping of category_id to its subcategories
                $category_subcategories_map = [];
                
                // Process selected subcategories
                foreach ($selected_subcategories as $subcat_value) {
                    // subcat_value format: sub_CATEGORYID_INDEX
                    if (strpos($subcat_value, 'sub_') === 0) {
                        $parts = explode('_', $subcat_value);
                        if (count($parts) >= 3) {
                            $cat_id = intval($parts[1]);
                            $subcat_index = intval($parts[2]);
                            
                            // Find the subcategory name from the categories data
                            foreach ($categories_with_subcats as $cat) {
                                if ($cat['id'] == $cat_id && isset($cat['subcategories'][$subcat_index])) {
                                    if (!isset($category_subcategories_map[$cat_id])) {
                                        $category_subcategories_map[$cat_id] = [];
                                    }
                                    $category_subcategories_map[$cat_id][] = $cat['subcategories'][$subcat_index];
                                    break;
                                }
                            }
                        }
                    }
                }
                
                // Prepare the statement for news_categories
                $cat_stmt = $conn->prepare("INSERT INTO news_categories (news_id, category_id, subcategory) VALUES (?, ?, ?)");
                
                // Insert each selected category with its subcategories
                foreach ($selected_categories as $category_id) {
                    $category_id = intval($category_id);
                    
                    // Get subcategories for this category (if any)
                    $subcategory_str = '';
                    if (isset($category_subcategories_map[$category_id]) && !empty($category_subcategories_map[$category_id])) {
                        $subcategory_str = implode(', ', $category_subcategories_map[$category_id]);
                    }
                    
                    $cat_stmt->bind_param("iis", $news_id, $category_id, $subcategory_str);
                    $cat_stmt->execute();
                }
                $cat_stmt->close();
            }
            
            // Handle position images deletion
            if (isset($_POST['delete_position_images']) && is_array($_POST['delete_position_images'])) {
                foreach ($_POST['delete_position_images'] as $image_id) {
                    $image_id = intval($image_id);
                    
                    // Get image path first
                    $get_img_sql = "SELECT image_path FROM position_images WHERE id = ?";
                    $get_img_stmt = $conn->prepare($get_img_sql);
                    $get_img_stmt->bind_param("i", $image_id);
                    $get_img_stmt->execute();
                    $get_img_result = $get_img_stmt->get_result();
                    
                    if ($img_row = $get_img_result->fetch_assoc()) {
                        // Delete file from server
                        if (!empty($img_row['image_path']) && file_exists($img_row['image_path'])) {
                            @unlink($img_row['image_path']);
                        }
                    }
                    $get_img_stmt->close();
                    
                    // Delete from database
                    $del_img_sql = "DELETE FROM position_images WHERE id = ?";
                    $del_img_stmt = $conn->prepare($del_img_sql);
                    $del_img_stmt->bind_param("i", $image_id);
                    $del_img_stmt->execute();
                    $del_img_stmt->close();
                }
            }
            
            // Handle position images update (captions)
            if (isset($_POST['existing_captions']) && is_array($_POST['existing_captions'])) {
                foreach ($_POST['existing_captions'] as $image_id => $caption) {
                    $image_id = intval($image_id);
                    $caption = sanitize_input($caption);
                    
                    $update_caption_sql = "UPDATE position_images SET caption = ? WHERE id = ?";
                    $update_caption_stmt = $conn->prepare($update_caption_sql);
                    $update_caption_stmt->bind_param("si", $caption, $image_id);
                    $update_caption_stmt->execute();
                    $update_caption_stmt->close();
                }
            }
            
            // Handle new position images upload
            $positions = ['top', 'center', 'bottom'];
            foreach ($positions as $position) {
                if (isset($_FILES["position_images_{$position}"]) && is_array($_FILES["position_images_{$position}"]['name'])) {
                    $position_upload_dir = 'uploads/images/positions/' . $position . '/';
                    if (!file_exists($position_upload_dir)) {
                        mkdir($position_upload_dir, 0777, true);
                    }
                    
                    $captions = $_POST["captions_{$position}"] ?? [];
                    
                    for ($i = 0; $i < count($_FILES["position_images_{$position}"]['name']); $i++) {
                        if ($_FILES["position_images_{$position}"]['error'][$i] == 0) {
                            $position_file_name = $_FILES["position_images_{$position}"]['name'][$i];
                            $position_file_extension = pathinfo($position_file_name, PATHINFO_EXTENSION);
                            $position_unique_name = time() . '_' . $position . '_' . uniqid() . '.' . strtolower($position_file_extension);
                            $position_target_path = $position_upload_dir . $position_unique_name;
                            
                            $check = getimagesize($_FILES["position_images_{$position}"]['tmp_name'][$i]);
                            if ($check !== false && $_FILES["position_images_{$position}"]['size'][$i] <= 5 * 1024 * 1024) {
                                if (move_uploaded_file($_FILES["position_images_{$position}"]['tmp_name'][$i], $position_target_path)) {
                                    $caption = isset($captions[$i]) ? sanitize_input($captions[$i]) : '';
                                    
                                    $pos_stmt = $conn->prepare("INSERT INTO position_images (news_id, position, image_path, caption, display_order) VALUES (?, ?, ?, ?, ?)");
                                    $display_order = $i;
                                    $pos_stmt->bind_param("isssi", $news_id, $position, $position_target_path, $caption, $display_order);
                                    $pos_stmt->execute();
                                    $pos_stmt->close();
                                }
                            }
                        }
                    }
                }
            }
            
            $conn->commit();
            $success = 'News updated successfully!';
            
            // Refresh news data
            $sql = "SELECT * FROM news WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $news_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $news = $result->fetch_assoc();
            $stmt->close();
            
            // Refresh selected categories and subcategories
            $selected_categories = [];
            $selected_subcategories = [];
            
            $cat_sql = "SELECT category_id, subcategory FROM news_categories WHERE news_id = ?";
            $cat_stmt = $conn->prepare($cat_sql);
            $cat_stmt->bind_param("i", $news_id);
            $cat_stmt->execute();
            $cat_result = $cat_stmt->get_result();
            
            while ($cat_row = $cat_result->fetch_assoc()) {
                $selected_categories[] = $cat_row['category_id'];
                
                if (!empty($cat_row['subcategory'])) {
                    $subcats = explode(',', $cat_row['subcategory']);
                    foreach ($subcats as $subcat) {
                        $subcat = trim($subcat);
                        if (!empty($subcat)) {
                            foreach ($categories_with_subcats as $cat) {
                                if ($cat['id'] == $cat_row['category_id']) {
                                    $subcat_index = array_search($subcat, $cat['subcategories']);
                                    if ($subcat_index !== false) {
                                        $selected_subcategories[] = 'sub_' . $cat_row['category_id'] . '_' . $subcat_index;
                                    }
                                    break;
                                }
                            }
                        }
                    }
                }
            }
            $cat_stmt->close();
            
            // Refresh position images
            $position_images = [];
            $pos_sql = "SELECT * FROM position_images WHERE news_id = ? ORDER BY position, display_order";
            $pos_stmt = $conn->prepare($pos_sql);
            $pos_stmt->bind_param("i", $news_id);
            $pos_stmt->execute();
            $pos_result = $pos_stmt->get_result();
            
            while ($pos_row = $pos_result->fetch_assoc()) {
                $position = $pos_row['position'];
                if (!isset($position_images[$position])) {
                    $position_images[$position] = [];
                }
                $position_images[$position][] = $pos_row;
            }
            $pos_stmt->close();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
            error_log("Error in news update: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit News - News Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Latha:wght@400;700&family=Vijaya&display=swap" rel="stylesheet">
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
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .categories-scroll {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px;
            background-color: #f9fafb;
        }
        .category-checkbox {
            display: flex;
            align-items: center;
            padding: 6px 0;
            cursor: pointer;
        }
        .category-checkbox input[type="checkbox"] {
            margin-right: 8px;
        }
        .category-checkbox:hover {
            background-color: #f3f4f6;
        }
        .subcategory-checkbox {
            display: flex;
            align-items: center;
            padding: 4px 0;
            padding-left: 20px;
            cursor: pointer;
            font-size: 13px;
            color: #555;
        }
        .subcategory-checkbox input[type="checkbox"] {
            margin-right: 8px;
        }
        .subcategory-checkbox:hover {
            background-color: #f0f0f0;
        }
        .subcategories-container {
            display: none;
            margin-left: 20px;
        }
        .subcategories-container.show {
            display: block;
        }
        
        /* Visual Editor Styles */
        .editor-container {
            margin-bottom: 20px;
        }
        .editor-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
        }
        .editor-toolbar select {
            padding: 4px 8px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 12px;
        }
        .format-group {
            display: flex;
            gap: 2px;
        }
        .format-btn {
            padding: 6px 8px;
            border: 1px solid #ced4da;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        .format-btn:hover {
            background: #e9ecef;
        }
        .editor-content {
            min-height: 300px;
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 0 0 8px 8px;
            background: white;
            font-family: 'Latha', sans-serif;
            font-size: 14px;
            line-height: 1.6;
            outline: none;
        }
        .editor-content[placeholder]:empty:before {
            content: attr(placeholder);
            color: #6c757d;
            font-style: italic;
        }
        .tamil-font {
            font-family: 'Latha', 'Vijaya', 'Koodal', sans-serif;
        }
        
        /* List styles for editor */
        .editor-content ul,
        .editor-content ol {
            margin: 10px 0;
            padding-left: 30px;
        }

        .editor-content ul {
            list-style-type: disc;
        }

        .editor-content ol {
            list-style-type: decimal;
        }

        .editor-content li {
            margin-bottom: 5px;
            line-height: 1.6;
        }

        /* Tamil font for lists */
        .editor-content ul li,
        .editor-content ol li {
            font-family: 'Latha', 'Vijaya', sans-serif;
        }
        
        /* Featured Image Styles */
        .featured-image-preview {
            margin-top: 10px;
            display: none;
        }
        .featured-image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .remove-featured-image {
            margin-top: 10px;
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        /* Position Images Styles */
        .position-images-section {
            margin-top: 30px;
        }
        .position-upload-card {
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            overflow: hidden;
        }
        .position-header {
            padding: 12px 16px;
            color: white;
        }
        .position-header.top {
            background: linear-gradient(135deg, #28a745, #20c997);
        }
        .position-header.center {
            background: linear-gradient(135deg, #007bff, #6610f2);
        }
        .position-header.bottom {
            background: linear-gradient(135deg, #fd7e14, #e83e8c);
        }
        .position-body {
            padding: 16px;
        }
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .upload-area:hover {
            border-color: #007bff;
            background-color: #f8f9fa;
        }
        .position-image-input {
            display: none;
        }
        .preview-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }
        .preview-item {
            position: relative;
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            border: 2px solid #dee2e6;
        }
        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .preview-item .remove-btn {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 20px;
            height: 20px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            font-size: 10px;
        }
        .caption-input {
            width: 100%;
            padding: 6px 8px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            margin-top: 8px;
            font-size: 12px;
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
                <a href="news.php" class="hover:text-gray-700">News</a>
                <span>/</span>
                <span class="text-gray-800">Edit News</span>
            </div>

            <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Article</h1>

            <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <strong>Success:</strong> <?php echo $success; ?>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <strong>Error:</strong> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" id="newsForm">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Main Content -->
                    <div class="lg:col-span-2 space-y-6">
                        <div class="card bg-white p-6">
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                                <input type="text" name="title" required 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 tamil-font"
                                       placeholder="Enter article title"
                                       id="newsTitle"
                                       value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : htmlspecialchars($news['title']); ?>">
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Slug *</label>
                                <input type="text" name="slug" required 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                       placeholder="article-slug"
                                       id="newsSlug"
                                       value="<?php echo isset($_POST['slug']) ? htmlspecialchars($_POST['slug']) : htmlspecialchars($news['slug']); ?>">
                                <p class="text-xs text-gray-500 mt-1">URL-friendly version of the title</p>
                            </div>
                            <!-- VISUAL EDITOR FOR DESCRIPTION -->
                            <div class="form-group editor-container">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Description <span class="text-red-500">*</span></label>
                                <div class="editor-toolbar">
                                    <!-- Font Family -->
                                    <select id="fontFamily" onchange="changeFontFamily(this.value)" title="Apply font to selected text only">
                                        <option value="Arial">Arial (English)</option>
                                        <option value="Latha" selected>Latha (Tamil)</option>
                                        <option value="Vijaya">Vijaya (Tamil)</option>
                                        <option value="Koodal">Koodal (Tamil)</option>
                                        <option value="TAMu_Kadambri">Kadambri (Tamil)</option>
                                        <option value="TAMu_Kalyani">Kalyani (Tamil)</option>
                                    </select>
                                    
                                    <!-- Font Size -->
                                    <select id="fontSize" onchange="changeFontSize(this.value)" title="Apply size to selected text only">
                                        <option value="8px">8px (சிறியது)</option>
                                        <option value="10px">10px</option>
                                        <option value="12px" selected>12px (இயல்பு)</option>
                                        <option value="14px">14px</option>
                                        <option value="16px">16px</option>
                                        <option value="18px">18px (பெரியது)</option>
                                        <option value="20px">20px</option>
                                        <option value="24px">24px (மிகப்பெரியது)</option>
                                    </select>

                                    <!-- Line Spacing -->
                                    <select id="lineSpacing" onchange="applyLineSpacing(this.value)" title="Line Spacing (Selected Text Only)">
                                        <option value="">Line Spacing</option>
                                        <option value="1">1.0</option>
                                        <option value="1.5">1.5</option>
                                        <option value="2">2.0</option>
                                        <option value="2.5">2.5</option>
                                    </select>
                                    
                                    <!-- Formatting Buttons -->
                                    <div class="format-group">
                                        <button type="button" class="format-btn" onclick="formatText('bold')" title="Bold (Ctrl+B)">
                                            <i class="fas fa-bold"></i>
                                        </button>
                                        <button type="button" class="format-btn" onclick="formatText('italic')" title="Italic (Ctrl+I)">
                                            <i class="fas fa-italic"></i>
                                        </button>
                                        <button type="button" class="format-btn" onclick="formatText('underline')" title="Underline (Ctrl+U)">
                                            <i class="fas fa-underline"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Alignment Buttons -->
                                    <div class="format-group">
                                        <button type="button" class="format-btn" onclick="setAlignment('left')" title="Align Left">
                                            <i class="fas fa-align-left"></i>
                                        </button>
                                        <button type="button" class="format-btn" onclick="setAlignment('center')" title="Align Center">
                                            <i class="fas fa-align-center"></i>
                                        </button>
                                        <button type="button" class="format-btn" onclick="setAlignment('right')" title="Align Right">
                                            <i class="fas fa-align-right"></i>
                                        </button>
                                        <button type="button" class="format-btn" onclick="setAlignment('justify')" title="Justify">
                                            <i class="fas fa-align-justify"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Lists -->
                                    <div class="format-group">
                                        <button type="button" class="format-btn" onclick="insertList('unordered')" title="Bullet List">
                                            <i class="fas fa-list-ul"></i>
                                        </button>
                                        <button type="button" class="format-btn" onclick="insertList('ordered')" title="Numbered List">
                                            <i class="fas fa-list-ol"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Indentation -->
                                    <div class="format-group">
                                        <button type="button" class="format-btn" onclick="applyIndentation('indent')" title="Increase Indent">
                                            <i class="fas fa-indent"></i>
                                        </button>
                                        <button type="button" class="format-btn" onclick="applyIndentation('outdent')" title="Decrease Indent">
                                            <i class="fas fa-outdent"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Clear Formatting -->
                                    <button type="button" class="format-btn" onclick="clearFormatting()" title="Clear Formatting">
                                        <i class="fas fa-eraser"></i>
                                    </button>
                                </div>
                
                                <!-- EDITOR DIV -->
                                <div id="descriptionEditor" class="editor-content tamil-font" name="content" contenteditable="true" placeholder="Type your description here...">
                                    <?php echo isset($_POST['content']) ? htmlspecialchars_decode($_POST['content']) : htmlspecialchars_decode($news['content']); ?>
                                </div>
                                
                                <!-- HIDDEN TEXTAREA -->
                                <textarea name="content" id="descriptionText" style="display: none;" required>
                                    <?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : htmlspecialchars($news['content']); ?>
                                </textarea>      
                            </div>

                            <!-- FEATURED IMAGE WITH PREVIEW -->
                            <div class="card bg-white p-6 mt-4">
                                <h3 class="font-semibold text-gray-800 mb-4">Featured Image</h3>
                                
                                <div class="mb-3">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Upload Image</label>
                                    <div class="flex items-center justify-center w-full">
                                        <label id="featuredImageUploadLabel" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-300 rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
                                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                                <i class="fas fa-cloud-upload-alt text-gray-400 text-2xl mb-2"></i>
                                                <p class="text-sm text-gray-500">Click to upload or drag & drop</p>
                                                <p class="text-xs text-gray-500">PNG, JPG, WEBP (Max 2MB)</p>
                                            </div>
                                            <input type="file" name="featured_image" id="featuredImageInput" class="hidden" accept="image/*" onchange="previewFeaturedImage(this)">
                                        </label>
                                    </div>
                                </div>
                                
                                <!-- Image Preview -->
                                <div id="featuredImagePreview" class="mt-3">
                                    <div class="flex items-center space-x-4">
                                        <div id="previewContainer" class="flex-1">
                                            <?php if (!empty($news['featured_image'])): ?>
                                            <div id="uploadedImagePreview">
                                                <img id="featuredPreviewImg" src="<?php echo htmlspecialchars($news['featured_image']); ?>" alt="Preview" class="max-w-full h-48 object-cover rounded-lg border border-gray-300">
                                                <div class="mt-2 flex space-x-2">
                                                    <button type="button" onclick="removeFeaturedImage()" class="px-3 py-1 bg-red-500 text-white text-sm rounded hover:bg-red-600">
                                                        <i class="fas fa-trash mr-1"></i> Remove Image
                                                    </button>
                                                </div>
                                            </div>
                                            <?php else: ?>
                                            <div id="noImageMessage" class="text-center py-4 text-gray-500 border border-dashed border-gray-300 rounded-lg">
                                                <i class="fas fa-image text-3xl mb-2 opacity-50"></i>
                                                <p class="text-sm">No featured image selected</p>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- POSITION IMAGES UPLOAD SECTION -->
                            <div class="card bg-white p-6 border border-gray-200 mt-4">
                                <div class="flex justify-between items-center cursor-pointer" onclick="togglePositionImages()">
                                    <div>
                                        <h4 class="font-semibold text-gray-800">Position Images</h4>
                                        <p class="text-sm text-gray-500">Click to expand and upload images for Top, Center, or Bottom positions</p>
                                    </div>
                                    <i class="fas fa-chevron-down transform transition-transform duration-300" id="positionToggleIcon"></i>
                                </div>
                                
                                <div id="positionImagesContainer" class="mt-6 space-y-6 transition-all duration-300">
                                    <?php $positions = ['top', 'center', 'bottom']; ?>
                                    <?php foreach ($positions as $position): ?>
                                    <div class="position-upload-card border border-gray-200 rounded-lg overflow-hidden">
                                        <div class="position-header <?php echo $position; ?> p-3 text-white">
                                            <h5 class="mb-1 font-semibold flex items-center">
                                                <i class="fas fa-<?php 
                                                    echo $position == 'top' ? 'arrow-up' : 
                                                           ($position == 'center' ? 'align-center' : 'arrow-down'); 
                                                ?> mr-2"></i>
                                                <?php echo ucfirst($position); ?> Position
                                            </h5>
                                            <small class="opacity-90">Images will appear at the <?php echo $position; ?> of the article</small>
                                        </div>
                                        <div class="position-body p-4 bg-gray-50">
                                            <!-- Existing Images -->
                                            <?php if (isset($position_images[$position]) && !empty($position_images[$position])): ?>
                                            <div class="mb-4">
                                                <p class="text-sm font-medium text-gray-700 mb-2">Existing Images:</p>
                                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                                    <?php foreach ($position_images[$position] as $pos_image): ?>
                                                    <div class="relative group">
                                                        <img src="<?php echo htmlspecialchars($pos_image['image_path']); ?>" 
                                                             alt="Position Image" 
                                                             class="w-full h-24 object-cover rounded-lg border border-gray-300">
                                                        <div class="absolute top-2 right-2">
                                                            <input type="checkbox" name="delete_position_images[]" value="<?php echo $pos_image['id']; ?>" 
                                                                   id="delete_image_<?php echo $pos_image['id']; ?>" 
                                                                   class="hidden delete-checkbox">
                                                            <label for="delete_image_<?php echo $pos_image['id']; ?>" 
                                                                   class="bg-red-500 text-white rounded-full p-1 cursor-pointer hover:bg-red-600 transition-colors">
                                                                <i class="fas fa-trash text-xs"></i>
                                                            </label>
                                                        </div>
                                                        <input type="text" 
                                                               name="existing_captions[<?php echo $pos_image['id']; ?>]" 
                                                               value="<?php echo htmlspecialchars($pos_image['caption']); ?>"
                                                               class="caption-input mt-2" 
                                                               placeholder="Caption">
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <!-- Upload New Images -->
                                            <div class="upload-area border-2 border-dashed border-gray-300 rounded-lg p-6 text-center cursor-pointer hover:bg-gray-100 transition-colors" onclick="triggerPositionUpload('<?php echo $position; ?>')">
                                                <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 mb-2"></i>
                                                <p class="mb-1 font-medium text-gray-700">Click to upload new images</p>
                                                <small class="text-gray-500">Supports: JPG, PNG, GIF, WebP (Max 5MB)</small>
                                            </div>
                                            <input type="file" 
                                                   name="position_images_<?php echo $position; ?>[]" 
                                                   id="position_images_<?php echo $position; ?>" 
                                                   class="hidden" 
                                                   multiple 
                                                   accept="image/*"
                                                   onchange="handlePositionImageUpload(this, '<?php echo $position; ?>')">
                                            
                                            <div class="preview-container grid grid-cols-2 md:grid-cols-4 gap-4 mt-4" id="<?php echo $position; ?>PreviewContainer">
                                                <!-- Preview images will be added dynamically -->
                                            </div>
                                            
                                            <!-- Dynamic caption inputs -->
                                            <div class="caption-container mt-2 space-y-2" id="<?php echo $position; ?>CaptionContainer">
                                                <!-- Captions for NEW images will be added dynamically -->
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="space-y-6">
                        <!-- CATEGORIES WITH SUBCATEGORIES -->
                        <div class="card bg-white p-6">
                            <h3 class="font-semibold text-gray-800 mb-4">Categories *</h3>
                            <p class="text-sm text-gray-500 mb-3">Select one or more categories and subcategories:</p>
                            <div class="categories-scroll">
                                <?php if (empty($categories_with_subcats)): ?>
                                <p class="text-sm text-gray-500 text-center py-4">No categories found. <a href="add_category.php" class="text-blue-500 hover:underline">Add categories first</a></p>
                                <?php else: ?>
                                    <?php foreach ($categories_with_subcats as $cat): ?>
                                    <div class="mb-2">
                                        <div class="category-checkbox">
                                            <input type="checkbox" name="categories[]" value="<?php echo $cat['id']; ?>" 
                                                   id="cat_<?php echo $cat['id']; ?>" class="category-checkbox rounded text-blue-500"
                                                   <?php 
                                                   if (in_array($cat['id'], $selected_categories)) {
                                                       echo 'checked';
                                                   }
                                                   ?>
                                                   onchange="toggleSubcategories(this, <?php echo $cat['id']; ?>)">
                                            <label for="cat_<?php echo $cat['id']; ?>" class="cursor-pointer text-gray-700 font-medium">
                                                <?php echo htmlspecialchars($cat['name']); ?>
                                            </label>
                                        </div>
                                        
                                        <!-- Subcategories (Hidden by default) -->
                                        <div id="subcats_<?php echo $cat['id']; ?>" class="subcategories-container ml-4 mt-1">
                                            <?php if (!empty($cat['subcategories'])): ?>
                                                <?php foreach ($cat['subcategories'] as $index => $subcat): ?>
                                                    <?php if (!empty(trim($subcat))): ?>
                                                    <div class="subcategory-checkbox">
                                                        <input type="checkbox" 
                                                               name="subcategories[]" 
                                                               value="sub_<?php echo $cat['id']; ?>_<?php echo $index; ?>" 
                                                               id="subcat_<?php echo $cat['id']; ?>_<?php echo $index; ?>"
                                                               class="subcategory-checkbox rounded text-green-500"
                                                               <?php 
                                                               if (in_array('sub_' . $cat['id'] . '_' . $index, $selected_subcategories)) {
                                                                   echo 'checked';
                                                               }
                                                               ?>>
                                                        <label for="subcat_<?php echo $cat['id']; ?>_<?php echo $index; ?>" class="cursor-pointer">
                                                            <?php echo htmlspecialchars(trim($subcat)); ?>
                                                        </label>
                                                    </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card bg-white p-6">
                            <h3 class="font-semibold text-gray-800 mb-4">Video Link</h3>
                            <input type="text" name="video_link" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                   placeholder="YouTube/Vimeo URL"
                                   value="<?php echo isset($_POST['video_link']) ? htmlspecialchars($_POST['video_link']) : htmlspecialchars($news['video_link']); ?>">
                        </div>

                        <div class="card bg-white p-6">
                            <h3 class="font-semibold text-gray-800 mb-4">Publish</h3>
                            
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                                <select name="status" required 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="draft" <?php echo ($news['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                    <option value="published" <?php echo ($news['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
                                </select>
                            </div>

                            <!-- <div class="mb-4">
                                <label class="flex items-center space-x-2 cursor-pointer">
                                    <input type="checkbox" name="is_featured" value="1" class="rounded text-blue-500"
                                           <?php echo ($news['is_featured'] == 1) ? 'checked' : ''; ?>>
                                    <span class="text-sm text-gray-700">Featured Article</span>  
                                </label>
                            </div> -->

                            <button type="submit" class="w-full gradient-bg text-white px-4 py-2 rounded-lg hover:opacity-90 font-medium" id="publishBtn">
                                <i class="fas fa-save mr-2"></i>Update Article
                            </button>
                            <div id="loadingSpinner" class="hidden text-center mt-2">
                                <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-white"></div>
                                <p class="text-sm text-gray-600 mt-2">Updating article...</p>
                            </div>
                        </div>   
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Visual Editor Functions
        function formatText(command) {
            document.execCommand(command, false, null);
            syncEditorContent();
        }

        function changeFontFamily(font) {
            document.execCommand('fontName', false, font);
            
            const editor = document.getElementById('descriptionEditor');
            const selection = window.getSelection();
            
            if (!selection || selection.isCollapsed) {
                editor.style.fontFamily = font;
            }
            
            syncEditorContent();
        }

        function changeFontSize(size) {
            const selection = window.getSelection();
            if (selection.rangeCount > 0 && !selection.isCollapsed) {
                const range = selection.getRangeAt(0);
                const span = document.createElement('span');
                span.style.fontSize = size;
                try {
                    range.surroundContents(span);
                } catch (e) {
                    span.appendChild(range.extractContents());
                    range.insertNode(span);
                }
                selection.removeAllRanges();
            }
            syncEditorContent();
        }

        function applyLineSpacing(spacing) {
            const selection = window.getSelection();
            if (selection.rangeCount > 0 && !selection.isCollapsed) {
                const range = selection.getRangeAt(0);
                const div = document.createElement('div');
                div.style.lineHeight = spacing;
                try {
                    range.surroundContents(div);
                } catch (e) {
                    div.appendChild(range.extractContents());
                    range.insertNode(div);
                }
                selection.removeAllRanges();
            }
            syncEditorContent();
        }

        function setAlignment(align) {
            document.execCommand('justify' + align.charAt(0).toUpperCase() + align.slice(1), false, null);
            syncEditorContent();
        }

        function clearFormatting() {
            document.execCommand('removeFormat', false, null);
            syncEditorContent();
        }

        function applyIndentation(action) {
            if (action === 'indent') {
                document.execCommand('indent', false, null);
            } else if (action === 'outdent') {
                document.execCommand('outdent', false, null);
            }
            syncEditorContent();
        }

        function syncEditorContent() {
            const editor = document.getElementById('descriptionEditor');
            const textarea = document.getElementById('descriptionText');
            textarea.value = editor.innerHTML;
        }

        // List Functions - FIXED VERSION
        function insertList(listType) {
            const editor = document.getElementById('descriptionEditor');
            const selection = window.getSelection();
            
            if (!selection.rangeCount) return;
            
            const range = selection.getRangeAt(0);
            const selectedText = range.toString();
            
            // Try to use execCommand first (for modern browsers that still support it)
            const command = listType === 'unordered' ? 'insertUnorderedList' : 'insertOrderedList';
            
            try {
                // First try the standard approach
                const success = document.execCommand(command, false, null);
                
                if (!success) {
                    // If execCommand fails, use manual method
                    manualListInsertion(range, listType, selectedText, selection);
                }
            } catch (error) {
                // If execCommand throws an error, use manual method
                manualListInsertion(range, listType, selectedText, selection);
            }
            
            syncEditorContent();
        }

        function manualListInsertion(range, listType, selectedText, selection) {
            const listTag = listType === 'unordered' ? 'ul' : 'ol';
            
            if (selectedText) {
                // Create list with selected text
                const list = document.createElement(listTag);
                const listItem = document.createElement('li');
                
                // Preserve formatting by using innerHTML
                listItem.innerHTML = selectedText;
                list.appendChild(listItem);
                
                // Delete the selected content and insert the list
                range.deleteContents();
                range.insertNode(list);
                
                // Move cursor after the list
                range.setStartAfter(list);
                range.setEndAfter(list);
            } else {
                // Create empty list item
                const list = document.createElement(listTag);
                const listItem = document.createElement('li');
                
                // Add a non-breaking space to make the list item visible
                listItem.innerHTML = '&nbsp;';
                list.appendChild(listItem);
                
                // Insert the list at cursor position
                range.insertNode(list);
                
                // Move cursor inside the list item
                const newRange = document.createRange();
                newRange.setStart(listItem, 0);
                newRange.setEnd(listItem, 0);
                
                selection.removeAllRanges();
                selection.addRange(newRange);
            }
        }

        // FEATURED IMAGE PREVIEW FUNCTIONS
        function previewFeaturedImage(input) {
            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    showImagePreview(e.target.result);
                };
                reader.readAsDataURL(file);
            }
        }

        function showImagePreview(imageSrc) {
            const previewImg = document.getElementById('featuredPreviewImg');
            const uploadedPreview = document.getElementById('uploadedImagePreview');
            const noImageMessage = document.getElementById('noImageMessage');
            
            if (!uploadedPreview) {
                // Create preview container if it doesn't exist
                const container = document.getElementById('previewContainer');
                const newPreview = document.createElement('div');
                newPreview.id = 'uploadedImagePreview';
                newPreview.innerHTML = `
                    <img id="featuredPreviewImg" src="${imageSrc}" alt="Preview" class="max-w-full h-48 object-cover rounded-lg border border-gray-300">
                    <div class="mt-2 flex space-x-2">
                        <button type="button" onclick="removeFeaturedImage()" class="px-3 py-1 bg-red-500 text-white text-sm rounded hover:bg-red-600">
                            <i class="fas fa-trash mr-1"></i> Remove Image
                        </button>
                    </div>
                `;
                container.innerHTML = '';
                container.appendChild(newPreview);
            } else {
                previewImg.src = imageSrc;
                uploadedPreview.classList.remove('hidden');
                if (noImageMessage) noImageMessage.classList.add('hidden');
            }
        }

        function hideImagePreview() {
            const uploadedPreview = document.getElementById('uploadedImagePreview');
            const noImageMessage = document.getElementById('noImageMessage');
            
            if (uploadedPreview) {
                uploadedPreview.classList.add('hidden');
            }
            if (noImageMessage) {
                noImageMessage.classList.remove('hidden');
            }
        }

        function removeFeaturedImage() {
            // Clear file input
            document.getElementById('featuredImageInput').value = '';
            hideImagePreview();
        }

        // Position Images Functions
        function triggerPositionUpload(position) {
            document.getElementById('position_images_' + position).click();
        }

        function handlePositionImageUpload(input, position) {
            const files = input.files;
            const previewContainer = document.getElementById(position + 'PreviewContainer');
            const captionContainer = document.getElementById(position + 'CaptionContainer');
            
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const previewItem = document.createElement('div');
                    previewItem.className = 'preview-item';
                    previewItem.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <button type="button" class="remove-btn" onclick="removePositionImage(this, '${position}')">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    previewContainer.appendChild(previewItem);
                    
                    const captionInput = document.createElement('input');
                    captionInput.type = 'text';
                    captionInput.name = 'captions_' + position + '[]';
                    captionInput.className = 'caption-input';
                    captionInput.placeholder = 'Caption for image';
                    captionContainer.appendChild(captionInput);
                };
                
                reader.readAsDataURL(file);
            }
        }

        function removePositionImage(button, position) {
            const previewItem = button.parentElement;
            const index = Array.from(previewItem.parentElement.children).indexOf(previewItem);
            const captionContainer = document.getElementById(position + 'CaptionContainer');
            
            previewItem.remove();
            if (captionContainer.children[index]) {
                captionContainer.children[index].remove();
            }
        }

        // Categories Functions - UPDATED: Subcategories hidden by default
        function toggleSubcategories(checkbox, catId) {
            const subcatContainer = document.getElementById('subcats_' + catId);
            
            if (checkbox.checked) {
                subcatContainer.classList.add('show');
            } else {
                subcatContainer.classList.remove('show');
                
                // Uncheck all subcategories when parent is unchecked
                const subcatCheckboxes = subcatContainer.querySelectorAll('input[type="checkbox"]');
                subcatCheckboxes.forEach(subCheckbox => {
                    subCheckbox.checked = false;
                });
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const editor = document.getElementById('descriptionEditor');
            
            editor.style.fontFamily = 'Latha, sans-serif';
            editor.style.fontSize = '12px';
            editor.style.lineHeight = '1.6';
            editor.contentEditable = true;
            
            editor.addEventListener('input', syncEditorContent);
            editor.addEventListener('paste', function(e) {
                setTimeout(syncEditorContent, 10);
            });
            editor.addEventListener('cut', function(e) {
                setTimeout(syncEditorContent, 10);
            });
            editor.addEventListener('keyup', syncEditorContent);
            editor.addEventListener('mouseup', syncEditorContent);
            
            syncEditorContent();
            
            // Keyboard shortcuts for lists
            editor.addEventListener('keydown', function(e) {
                if (e.ctrlKey && e.shiftKey && e.key === 'L') {
                    e.preventDefault();
                    insertList('unordered');
                }
                if (e.ctrlKey && e.shiftKey && e.key === 'O') {
                    e.preventDefault();
                    insertList('ordered');
                }
            });
            
            // Initialize subcategory visibility based on existing checked state
            document.querySelectorAll('.category-checkbox input[type="checkbox"]').forEach(checkbox => {
                const catId = checkbox.id.replace('cat_', '');
                const subcatContainer = document.getElementById('subcats_' + catId);
                
                if (checkbox.checked) {
                    subcatContainer.classList.add('show');
                }
            });
            
            // Initialize delete checkboxes behavior
            document.querySelectorAll('.delete-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const label = document.querySelector('label[for="' + this.id + '"]');
                    if (this.checked) {
                        label.classList.add('bg-red-700');
                        label.classList.remove('bg-red-500');
                    } else {
                        label.classList.add('bg-red-500');
                        label.classList.remove('bg-red-700');
                    }
                });
            });
        });

        // Form submission handling
        document.getElementById('newsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const title = document.getElementById('newsTitle').value.trim();
            const slug = document.getElementById('newsSlug').value.trim();
            const editor = document.getElementById('descriptionEditor');
            const categories = document.querySelectorAll('input[name="categories[]"]:checked');
            
            if (!title) {
                alert('Please enter article title');
                document.getElementById('newsTitle').focus();
                return false;
            }
            
            if (!slug) {
                alert('Please enter article slug');
                document.getElementById('newsSlug').focus();
                return false;
            }
            
            syncEditorContent();
            const content = document.getElementById('descriptionText').value;
            if (!content || content.trim() === '<br>' || content.trim() === '<div><br></div>') {
                alert('Please enter article description');
                editor.focus();
                return false;
            }
            
            if (categories.length === 0) {
                alert('Please select at least one category');
                return false;
            }
            
            const textContent = editor.textContent || editor.innerText;
            if (textContent.trim().length < 10) {
                alert('Description should be at least 10 characters long');
                editor.focus();
                return false;
            }
            
            const publishBtn = document.getElementById('publishBtn');
            const loadingSpinner = document.getElementById('loadingSpinner');
            publishBtn.style.display = 'none';
            loadingSpinner.classList.remove('hidden');
            
            if (!content.includes('style=')) {
                document.getElementById('descriptionText').value = '<div style="font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;">' + content + '</div>';
            }
            
            setTimeout(() => {
                this.submit();
            }, 500);
        });

        // Auto-generate slug from title
        document.getElementById('newsTitle').addEventListener('input', function() {
            const title = this.value;
            
            let slug = title
                .toLowerCase()
                .replace(/\s+/g, '-')
                .replace(/[^\u0B80-\u0BFFA-Za-z0-9\-]/g, '')
                .replace(/--+/g, '-')
                .replace(/^-+/, '')
                .replace(/-+$/, '')
                .trim();
            
            if (!slug) {
                slug = 'article-' + Date.now();
            }
            
            document.getElementById('newsSlug').value = slug;
        });

        // Toggle position images section
        function togglePositionImages() {
            const container = document.getElementById('positionImagesContainer');
            const icon = document.getElementById('positionToggleIcon');
            
            container.classList.toggle('hidden');
            if (container.classList.contains('hidden')) {
                icon.classList.remove('rotate-180');
            } else {
                icon.classList.add('rotate-180');
            }
        }
    </script>
</body>
</html>