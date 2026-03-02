<?php
require_once 'config/database.php';
check_login();

// Redirect to dashboard.php as it seems to be the main entry point now
// or keep it if it's meant to be the dashboard
header("Location: dashboard.php");
exit();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Admin Dashboard</title>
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

        .sidebar {
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar.collapsed {
            transform: translateX(-100%);
        }

        .main-content {
            transition: all 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
        }

        .card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .progress-circle {
            transform: rotate(-90deg);
        }

        .progress-circle circle {
            stroke-dasharray: 251.2;
            stroke-dashoffset: 251.2;
            transition: stroke-dashoffset 0.5s ease;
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

        .text-gradient {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .animate-pulse-slow {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: .5;
            }
        }

        .dark .card {
            background-color: #2d3748;
            border: 1px solid #4a5568;
        }

        .dark .card:hover {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.2), 0 2px 4px -1px rgba(0, 0, 0, 0.1);
        }

        .dark .text-gray-700 {
            color: #a0aec0;
        }

        .dark .text-gray-500 {
            color: #718096;
        }

        .dark .border-gray-200 {
            border-color: #4a5568;
        }

        .dark .bg-white {
            background-color: #2d3748;
        }
    </style>
</head>
<body class="bg-gray-100 dark:bg-gray-900 text-gray-900 dark:text-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div id="sidebar" class="sidebar fixed top-0 left-0 h-full w-64 bg-white dark:bg-gray-800 z-50 overflow-y-auto transition-all duration-300">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-gradient-bg rounded-lg flex items-center justify-center">
                            <i class="fas fa-newspaper text-white text-sm"></i>
                        </div>
                        <span class="text-xl font-bold text-gradient">NewsAdmin</span>
                    </div>
                    <button id="toggleSidebar" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                        <i class="fas fa-times text-gray-500 dark:text-gray-400"></i>
                    </button>
                </div>
            </div>

            <div class="p-4">
                <div class="flex items-center space-x-2 mb-4">
                    <div class="w-10 h-10 bg-gradient-bg rounded-full flex items-center justify-center">
                        <span class="text-white font-semibold text-sm">AD</span>
                    </div>
                    <div>
                        <p class="font-semibold">Admin User</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Super Admin</p>
                    </div>
                </div>
                <div class="flex space-x-2 mb-6">
                    <button class="flex-1 bg-gradient-bg text-white py-2 px-3 rounded-lg text-sm font-medium">
                        <i class="fas fa-plus mr-1"></i> New
                    </button>
                    <button class="flex-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 py-2 px-3 rounded-lg text-sm font-medium">
                        <i class="fas fa-filter mr-1"></i> Filter
                    </button>
                </div>
            </div>

            <nav class="px-4">
                <div class="mb-4">
                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Dashboard</p>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-home w-5"></i>
                        <span>Overview</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-chart-line w-5"></i>
                        <span>Analytics</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-bell w-5"></i>
                        <span>Notifications</span>
                        <span class="ml-auto bg-primary text-white text-xs font-semibold px-2 py-1 rounded-full">5</span>
                    </a>
                </div>

                <div class="mb-4">
                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Content Management</p>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors bg-gray-100 dark:bg-gray-700">
                        <i class="fas fa-newspaper w-5"></i>
                        <span>Articles</span>
                        <span class="ml-auto bg-primary text-white text-xs font-semibold px-2 py-1 rounded-full">12</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-images w-5"></i>
                        <span>Media Library</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-tags w-5"></i>
                        <span>Categories</span>
                    </a>
                </div>

                <div class="mb-4">
                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">User Management</p>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-users w-5"></i>
                        <span>Users</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-user-shield w-5"></i>
                        <span>Roles & Permissions</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-comments w-5"></i>
                        <span>Comments</span>
                        <span class="ml-auto bg-primary text-white text-xs font-semibold px-2 py-1 rounded-full">8</span>
                    </a>
                </div>

                <div class="mb-4">
                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">Settings</p>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-cog w-5"></i>
                        <span>General Settings</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-palette w-5"></i>
                        <span>Themes</span>
                    </a>
                    <a href="#" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-plug w-5"></i>
                        <span>Integrations</span>
                    </a>
                </div>
            </nav>

            <div class="p-4 mt-auto">
                <div class="bg-gradient-bg-2 rounded-xl p-4 text-white">
                    <div class="flex items-center space-x-2 mb-3">
                        <div class="w-8 h-8 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                            <i class="fas fa-rocket text-white text-sm"></i>
                        </div>
                        <span class="font-semibold">Upgrade Plan</span>
                    </div>
                    <p class="text-sm opacity-90 mb-4">Get access to premium features and support</p>
                    <button class="w-full bg-white text-gradient font-semibold py-2 px-4 rounded-lg text-sm">
                        Upgrade Now
                    </button>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="bg-white dark:bg-gray-800 shadow-sm z-40">
                <div class="flex items-center justify-between p-4">
                    <div class="flex items-center space-x-4">
                        <button id="sidebarToggle" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                            <i class="fas fa-bars text-gray-500 dark:text-gray-400"></i>
                        </button>
                        <div class="relative">
                            <input type="text" placeholder="Search articles, users..." class="pl-10 pr-4 py-2 w-64 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                            <div class="absolute left-3 top-1/2 transform -translate-y-1/2">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="relative">
                            <button class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 relative">
                                <i class="fas fa-bell text-gray-500 dark:text-gray-400"></i>
                                <span class="absolute -top-1 -right-1 w-3 h-3 bg-danger rounded-full"></span>
                            </button>
                        </div>
                        <div class="flex items-center space-x-2">
                            <div class="w-8 h-8 bg-gradient-bg rounded-full flex items-center justify-center">
                                <span class="text-white font-semibold text-sm">AD</span>
                            </div>
                            <span class="font-medium hidden md:block">Admin User</span>
                            <button class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                                <i class="fas fa-chevron-down text-gray-500 dark:text-gray-400"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 dark:bg-gray-900">
                <div class="container mx-auto px-6 py-8">
                    <!-- Breadcrumbs -->
                    <div class="flex items-center space-x-2 text-sm text-gray-500 dark:text-gray-400 mb-6">
                        <i class="fas fa-home"></i>
                        <span>/</span>
                        <span>Dashboard</span>
                        <span>/</span>
                        <span class="text-gray-800 dark:text-gray-200">Overview</span>
                    </div>

                    <!-- Stats Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                        <div class="card bg-white dark:bg-gray-800 p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-3xl font-bold text-gray-800 dark:text-gray-200">24</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">New Articles</p>
                                </div>
                                <div class="w-12 h-12 bg-gradient-bg-2 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-newspaper text-white"></i>
                                </div>
                            </div>
                        </div>

                        <div class="card bg-white dark:bg-gray-800 p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-3xl font-bold text-gray-800 dark:text-gray-200">128</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Views</p>
                                </div>
                                <div class="w-12 h-12 bg-gradient-bg-3 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-eye text-white"></i>
                                </div>
                            </div>
                        </div>

                        <div class="card bg-white dark:bg-gray-800 p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-3xl font-bold text-gray-800 dark:text-gray-200">5</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Pending Reviews</p>
                                </div>
                                <div class="w-12 h-12 bg-gradient-bg rounded-lg flex items-center justify-center">
                                    <i class="fas fa-clock text-white"></i>
                                </div>
                            </div>
                        </div>

                        <div class="card bg-white dark:bg-gray-800 p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-3xl font-bold text-gray-800 dark:text-gray-200">89</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Users</p>
                                </div>
                                <div class="w-12 h-12 bg-gradient-bg-2 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-users text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                        <div class="card bg-white dark:bg-gray-800 p-6 lg:col-span-2">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Article Views Over Time</h3>
                                <div class="flex space-x-2">
                                    <button class="px-3 py-1 text-sm text-white bg-primary rounded-lg">Week</button>
                                    <button class="px-3 py-1 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Month</button>
                                    <button class="px-3 py-1 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Year</button>
                                </div>
                            </div>
                            <div class="h-64">
                                <canvas id="viewsChart"></canvas>
                            </div>
                        </div>

                        <div class="card bg-white dark:bg-gray-800 p-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Top Categories</h3>
                                <div class="flex space-x-1">
                                    <button class="p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                                        <i class="fas fa-sync text-gray-500 dark:text-gray-400"></i>
                                    </button>
                                    <button class="p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                                        <i class="fas fa-ellipsis-h text-gray-500 dark:text-gray-400"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-bg rounded-lg flex items-center justify-center">
                                            <i class="fas fa-bolt text-white text-xs"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Technology</span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">42 Articles</span>
                                        <div class="w-20 h-2 bg-gray-200 dark:bg-gray-700 rounded-full">
                                            <div class="w-1/3 h-2 bg-gradient-bg rounded-full"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-bg-2 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-heart text-white text-xs"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Lifestyle</span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">35 Articles</span>
                                        <div class="w-20 h-2 bg-gray-200 dark:bg-gray-700 rounded-full">
                                            <div class="w-5/12 h-2 bg-gradient-bg-2 rounded-full"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-bg-3 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-gamepad text-white text-xs"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Gaming</span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">28 Articles</span>
                                        <div class="w-20 h-2 bg-gray-200 dark:bg-gray-700 rounded-full">
                                            <div class="w-1/2 h-2 bg-gradient-bg-3 rounded-full"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-bg rounded-lg flex items-center justify-center">
                                            <i class="fas fa-briefcase text-white text-xs"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-800 dark:text-gray-200">Business</span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">22 Articles</span>
                                        <div class="w-20 h-2 bg-gray-200 dark:bg-gray-700 rounded-full">
                                            <div class="w-2/5 h-2 bg-gradient-bg rounded-full"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity & Quick Actions -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                        <div class="card bg-white dark:bg-gray-800 p-6 lg:col-span-2">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Recent Activity</h3>
                                <div class="flex space-x-1">
                                    <button class="p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                                        <i class="fas fa-sync text-gray-500 dark:text-gray-400"></i>
                                    </button>
                                    <button class="p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                                        <i class="fas fa-ellipsis-h text-gray-500 dark:text-gray-400"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div class="flex items-start space-x-4">
                                    <div class="w-10 h-10 bg-gradient-bg rounded-full flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-user-plus text-white text-sm"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2">
                                            <span class="font-medium text-gray-800 dark:text-gray-200">New User Registered</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">2 min ago</span>
                                        </div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">John Doe registered as a new user</p>
                                    </div>
                                </div>
                                <div class="flex items-start space-x-4">
                                    <div class="w-10 h-10 bg-gradient-bg-2 rounded-full flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-newspaper text-white text-sm"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2">
                                            <span class="font-medium text-gray-800 dark:text-gray-200">New Article Published</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">1 hour ago</span>
                                        </div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">"The Future of AI" published in Technology category</p>
                                    </div>
                                </div>
                                <div class="flex items-start space-x-4">
                                    <div class="w-10 h-10 bg-gradient-bg-3 rounded-full flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-comment text-white text-sm"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2">
                                            <span class="font-medium text-gray-800 dark:text-gray-200">New Comment</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">2 hours ago</span>
                                        </div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">New comment on "The Future of AI" article</p>
                                    </div>
                                </div>
                                <div class="flex items-start space-x-4">
                                    <div class="w-10 h-10 bg-gradient-bg rounded-full flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-edit text-white text-sm"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2">
                                            <span class="font-medium text-gray-800 dark:text-gray-200">Article Updated</span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">3 hours ago</span>
                                        </div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">"Latest Tech Trends" article updated by editor</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card bg-white dark:bg-gray-800 p-6">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">Quick Actions</h3>
                            <div class="space-y-3">
                                <button class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="w-10 h-10 bg-gradient-bg rounded-lg flex items-center justify-center">
                                        <i class="fas fa-plus text-white"></i>
                                    </div>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">Create New Article</span>
                                </button>
                                <button class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="w-10 h-10 bg-gradient-bg-2 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-edit text-white"></i>
                                    </div>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">Edit Existing Article</span>
                                </button>
                                <button class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="w-10 h-10 bg-gradient-bg-3 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-users text-white"></i>
                                    </div>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">Manage Users</span>
                                </button>
                                <button class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="w-10 h-10 bg-gradient-bg rounded-lg flex items-center justify-center">
                                        <i class="fas fa-cog text-white"></i>
                                    </div>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">Settings</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Articles -->
                    <div class="card bg-white dark:bg-gray-800 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Recent Articles</h3>
                            <div class="flex space-x-1">
                                <button class="p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                                    <i class="fas fa-sync text-gray-500 dark:text-gray-400"></i>
                                </button>
                                <button class="p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
                                    <i class="fas fa-ellipsis-h text-gray-500 dark:text-gray-400"></i>
                                </button>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Title</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Category</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Views</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-3">
                                                <div class="w-10 h-10 bg-gradient-bg rounded-lg flex items-center justify-center flex-shrink-0">
                                                    <i class="fas fa-rocket text-white text-sm"></i>
                                                </div>
                                                <div>
                                                    <p class="font-medium text-gray-800 dark:text-gray-200">The Future of AI in 2023</p>
                                                    <p class="text-sm text-gray-500 dark:text-gray-400">Published 2 days ago</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                                Technology
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <i class="fas fa-eye text-gray-400 text-sm"></i>
                                                <span class="text-sm text-gray-800 dark:text-gray-200">1,245</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                                Published
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <button class="text-primary hover:text-primary-dark">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="text-info hover:text-info-dark">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="text-danger hover:text-danger-dark">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-3">
                                                <div class="w-10 h-10 bg-gradient-bg-2 rounded-lg flex items-center justify-center flex-shrink-0">
                                                    <i class="fas fa-heart text-white text-sm"></i>
                                                </div>
                                                <div>
                                                    <p class="font-medium text-gray-800 dark:text-gray-200">Healthy Living Tips for Busy Professionals</p>
                                                    <p class="text-sm text-gray-500 dark:text-gray-400">Published 5 days ago</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100">
                                                Lifestyle
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <i class="fas fa-eye text-gray-400 text-sm"></i>
                                                <span class="text-sm text-gray-800 dark:text-gray-200">892</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                                Published
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <button class="text-primary hover:text-primary-dark">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="text-info hover:text-info-dark">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="text-danger hover:text-danger-dark">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-3">
                                                <div class="w-10 h-10 bg-gradient-bg-3 rounded-lg flex items-center justify-center flex-shrink-0">
                                                    <i class="fas fa-gamepad text-white text-sm"></i>
                                                </div>
                                                <div>
                                                    <p class="font-medium text-gray-800 dark:text-gray-200">Top 10 Games of 2023</p>
                                                    <p class="text-sm text-gray-500 dark:text-gray-400">Published 1 week ago</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800 dark:bg-purple-800 dark:text-purple-100">
                                                Gaming
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <i class="fas fa-eye text-gray-400 text-sm"></i>
                                                <span class="text-sm text-gray-800 dark:text-gray-200">1,567</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                                Published
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <button class="text-primary hover:text-primary-dark">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="text-info hover:text-info-dark">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="text-danger hover:text-danger-dark">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-3">
                                                <div class="w-10 h-10 bg-gradient-bg rounded-lg flex items-center justify-center flex-shrink-0">
                                                    <i class="fas fa-briefcase text-white text-sm"></i>
                                                </div>
                                                <div>
                                                    <p class="font-medium text-gray-800 dark:text-gray-200">Stock Market Trends 2023</p>
                                                    <p class="text-sm text-gray-500 dark:text-gray-400">Published 2 weeks ago</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100">
                                                Business
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <i class="fas fa-eye text-gray-400 text-sm"></i>
                                                <span class="text-sm text-gray-800 dark:text-gray-200">2,341</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                                Published
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <button class="text-primary hover:text-primary-dark">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="text-info hover:text-info-dark">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="text-danger hover:text-danger-dark">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Toggle Sidebar
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const toggleSidebar = document.getElementById('toggleSidebar');
        const mainContent = document.querySelector('.main-content');

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        });

        toggleSidebar.addEventListener('click', () => {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        });

        // Dark Mode Toggle
        const darkModeToggle = document.createElement('button');
        darkModeToggle.innerHTML = `<i class="fas fa-moon"></i>`;
        darkModeToggle.className = 'p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 ml-2';
        document.querySelector('header .flex.items-center.space-x-4').appendChild(darkModeToggle);

        darkModeToggle.addEventListener('click', () => {
            document.documentElement.classList.toggle('dark');
            if (document.documentElement.classList.contains('dark')) {
                darkModeToggle.innerHTML = `<i class="fas fa-sun"></i>`;
            } else {
                darkModeToggle.innerHTML = `<i class="fas fa-moon"></i>`;
            }
        });

        // Chart.js Implementation
        const viewsCtx = document.getElementById('viewsChart').getContext('2d');
        const viewsChart = new Chart(viewsCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Article Views',
                    data: [1200, 1900, 3000, 5000, 2000, 3000, 4000, 6000, 5000, 7000, 8000, 9000],
                    borderColor: 'rgba(67, 97, 238, 1)',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    pointBackgroundColor: 'white',
                    pointBorderColor: 'rgba(67, 97, 238, 1)',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            color: 'rgba(107, 114, 128, 1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: 'rgba(107, 114, 128, 1)'
                        }
                    }
                }
            }
        });

        // Mobile Menu Toggle
        if (window.innerWidth < 768) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }

        window.addEventListener('resize', () => {
            if (window.innerWidth < 768) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
            } else {
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('expanded');
            }
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Add hover effect to cards
        document.querySelectorAll('.card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-5px)';
                card.style.boxShadow = '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)';
            });

            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0)';
                card.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)';
            });
        });
    </script>
</body>
</html>
