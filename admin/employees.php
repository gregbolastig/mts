<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();

// Get all employees with their ticket statistics
$employees_query = "SELECT u.*,
                    COUNT(mt.ticket_id) as total_tickets,
                    SUM(CASE WHEN mt.status IN ('open', 'in_progress') THEN 1 ELSE 0 END) as active_tickets,
                    SUM(CASE WHEN mt.status = 'resolved' THEN 1 ELSE 0 END) as resolved_tickets,
                    AVG(mt.rating) as avg_rating
                    FROM users u
                    LEFT JOIN maintenance_tickets mt ON u.user_id = mt.user_id
                    WHERE u.user_role = 'employee'
                    GROUP BY u.user_id
                    ORDER BY u.created_at DESC";
$employees = $db->runQuery($employees_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - Admin</title>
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
        .header { background: white; padding: 20px 30px; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header h1 { color: #2c3e50; font-size: 28px; }
        .logout-btn { padding: 10px 20px; background: #e74c3c; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .section { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .employees-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        .employee-card { border: 1px solid #ecf0f1; border-radius: 10px; padding: 20px; transition: all 0.3s; }
        .employee-card:hover { box-shadow: 0 4px 15px rgba(0,0,0,0.1); transform: translateY(-3px); }
        .employee-header { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; }
        .employee-avatar { width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 24px; font-weight: bold; }
        .employee-avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
        .employee-info h3 { color: #2c3e50; font-size: 18px; margin-bottom: 3px; }
        .employee-info p { color: #7f8c8d; font-size: 13px; }
        .employee-details { margin-bottom: 15px; }
        .detail-item { display: flex; align-items: center; padding: 8px 0; border-bottom: 1px solid #f8f9fa; font-size: 14px; color: #495057; }
        .detail-item i { width: 20px; margin-right: 10px; color: #7f8c8d; }
        .employee-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 15px; }
        .stat-mini { text-align: center; padding: 10px; background: #f8f9fa; border-radius: 5px; }
        .stat-mini .number { font-size: 20px; font-weight: bold; color: #3498db; }
        .stat-mini .label { font-size: 11px; color: #7f8c8d; margin-top: 3px; }
        .btn-view-history { width: 100%; padding: 10px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; margin-top: 10px; text-decoration: none; display: inline-block; text-align: center; }
        .btn-view-history:hover { background: #2980b9; }
        .status-active { color: #27ae60; font-weight: 600; }
        .status-inactive { color: #e74c3c; font-weight: 600; }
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
                <li><a href="employees.php" class="active"><i class="fas fa-users"></i> Employees</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="header">
                <h1>Employee Directory</h1>
            </div>

            <div class="section">
                <div class="employees-grid">
                    <?php while ($emp = mysqli_fetch_assoc($employees)): ?>
                        <div class="employee-card">
                            <div class="employee-header">
                                <div class="employee-avatar">
                                    <?php if (!empty($emp['profile_image']) && file_exists("../uploads/profiles/" . $emp['profile_image'])): ?>
                                        <img src="../uploads/profiles/<?php echo htmlspecialchars($emp['profile_image']); ?>" alt="Profile">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($emp['full_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="employee-info">
                                    <h3><?php echo htmlspecialchars($emp['full_name']); ?></h3>
                                    <p><?php echo htmlspecialchars($emp['position'] ?: 'Employee'); ?></p>
                                </div>
                            </div>

                            <div class="employee-details">
                                <div class="detail-item">
                                    <i class="fas fa-id-badge"></i>
                                    <span><?php echo htmlspecialchars($emp['employee_id']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-envelope"></i>
                                    <span><?php echo htmlspecialchars($emp['email']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-building"></i>
                                    <span><?php echo htmlspecialchars($emp['department'] ?: 'Not assigned'); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-circle"></i>
                                    <span class="<?php echo $emp['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $emp['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="employee-stats">
                                <div class="stat-mini">
                                    <div class="number"><?php echo $emp['total_tickets']; ?></div>
                                    <div class="label">Total</div>
                                </div>
                                <div class="stat-mini">
                                    <div class="number" style="color: #e67e22;"><?php echo $emp['active_tickets']; ?></div>
                                    <div class="label">Active</div>
                                </div>
                                <div class="stat-mini">
                                    <div class="number" style="color: #27ae60;"><?php echo $emp['resolved_tickets']; ?></div>
                                    <div class="label">Resolved</div>
                                </div>
                            </div>

                            <a href="employee_history.php?id=<?php echo $emp['user_id']; ?>" class="btn-view-history">
                                <i class="fas fa-history"></i> View Ticket History
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>