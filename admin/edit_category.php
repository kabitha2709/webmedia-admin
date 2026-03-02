<?php
require_once 'config/database.php';
check_login();

$error = '';
$category = null;

// Get category ID
if (!isset($_GET['id'])) {
    header("Location: categories.php");
    exit();
}

$id = intval($_GET['id']);

// Fetch category data
$sql = "SELECT * FROM categories WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: categories.php");
    exit();
}

$category = $result->fetch_assoc();

// Pre-process data for view
$selected_headers = !empty($category['header_sections']) ? explode(',', $category['header_sections']) : [];
$selected_special = !empty($category['special_categories']) ? explode(',', $category['special_categories']) : [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize_input($_POST['name']);
    $slug = sanitize_input($_POST['slug']);
    $status = sanitize_input($_POST['status']);
    
    // Handle header sections
    $header_sections = isset($_POST['header_sections']) ? implode(',', $_POST['header_sections']) : '';
    
    // Handle special categories
    $special_categories = isset($_POST['special_categories']) ? implode(',', $_POST['special_categories']) : '';

    $sql = "UPDATE categories SET name = ?, slug = ?, status = ?, header_sections = ?, special_categories = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssi", $name, $slug, $status, $header_sections, $special_categories, $id);
    
    if ($stmt->execute()) {
        header("Location: categories?msg=updated");
        exit();
    } else {
        $error = "Error updating category: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Category - News Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #198754;
            --primary-dark: #063921ff;
            --secondary: #50ffadff;
            --header-color: #3b82f6;
            --special-color:  #3b82f6;
        }
        .gradient-bg {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .checkbox-card {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-top: 5px;
        }
        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
        }
        .checkbox-item {
            background-color: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 12px 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .checkbox-item:hover {
            background-color: #f8f9fa;
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .checkbox-item.header-item {
            border-left: 4px solid var(--header-color);
        }
        .checkbox-item.header-item:hover {
            border-color: var(--header-color);
        }
        .checkbox-item.header-item.checked {
            background-color: #eff6ff;
            border-color: var(--header-color);
        }
        .checkbox-item.special-item {
            border-left: 4px solid var(--special-color);
        }
        .checkbox-item.special-item:hover {
            border-color: var(--special-color);
        }
        .checkbox-item.special-item.checked {
            background-color: #f5f3ff;
            border-color: var(--special-color);
        }
        .checkbox-item input[type="checkbox"] {
            display: none;
        }
        .checkbox-item label {
            display: flex;
            align-items: center;
            cursor: pointer;
            width: 100%;
            margin: 0;
            padding: 0;
        }
        .checkbox-item .checkbox-icon {
            width: 20px;
            height: 20px;
            border: 2px solid #adb5bd;
            border-radius: 4px;
            margin-right: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .checkbox-item.header-item .checkbox-icon {
            border-color: #93c5fd;
        }
        .checkbox-item.special-item .checkbox-icon {
            border-color: #c4b5fd;
        }
        .checkbox-item.header-item input[type="checkbox"]:checked + label .checkbox-icon {
            background-color: var(--header-color);
            border-color: var(--header-color);
        }
        .checkbox-item.special-item input[type="checkbox"]:checked + label .checkbox-icon {
            background-color: var(--special-color);
            border-color: var(--special-color);
        }
        .checkbox-item input[type="checkbox"]:checked + label .checkbox-icon:after {
            content: '✓';
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        .checkbox-text {
            flex: 1;
            font-weight: 500;
            color: #495057;
        }
        .checkbox-item.header-item .checkbox-text {
            color: #1e40af;
        }
        .checkbox-item.special-item .checkbox-text {
            color: #1e40af;
        }
        .checkbox-badge {
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 4px;
            margin-left: 8px;
        }
        .checkbox-item.header-item .checkbox-badge {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .checkbox-item.special-item .checkbox-badge {
            background-color: #ede9fe;
            color: #1e40af;
        }
        .btn-primary {
            background-color: var(--primary);
            color: white;
            padding: 10px 24px;
            border-radius: 8px;
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(25, 135, 84, 0.2);
        }
        .btn-outline {
            background-color: white;
            color: #495057;
            padding: 10px 24px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-outline:hover {
            background-color: #f8f9fa;
            border-color: #adb5bd;
        }
        .btn-header {
            background-color: var(--header-color);
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-header:hover {
            background-color: #2563eb;
        }
        .btn-special {
            background-color: var(--special-color);
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-special:hover {
            background-color: #2563eb;
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #ced4da;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
        }
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #495057;
        }
        .error-message {
            background-color: #f8d7da;
            border: 1px solid #f5c2c7;
            color: #842029;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .success-message {
            background-color: #d1e7dd;
            border: 1px solid #badbcc;
            color: #0f5132;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .section-divider {
            border-top: 2px solid #e9ecef;
            margin: 25px 0;
            position: relative;
        }
        .section-divider.header::before {
            content: attr(data-title);
            position: absolute;
            top: -10px;
            left: 15px;
            background: white;
            padding: 0 10px;
            color: var(--header-color);
            font-weight: 600;
            font-size: 14px;
        }
        .section-divider.special::before {
            content: attr(data-title);
            position: absolute;
            top: -10px;
            left: 15px;
            background: white;
            padding: 0 10px;
            color: var(--special-color);
            font-weight: 600;
            font-size: 14px;
        }
        .selection-summary {
            margin-top: 15px;
            padding: 10px;
            border-radius: 6px;
            background-color: #f8f9fa;
        }
        .summary-header {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--primary);
        }
        .summary-item {
            font-size: 13px;
            margin-bottom: 3px;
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
                <a href="categories" class="hover:text-gray-700">Categories</a>
                <span>/</span>
                <span class="text-gray-800 font-medium">Edit Category</span>
            </div>

            <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Category</h1>

            <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
            </div>
            <?php endif; ?>

            <div class="card bg-white p-8">
                <form method="POST" action="" id="categoryForm">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="form-label">Category Name *</label>
                            <input type="text" name="name" id="categoryName" required 
                                   class="form-control"
                                   placeholder="Enter category name"
                                   value="<?php echo htmlspecialchars($category['name']); ?>">
                        </div>

                        <div>
                            <label class="form-label">Slug *</label>
                            <input type="text" name="slug" id="categorySlug" required 
                                   class="form-control"
                                   placeholder="category-slug"
                                   value="<?php echo htmlspecialchars($category['slug']); ?>">
                        </div>
                        
                        <div>
                            <label class="form-label">Status *</label>
                            <select name="status" required class="form-control">
                                <option value="active" <?php echo $category['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $category['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <!-- Header Sections -->
                    <div class="mt-6">
                        <label class="form-label">Header Sections</label>
                        <div class="checkbox-card">
                            
                            <div class="section-divider header" data-title="Header Sections"></div>
                            
                            <div class="checkbox-grid">
                                <div class="checkbox-item header-item">
                                    <input type="checkbox" name="header_sections[]" value="bottom header" id="bottomHeader" <?php echo in_array('bottom header', $selected_headers) ? 'checked' : ''; ?>>
                                    <label for="bottomHeader">
                                        <span class="checkbox-icon"></span>
                                        <span class="checkbox-text">Bottom Header</span>
                                        <span class="checkbox-badge">Header</span>
                                    </label>
                                </div>
                                
                                <div class="checkbox-item header-item">
                                    <input type="checkbox" name="header_sections[]" value="mobile view" id="mobileView" <?php echo in_array('mobile view', $selected_headers) ? 'checked' : ''; ?>>
                                    <label for="mobileView">
                                        <span class="checkbox-icon"></span>
                                        <span class="checkbox-text">Mobile View</span>
                                        <span class="checkbox-badge">Mobile</span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button type="button" onclick="selectAllHeaders()" class="btn-header">
                                    <i class="fas fa-heading mr-1"></i> Select All Headers
                                </button>
                                <button type="button" onclick="deselectAllHeaders()" class="btn-outline">
                                    <i class="fas fa-times mr-1"></i> Deselect All Headers
                                </button>
                            </div>
                            
                            <div class="selection-summary">
                                <div class="summary-header">Selected Header Sections:</div>
                                <div id="header-summary" class="text-sm text-blue-700">
                                    <?php 
                                    if (!empty($selected_headers)) {
                                        echo implode(', ', array_map(function($item) {
                                            return $item == 'bottom header' ? 'Bottom Header' : 'Mobile View';
                                        }, $selected_headers));
                                    } else {
                                        echo 'None selected';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Special Categories -->
                    <div class="mt-6">
                        <label class="form-label">Special Categories</label>
                        <div class="checkbox-card">
                            
                            <div class="section-divider special" data-title="Special Categories"></div>
                            
                            <div class="checkbox-grid">
                                <div class="checkbox-item special-item">
                                    <input type="checkbox" name="special_categories[]" value="பொழுதுபோக்கு" id="entertainment" <?php echo in_array('பொழுதுபோக்கு', $selected_special) ? 'checked' : ''; ?>>
                                    <label for="entertainment">
                                        <span class="checkbox-icon"></span>
                                        <span class="checkbox-text">பொழுதுபோக்கு</span>
                                    </label>
                                </div>

                                <div class="checkbox-item special-item">
                                    <input type="checkbox" name="special_categories[]" value="அரசியல்" id="politics" <?php echo in_array('அரசியல்', $selected_special) ? 'checked' : ''; ?>>
                                    <label for="politics">
                                        <span class="checkbox-icon"></span>
                                        <span class="checkbox-text">அரசியல்</span>
                                    </label>
                                </div>
                                
                                <div class="checkbox-item special-item">
                                    <input type="checkbox" name="special_categories[]" value="விளையாட்டு" id="sports" <?php echo in_array('விளையாட்டு', $selected_special) ? 'checked' : ''; ?>>
                                    <label for="sports">
                                        <span class="checkbox-icon"></span>
                                        <span class="checkbox-text">விளையாட்டு</span>
                                    </label>
                                </div>
                                
                                <div class="checkbox-item special-item">
                                    <input type="checkbox" name="special_categories[]" value="வணிகம்" id="business" <?php echo in_array('வணிகம்', $selected_special) ? 'checked' : ''; ?>>
                                    <label for="business">
                                        <span class="checkbox-icon"></span>
                                        <span class="checkbox-text">வணிகம்</span>
                                    </label>
                                </div>
                                
                                <div class="checkbox-item special-item">
                                    <input type="checkbox" name="special_categories[]" value="கல்வி" id="education" <?php echo in_array('கல்வி', $selected_special) ? 'checked' : ''; ?>>
                                    <label for="education">
                                        <span class="checkbox-icon"></span>
                                        <span class="checkbox-text">கல்வி</span>
                                    </label>
                                </div>
                                
                                <div class="checkbox-item special-item">
                                    <input type="checkbox" name="special_categories[]" value="மற்றைய பிரிவுகள்" id="otherSections" <?php echo in_array('மற்றைய பிரிவுகள்', $selected_special) ? 'checked' : ''; ?>>
                                    <label for="otherSections">
                                        <span class="checkbox-icon"></span>
                                        <span class="checkbox-text">மற்றைய பிரிவுகள்</span>
                                    </label>
                                </div>
                                </div>
                            
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button type="button" onclick="selectAllSpecial()" class="btn-special">
                                    <i class="fas fa-star mr-1"></i> Select All Special Categories
                                </button>
                                <button type="button" onclick="deselectAllSpecial()" class="btn-outline">
                                    <i class="fas fa-times mr-1"></i> Deselect All Special
                                </button>
                            </div>
                            
                            <div class="selection-summary">
                                <div class="summary-header">Selected Special Categories:</div>
                                <div id="special-summary" class="text-sm text-purple-700">
                                    <?php 
                                    if (!empty($selected_special)) {
                                        echo implode(', ', $selected_special);
                                    } else {
                                        echo 'None selected';
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <p class="text-sm text-gray-500 mt-4">
                                <i class="fas fa-info-circle mr-1"></i>
                                Select where this category should appear. You can select multiple options.
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4 mt-8 pt-6 border-t border-gray-100">
                        <a href="categories" class="btn-outline">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-check-circle mr-2"></i>Update Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Enhanced checkbox interaction - click anywhere on the item
        document.querySelectorAll('.checkbox-item').forEach(item => {
            item.addEventListener('click', function(e) {
                // Don't trigger if clicking on button
                if (e.target.tagName === 'BUTTON') return;
                
                const checkbox = this.querySelector('input[type="checkbox"]');
                checkbox.checked = !checkbox.checked;
                this.classList.toggle('checked', checkbox.checked);
                updateSelectionSummary();
            });
        });

        // Update checkbox visual state when changed
        document.querySelectorAll('.checkbox-item input[type="checkbox"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const item = this.closest('.checkbox-item');
                item.classList.toggle('checked', this.checked);
                updateSelectionSummary();
            });
        });

        // Initialize checkbox states
        document.addEventListener('DOMContentLoaded', function() {
            // Set initial checkbox states based on PHP values
            document.querySelectorAll('.checkbox-item input[type="checkbox"]').forEach(checkbox => {
                const item = checkbox.closest('.checkbox-item');
                item.classList.toggle('checked', checkbox.checked);
            });
            
            updateSelectionSummary();
        });

        // Function to convert Tamil text to URL-friendly Tamil slug
        function generateTamilSlug(text) {
            // Convert spaces to hyphens
            let slug = text.replace(/\s+/g, '-');
            
            // Remove special characters but keep Tamil characters, hyphens, and numbers
            slug = slug.replace(/[^\u0B80-\u0BFFa-zA-Z0-9\-]/g, '');
            
            // Remove multiple consecutive hyphens
            slug = slug.replace(/--+/g, '-');
            
            // Trim hyphens from start and end
            slug = slug.replace(/^-+/, '').replace(/-+$/, '');
            
            return slug;
        }

        // Auto-generate slug from category name with Tamil support
        document.querySelector('input[name="name"]').addEventListener('input', function(e) {
            const nameInput = e.target;
            const slugInput = document.querySelector('input[name="slug"]');
            
            if (slugInput.value === '' || slugInput.dataset.autoGenerated === 'true') {
                const slug = generateTamilSlug(nameInput.value);
                slugInput.value = slug;
                slugInput.dataset.autoGenerated = 'true';
            }
        });

        // Reset auto-generated flag when user manually edits slug
        document.querySelector('input[name="slug"]').addEventListener('input', function(e) {
            if (e.target.value !== '') {
                e.target.dataset.autoGenerated = 'false';
            }
        });

        // Form validation for Tamil slug
        document.querySelector('form').addEventListener('submit', function(e) {
            const name = document.querySelector('input[name="name"]').value.trim();
            const slug = document.querySelector('input[name="slug"]').value.trim();
            
            if (!name || !slug) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
            
            // Validate slug format for Tamil URLs
            const tamilSlugRegex = /^[\u0B80-\u0BFFa-zA-Z0-9]+(?:-[\u0B80-\u0BFFa-zA-Z0-9]+)*$/;
            if (!tamilSlugRegex.test(slug)) {
                e.preventDefault();
                alert('Slug must contain only Tamil/English letters, numbers, and hyphens. It cannot start or end with a hyphen.');
                return false;
            }
        });

        // Selection functions for header sections
        function selectAllHeaders() {
            const checkboxes = document.querySelectorAll('.checkbox-item.header-item input[type="checkbox"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = true;
                checkbox.closest('.checkbox-item').classList.add('checked');
            });
            updateSelectionSummary();
        }

        function deselectAllHeaders() {
            const checkboxes = document.querySelectorAll('.checkbox-item.header-item input[type="checkbox"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
                checkbox.closest('.checkbox-item').classList.remove('checked');
            });
            updateSelectionSummary();
        }

        // Selection functions for special categories
        function selectAllSpecial() {
            const checkboxes = document.querySelectorAll('.checkbox-item.special-item input[type="checkbox"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = true;
                checkbox.closest('.checkbox-item').classList.add('checked');
            });
            updateSelectionSummary();
        }

        function deselectAllSpecial() {
            const checkboxes = document.querySelectorAll('.checkbox-item.special-item input[type="checkbox"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
                checkbox.closest('.checkbox-item').classList.remove('checked');
            });
            updateSelectionSummary();
        }

        function updateSelectionSummary() {
            // Update header sections summary
            const headerCheckboxes = document.querySelectorAll('.checkbox-item.header-item input[type="checkbox"]:checked');
            const headerSummary = document.getElementById('header-summary');
            
            if (headerCheckboxes.length > 0) {
                const headerLabels = Array.from(headerCheckboxes).map(cb => {
                    return cb.closest('.checkbox-item').querySelector('.checkbox-text').textContent;
                });
                headerSummary.textContent = headerLabels.join(', ');
            } else {
                headerSummary.textContent = 'None selected';
            }
            
            // Update special categories summary
            const specialCheckboxes = document.querySelectorAll('.checkbox-item.special-item input[type="checkbox"]:checked');
            const specialSummary = document.getElementById('special-summary');
            
            if (specialCheckboxes.length > 0) {
                const specialLabels = Array.from(specialCheckboxes).map(cb => {
                    return cb.closest('.checkbox-item').querySelector('.checkbox-text').textContent;
                });
                specialSummary.textContent = specialLabels.join(', ');
            } else {
                specialSummary.textContent = 'None selected';
            }
            
            // Update total count
            const totalSelected = headerCheckboxes.length + specialCheckboxes.length;
            if (totalSelected > 0) {
                document.title = `Edit Category (${totalSelected} selected) - News Admin`;
            } else {
                document.title = 'Edit Category - News Admin';
            }
        }

        // Initialize summary on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateSelectionSummary();
            
            // Add help text for slug
            const slugInput = document.querySelector('input[name="slug"]');
            const helpText = document.createElement('div');
            helpText.className = 'text-xs text-gray-500 mt-1';
            helpText.innerHTML = '<i class="fas fa-info-circle mr-1"></i>Slug is auto-generated from category name. You can modify it if needed.';
            slugInput.parentNode.appendChild(helpText);
            
            // Auto-generate slug from category name
            document.getElementById('categoryName').addEventListener('input', function() {
                const name = this.value;
                let slug = name
                    .toLowerCase()
                    .replace(/\s+/g, '-')
                    .replace(/[^\u0B80-\u0BFFA-Za-z0-9\-]/g, '')
                    .replace(/--+/g, '-')
                    .replace(/^-+/, '')
                    .replace(/-+$/, '')
                    .trim();
                
                if (!slug) {
                    slug = 'category-' + Date.now();
                }
                
                document.getElementById('categorySlug').value = slug;
            });
        });

        // Convert spaces to hyphens in slug field on blur
        document.querySelector('input[name="slug"]').addEventListener('blur', function(e) {
            if (e.target.value !== '') {
                let slugValue = e.target.value.trim();
                slugValue = slugValue.replace(/\s+/g, '-');
                slugValue = slugValue.replace(/--+/g, '-');
                slugValue = slugValue.replace(/^-+/, '').replace(/-+$/, '');
                e.target.value = slugValue;
            }
        });
    </script>
</body>
</html>