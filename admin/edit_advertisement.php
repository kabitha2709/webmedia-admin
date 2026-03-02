<?php
require_once 'config/database.php';
check_login();

if (!isset($_GET['id'])) {
    header("Location: advertisement.php");
    exit();
}

$id = intval($_GET['id']);
$error = '';
$success = '';

// Fetch existing advertisement
$sql = "SELECT * FROM advertisements WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: advertisement.php");
    exit();
}

$advertisement = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $link = isset($_POST['link']) ? trim($_POST['link']) : '';
    $status = isset($_POST['status']) ? $_POST['status'] : 'active';
    
    // Handle Image Upload
    $image_path = $advertisement['image']; // Default to existing image
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_dir = '../uploads/advertisements/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_ext, $allowed)) {
            $new_filename = uniqid('ad_') . '.' . $file_ext;
            $destination = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                $image_path = 'uploads/advertisements/' . $new_filename;
                // Optional: Delete old image if it exists
                /*
                if (!empty($advertisement['image']) && file_exists('../' . $advertisement['image'])) {
                    unlink('../' . $advertisement['image']);
                }
                */
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, GIF, and WEBP allowed.";
        }
    }

    if (empty($title)) {
        $error = "Title is required";
    }

    if (!$error) {
        $sql = "UPDATE advertisements SET title = ?, image = ?, link = ?, status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $title, $image_path, $link, $status, $id);
        
        if ($stmt->execute()) {
            // Refresh data
            $advertisement['title'] = $title;
            $advertisement['image'] = $image_path;
            $advertisement['link'] = $link;
            $advertisement['status'] = $status;
            $success = "Advertisement updated successfully!";
             // Redirect or show success
             header("Location: advertisement?msg=updated");
             exit();
        } else {
            $error = "Error updating advertisement: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Advertisement - News Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #198754;
            --primary-dark: #063921ff;
            --secondary: #50ffadff;
        }
        .gradient-bg {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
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
                <a href="advertisement.php" class="hover:text-gray-700">Advertisements</a>
                <span>/</span>
                <span class="text-gray-800">Edit Advertisement</span>
            </div>

            <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Advertisement</h1>

            <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
                <?php echo $error; ?>
            </div>
            <?php endif; ?>
             <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
                <?php echo $success; ?>
            </div>
            <?php endif; ?>

            <div class="card bg-white p-8">
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                            <input type="text" name="title" required 
                                   value="<?php echo htmlspecialchars($advertisement['title']); ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Advertisement Image</label>
                            <?php if (!empty($advertisement['image'])): ?>
                                <div class="mb-2">
                                    <img src="../<?php echo htmlspecialchars($advertisement['image']); ?>" alt="Current Image" class="h-24 w-auto rounded border">
                                    <p class="text-xs text-gray-500 mt-1">Current Image</p>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="image" accept="image/*"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <p class="text-xs text-gray-500 mt-1">Leave empty to keep current image</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Target Link</label>
                            <input type="url" name="link" 
                                   value="<?php echo htmlspecialchars($advertisement['link']); ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                            <select name="status" required 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="active" <?php echo $advertisement['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $advertisement['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4 mt-8">
                        <a href="advertisement.php" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                            Cancel
                        </a>
                        <button type="submit" class="px-6 py-2 gradient-bg text-white rounded-lg hover:opacity-90">
                            <i class="fas fa-save mr-2"></i>Update Advertisement
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
