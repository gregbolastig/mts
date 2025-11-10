<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();
$employee_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get employee details
$emp_query = "SELECT * FROM users WHERE user_id = $employee_id AND user_role = 'employee'";
$emp_result = $db->runQuery($emp_query);
$employee = mysqli_fetch_assoc($emp_result);

if (!$employee) {
    header("Location: employees.php");
    exit();
}

// Get employee's ticket history
$tickets_query = "SELECT mt.*, tc.category_name, pl.priority_name, pl.color_code
                  FROM maintenance_tickets mt
                  LEFT JOIN ticket_categories tc ON mt.category_id = tc.category_id
                  LEFT JOIN priority_levels pl ON mt.priority_id = pl.priority_id
                  WHERE mt.user_id = $employee_id
                  ORDER BY mt.created_at DESC";
$tickets = $db->runQuery($tickets_query);

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_tickets,
                SUM(CASE WHEN status IN ('open', 'in_progress') THEN 1 ELSE 0 END) as active_tickets,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_tickets,
                AVG(rating) as avg_rating
                FROM maintenance_tickets 
                WHERE user_id = $employee_id";
$stats = mysqli_fetch_assoc($db->runQuery($stats_query));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee History - Admin</title>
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
        .sidebar-menu li a:hover { background: #2d3436; border-left: 4px solid #e74c3c; }
        .sidebar-menu li a i { margin-right: 10px; width: 20px; }
        .main-content { margin-left: 260px; flex: 1; padding: 30px; }
        .back-btn { padding: 10px 20px; background: #95a5a6; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; display: inline-block; margin-bottom: 20px; }
        .employee-banner { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 10px; margin-bottom: 30px; display: flex; align-items: center; gap: 20px; }
        .employee-avatar { width: 80px; height: 80px; border-radius: 50%; background: white; color: #667eea; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: bold; }
        .employee-avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
        .employee-info h1 { font-size: 28px; margin-bottom: 5px; }
        .employee-info p { opacity: 0.9; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-card h3 { color: #7f8c8d; font-size: 14px; margin-bottom: 10px; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #2c3e50; }
        .stat-card.blue { border-left: 4px solid #3498db; }
        .stat-card.orange { border-left: 4px solid #e67e22; }
        .stat-card.green { border-left: 4px solid #27ae60; }
        .stat-card.yellow { border-left: 4px solid #f39c12; }
        .section { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .section-title { font-size: 22px; color: #2c3e50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #ecf0f1; }
        .ticket-table { width: 100%; border-collapse: collapse; }
        .ticket-table th { background: #f8f9fa; padding: 12px; text-align: left; font-weight: 600; color: #2c3e50; border-bottom: 2px solid #dee2e6; font-size: 14px; }
        .ticket-table td { padding: 15px 12px; border-bottom: 1px solid #ecf0f1; }
        .ticket-table tr:hover { background: #f8f9fa; }
        .priority-badge, .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-open { background: #fff3cd; color: #856404; }
        .status-in-progress { background: #cce5ff; color: #004085; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #d6d8db; color: #1b1e21; }
        .btn-view { padding: 6px 12px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; text-decoration: none; }
        .no-tickets { text-align: center; padding: 40px; color: #95a5a6; }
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
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <a href="employees.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Employees</a>

            <div class="employee-banner">
                <div class="employee-avatar">
                    <?php if (!empty($employee['profile_image']) && file_exists("../uploads/profiles/" . $employee['profile_image'])): ?>
                        <img src="../uploads/profiles/<?php echo htmlspecialchars($employee['profile_image']); ?>" alt="Profile">
                    <?php else: ?>
                        <?php echo strtoupper(substr($employee['full_name'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div class="employee-info">
                    <h1><?php echo htmlspecialchars($employee['full_name']); ?></h1>
                    <p><?php echo htmlspecialchars($employee['employee_id']); ?> | <?php echo htmlspecialchars($employee['department'] ?: 'No Department'); ?></p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card blue">
                    <h3>Total Tickets</h3>
                    <div class="number"><?php echo $stats['total_tickets']; ?></div>
                </div>
                <div class="stat-card orange">
                    <h3>Active Tickets</h3>
                    <div class="number"><?php echo $stats['active_tickets']; ?></div>
                </div>
                <div class="stat-card green">
                    <h3>Resolved Tickets</h3>
                    <div class="number"><?php echo $stats['resolved_tickets']; ?></div>
                </div>
                <div class="stat-card yellow">
                    <h3>Average Rating</h3>
                    <div class="number">
                        <?php echo $stats['avg_rating'] ? number_format($stats['avg_rating'], 1) . ' ⭐' : 'N/A'; ?>
                    </div>
                </div>
            </div>

            <div class="section">
                <h2 class="section-title">Ticket History</h2>
                <?php if (mysqli_num_rows($tickets) > 0): ?>
                    <table class="ticket-table">
                        <thead>
                            <tr>
                                <th>Ref #</th>
                                <th>Category</th>
                                <th>Title</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($ticket = mysqli_fetch_assoc($tickets)): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($ticket['ticket_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($ticket['category_name']); ?></td>
                                    <td><?php echo htmlspecialchars($ticket['title']); ?></td>
                                    <td>
                                        <span class="priority-badge" style="background: <?php echo $ticket['color_code']; ?>20; color: <?php echo $ticket['color_code']; ?>">
                                            <?php echo htmlspecialchars($ticket['priority_name']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo str_replace('_', '-', $ticket['status']); ?>">
                                            <?php echo strtoupper(str_replace('_', ' ', $ticket['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
                                    <td>
                                        <a href="view_ticket.php?id=<?php echo $ticket['ticket_id']; ?>" class="btn-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-tickets">
                        <i class="fas fa-inbox"></i>
                        <h3>No Tickets Found</h3>
                        <p>This employee hasn't submitted any maintenance tickets yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>