<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();
$success = '';
$error = '';

// Handle add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $category_name = $db->escapeString($_POST['category_name']);
    $category_description = $db->escapeString($_POST['category_description']);
    
    $check_query = "SELECT * FROM ticket_categories WHERE category_name = '$category_name'";
    if ($db->numRows($check_query) > 0) {
        $error = "Category already exists!";
    } else {
        $insert = "INSERT INTO ticket_categories (category_name, category_description) VALUES ('$category_name', '$category_description')";
        if ($db->runQuery($insert)) {
            $success = "Category added successfully!";
        } else {
            $error = "Failed to add category!";
        }
    }
}

// Handle toggle status
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $cat_id = (int)$_GET['id'];
    $status = (int)$_GET['toggle'];
    $update = "UPDATE ticket_categories SET is_active = $status WHERE category_id = $cat_id";
    if ($db->runQuery($update)) {
        header("Location: categories.php?success=status");
        exit();
    }
}

// Get all categories with ticket count
$categories_query = "SELECT tc.*, COUNT(mt.ticket_id) as ticket_count
                     FROM ticket_categories tc
                     LEFT JOIN maintenance_tickets mt ON tc.category_id = mt.category_id
                     GROUP BY tc.category_id
                     ORDER BY tc.created_at DESC";
$categories = $db->runQuery($categories_query);

// Get priority levels
$priorities_query = "SELECT * FROM priority_levels ORDER BY priority_level ASC";
$priorities = $db->runQuery($priorities_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories & Priorities - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f6fa; }
        .container { display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #1e272e; color: white; padding: 20px 0; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 0 20px 20px; border-bottom: 1px solid #2d3436; }
        .sidebar-header h2 { font-size: 20px; margin-bottom: 5px; }
        .sidebar-header p { font-size: 14px; color: #95a5a6; }
        .sidebar-menu { list-style: none; padding: 20px 0; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 15px 20px; color: #ecf0f1; text-decoration: none; transition: all 0.3s; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: #2d3436; border-left: 4px solid #e74c3c; }
        .sidebar-menu li a i { margin-right: 10px; width: 20px; }
        .main-content { margin-left: 260px; flex: 1; padding: 30px; }
        .header { background: white; padding: 20px 30px; border-radius: 10px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header h1 { color: #2c3e50; font-size: 28px; }
        .logout-btn { padding: 10px 20px; background: #e74c3c; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .section { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .section-title { font-size: 20px; color: #2c3e50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #ecf0f1; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #2c3e50; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .btn-submit { width: 100%; padding: 12px; background: #27ae60; color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .btn-submit:hover { background: #229954; }
        .category-list, .priority-list { list-style: none; }
        .category-item, .priority-item { padding: 15px; border: 1px solid #ecf0f1; border-radius: 8px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .item-info h4 { color: #2c3e50; font-size: 16px; margin-bottom: 5px; }
        .item-info p { color: #7f8c8d; font-size: 13px; }
        .item-actions { display: flex; gap: 10px; }
        .btn-toggle { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
        .btn-active { background: #27ae60; color: white; }
        .btn-inactive { background: #e74c3c; color: white; }
        .priority-badge { display: inline-block; padding: 6px 15px; border-radius: 20px; font-size: 13px; font-weight: 600; }
        .ticket-count { background: #f8f9fa; padding: 4px 10px; border-radius: 15px; font-size: 12px; color: #7f8c8d; margin-left: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="all_tickets.php"><i class="fas fa-list"></i> All Tickets</a></li>
                <li><a href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
                <li><a href="categories.php" class="active"><i class="fas fa-tags"></i> Categories</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="header">
                <h1>Categories & Priority Levels</h1>
                
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success']) && $_GET['success'] == 'status'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Status updated successfully!
                </div>
            <?php endif; ?>

            <div class="content-grid">
                <div>
                    <div class="section">
                        <h2 class="section-title">Add New Category</h2>
                        <form method="POST">
                            <div class="form-group">
                                <label>Category Name</label>
                                <input type="text" name="category_name" placeholder="e.g., Electrical, Plumbing, HVAC" required>
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="category_description" placeholder="Brief description of this category..."></textarea>
                            </div>
                            <button type="submit" name="add_category" class="btn-submit">
                                <i class="fas fa-plus"></i> Add Category
                            </button>
                        </form>
                    </div>

                    <div class="section" style="margin-top: 20px;">
                        <h2 class="section-title">Existing Categories</h2>
                        <ul class="category-list">
                            <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                                <li class="category-item">
                                    <div class="item-info">
                                        <h4>
                                            <?php echo htmlspecialchars($cat['category_name']); ?>
                                            <span class="ticket-count">
                                                <?php echo $cat['ticket_count']; ?> tickets
                                            </span>
                                        </h4>
                                        <p><?php echo htmlspecialchars($cat['category_description'] ?: 'No description'); ?></p>
                                    </div>
                                    <div class="item-actions">
                                        <?php if ($cat['is_active']): ?>
                                            <a href="?toggle=0&id=<?php echo $cat['category_id']; ?>" class="btn-toggle btn-active">
                                                <i class="fas fa-check"></i> Active
                                            </a>
                                        <?php else: ?>
                                            <a href="?toggle=1&id=<?php echo $cat['category_id']; ?>" class="btn-toggle btn-inactive">
                                                <i class="fas fa-times"></i> Inactive
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>

                <div>
                    <div class="section">
                        <h2 class="section-title">Priority Levels</h2>
                        <ul class="priority-list">
                            <?php while ($priority = mysqli_fetch_assoc($priorities)): ?>
                                <li class="priority-item">
                                    <div class="item-info">
                                        <span class="priority-badge" style="background: <?php echo $priority['color_code']; ?>20; color: <?php echo $priority['color_code']; ?>">
                                            <?php echo htmlspecialchars($priority['priority_name']); ?>
                                        </span>
                                        <p style="margin-top: 8px; font-size: 13px;">
                                            Level: <?php echo $priority['priority_level']; ?> | 
                                            Response: <?php echo $priority['response_time_hours']; ?> hours
                                        </p>
                                    </div>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                        <p style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px; font-size: 13px; color: #7f8c8d;">
                            <i class="fas fa-info-circle"></i> Priority levels are system-defined and help organize tickets by urgency. Lower priority level numbers indicate higher priority.
                        </p>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>