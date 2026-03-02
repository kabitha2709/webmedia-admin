<style>
    :root {
        --yale-blue: #074575;
        /* Main Brand Color */
        --silver: #c0c0c0;
        /* Silver Color for borders/hover */
        --pale-blue: #e3f2fd;
        /* Light blue for pagination bg */
        --white: #ffffff;
        --light-gray: #f4f4f4;
        /* Background color */
        --dark-bg: #002347;
        /* Top bar dark blue */
        --border-color: #ddd;

        --primary: var(--yale-blue);
        --primary-dark: var(--dark-bg);
        --secondary: var(--silver);
    }

    /* Global layout adjustments */
    body {
        padding-bottom: 60px; /* Add bottom margin to all pages */
    }

    /* Add News Button Styles */
    .add-news-btn {
        position: relative;
        overflow: hidden;
    }

    .add-news-btn::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        transform: translate(-50%, -50%);
        transition: width 0.4s, height 0.4s;
    }

    .add-news-btn:hover::before {
        width: 100%;
        height: 100%;
    }

    .add-news-btn:hover {
        transform: scale(1.1) rotate(90deg);
        box-shadow: 0 4px 12px rgba(7, 69, 117, 0.4);
    }

    .add-news-btn:active {
        transform: scale(0.95) rotate(90deg);
    }

    .add-news-btn i {
        position: relative;
        z-index: 1;
    }

    /* Responsive improvements */
    @media (max-width: 768px) {
        .lg\:ml-64 {
            padding-bottom: 80px; /* Extra padding for mobile content */
        }
        
        /* Ensure tables scroll smoothly on mobile */
        .overflow-x-auto {
            -webkit-overflow-scrolling: touch;
            margin-bottom: 1rem;
        }

        /* Adjust global header alignment for mobile */
        .header-actions {
            flex-direction: row !important;
            align-items: center !important;
            justify-content: space-between !important;
        }
    }
</style>

<!-- Header -->
<header class="bg-white shadow-sm mb-6 -mx-4 lg:-mx-8 -mt-4 lg:-mt-8 px-4 lg:px-8 py-4">
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-2 lg:space-x-4">
            <!-- Hamburger Button -->
            <button class="mobile-menu-toggle lg:hidden p-2 rounded-lg hover:bg-gray-100 text-gray-600 focus:outline-none">
                <i class="fas fa-bars text-xl"></i>
            </button>

            <h2 class="text-lg lg:text-2xl font-bold text-gray-800 truncate">Welcome <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</h2>
        </div>
        <div class="flex items-center space-x-4">
            <!-- Add News Button -->
            <a href="add_news.php" 
               class="add-news-btn flex items-center justify-center w-10 h-10 rounded-full transition-all duration-300 hover:shadow-lg"
               style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);"
               title="Add New Article">
                <i class="fas fa-plus text-white text-lg"></i>
            </a>
            
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-full flex items-center justify-center" 
                     style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);">
                    <span class="text-white font-semibold text-sm"><?php echo strtoupper(substr($_SESSION['admin_name'], 0, 2)); ?></span>
                </div>
            </div>
        </div>
    </div>
</header>