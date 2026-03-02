<!-- Mobile Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden lg:hidden transition-opacity duration-300"></div>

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
    
    .custom-sidebar-bg {
        background: #ffffff;
    }
    
    .sidebar-gradient-bg {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    }
    
    .sidebar-gradient-reverse {
        background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
    }
    
    .sidebar-gradient-secondary {
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
    }
</style>

<!-- Sidebar -->
<div id="sidebar" class="fixed top-0 left-0 h-full w-64 custom-sidebar-bg shadow-lg z-50 overflow-y-auto transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
    <div class="p-4 border-b border-blue-200 white-100">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-blue-100">
                    <i class="fas fa-newspaper text-blue-700 text-sm"></i>
                </div>
                <span class="text-xl font-bold text-gray-900">NewsAdmin</span>
            </div>
            <!-- Close Button (Mobile Only) -->
            <button id="closeSidebar" class="lg:hidden text-gray-600 hover:text-gray-900 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
    </div>

    <div class="p-4">
        <div class="flex items-center space-x-2 mb-4">
            <div class="w-10 h-10 rounded-full flex items-center justify-center" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);">
                <span class="text-white font-semibold text-sm"><?php echo strtoupper(substr($_SESSION['admin_name'], 0, 2)); ?></span>
            </div>
            <div>
                <p class="font-semibold" style="color: var(--primary-dark);"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></p>
                <p class="text-xs" style="color: var(--primary);"><?php echo ucfirst($_SESSION['admin_role']); ?></p>
            </div>
        </div>
    </div>

    <nav class="px-4 pb-4">
        <div class="mb-4 space-y-1">
            <a href="dashboard" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-home w-5"></i>
                <span>Overview</span>
            </a>

            <a href="news" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-newspaper w-5"></i>
                <span>News</span>
            </a>
            <a href="add_news" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-plus-circle w-5"></i>
                <span>Add News</span>
            </a>
            
            <!-- Advertisement Section -->
            <a href="advertisement" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-ad w-5"></i>
                <span>Advertisement</span>
            </a>
            <a href="add_advertisement" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-plus-square w-5"></i>
                <span>Add Advertisement</span>
            </a>

            <a href="categories" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-tags w-5"></i>
                <span>Categories</span>
            </a>
            <a href="add_category" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-folder-plus w-5"></i>
                <span>Add Category</span>
            </a>

            <a href="users" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-users w-5"></i>
                <span>Users</span>
            </a>
            <a href="contacts.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-envelope w-5"></i>
                <span>Contacts</span>
            </a>
            <a href="feedbacks" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-blue-50" style="color: var(--primary-dark);">
                <i class="fas fa-comments w-5"></i>
                <span>Feedbacks</span>
            </a>
            <a href="logout" class="flex items-center space-x-3 px-3 py-2 rounded-lg transition-colors hover:bg-red-50 mt-4" style="color: #dc3545;">
                <i class="fas fa-sign-out-alt w-5"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const closeBtn = document.getElementById('closeSidebar');
    const toggleBtns = document.querySelectorAll('.mobile-menu-toggle'); // Class we'll add to hamburger buttons

    function toggleSidebar() {
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }

    // Close on overlay click
    overlay.addEventListener('click', toggleSidebar);

    // Close on close button click
    if (closeBtn) {
        closeBtn.addEventListener('click', toggleSidebar);
    }

    // Attach to any toggle buttons
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            toggleSidebar();
        });
    });

    // Expose globally if needed by inline scripts
    window.toggleSidebar = toggleSidebar;
});
</script>