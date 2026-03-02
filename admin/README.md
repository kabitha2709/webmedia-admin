# News Admin Panel - Setup Instructions

## Overview
Complete PHP admin panel for news website management with database integration.

## Features
- ✅ User Authentication (Login/Logout)
- ✅ Dashboard with Statistics
- ✅ News Management (Add, Edit, Delete, View)
- ✅ Category Management (Add, Edit, Delete, View)
- ✅ User Management (Add, Edit, Delete, View)
- ✅ Feedback System
- ✅ Rich Text Editor (CKEditor)
- ✅ Responsive Design
- ✅ Modern UI with Tailwind CSS

## Installation Steps

### 1. Database Setup
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database or use the SQL file:
   - Click on "Import" tab
   - Choose file: `admin/config/database.sql`
   - Click "Go" to execute

**OR** Run these SQL commands:
```sql
CREATE DATABASE IF NOT EXISTS news_admin_db;
USE news_admin_db;
-- Then copy and paste the content from database.sql
```

### 2. Database Configuration
The database configuration is already set in `admin/config/database.php`:
- Host: localhost
- Username: root
- Password: (empty)
- Database: news_admin_db

**If your MySQL credentials are different, edit `admin/config/database.php`**

### 3. Access the Admin Panel
1. Start XAMPP (Apache and MySQL)
2. Open browser and go to:
   ```
   http://localhost/WebBuilders/news_website_admin/admin/login.php
   ```

### 4. Default Login Credentials
- **Username:** admin
- **Password:** admin123

## File Structure
```
admin/
├── config/
│   ├── database.php          # Database connection
│   └── database.sql          # Database schema
├── includes/
│   ├── sidebar.php           # Sidebar navigation
│   └── header.php            # Header component
├── login.php                 # Login page
├── logout.php                # Logout handler
├── dashboard.php             # Main dashboard
├── categories.php            # Category listing
├── add_category.php          # Add category
├── edit_category.php         # Edit category
├── news.php                  # News listing
├── add_news.php              # Add news
├── edit_news.php             # Edit news
├── users.php                 # User management
├── add_user.php              # Add user
├── edit_user.php             # Edit user
└── feedbacks.php             # Feedback management
```

## Database Tables
1. **users** - Admin users and authors
2. **categories** - News categories
3. **news** - News articles
4. **feedbacks** - User feedback messages

## Features by Page

### Dashboard
- Total articles count
- Total views
- Categories count
- Users count
- Recent articles
- Top categories
- Quick action links

### News Management
- List all news articles
- Add new article with rich text editor
- Edit existing articles
- Delete articles
- Featured image support
- Video link support
- Category assignment
- Status management (Draft/Published/Archived)

### Category Management
- List all categories
- Add new category
- Edit category
- Delete category
- Custom icons (FontAwesome)
- Custom colors
- Status management

### User Management
- List all users
- Add new user
- Edit user
- Delete user
- Role assignment (Admin/Editor/Author)
- Status management

### Feedback System
- View all feedbacks
- Mark as read
- Delete feedbacks
- Status tracking (New/Read/Replied)

## Security Features
- Password hashing (bcrypt)
- SQL injection prevention (prepared statements)
- XSS protection (input sanitization)
- Session-based authentication
- Login required for all admin pages

## Technologies Used
- PHP 7.4+
- MySQL
- Tailwind CSS
- FontAwesome Icons
- CKEditor (Rich Text Editor)
- Chart.js (for future analytics)

## Customization

### Change Admin Credentials
After first login, go to User Management and edit the admin user.

### Add More Categories
Go to Categories → Add Category and fill in:
- Name
- Slug (URL-friendly)
- Description
- Icon (FontAwesome class)
- Color (hex code)

### Add News Articles
Go to News → Add News and fill in:
- Title
- Slug
- Content (use rich text editor)
- Category
- Featured Image URL
- Video Link (optional)
- Status

## Troubleshooting

### Cannot connect to database
- Check if MySQL is running in XAMPP
- Verify database credentials in `config/database.php`
- Ensure database `news_admin_db` exists

### Login not working
- Check if users table has data
- Default password is `admin123`
- Clear browser cache and cookies

### Pages not loading
- Check if Apache is running
- Verify file paths are correct
- Check PHP error logs

## Support
For issues or questions, check:
1. PHP error logs in XAMPP
2. Browser console for JavaScript errors
3. Database connection in phpMyAdmin

## Future Enhancements
- Image upload functionality
- Advanced analytics
- Email notifications
- Multi-language support
- API integration
- Export/Import features
