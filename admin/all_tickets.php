<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();

// Filters
$status_filter = isset($_GET['status']) ? $db->escapeString($_GET['status']) : '';
$search = isset($_GET['search']) ? $db->escapeString($_GET['search']) : '';

// Build query
$where_clause = "WHERE 1=1";
if ($status_filter) {
    $where_clause .= " AND mt.status = '$status_filter'";
}
if ($search) {
    $where_clause .= " AND (mt.ticket_number LIKE '%$search%' OR mt.title LIKE '%$search%' OR u.full_name LIKE '%$search%')";
}

$tickets_query = "SELECT mt.*, tc.category_name, pl.priority_name, pl.color_code,
                  u.full_name as requester_name, u.employee_id
                  FROM maintenance_tickets mt
                  LEFT JOIN ticket_categories tc ON mt.category_id = tc.category_id
                  LEFT JOIN priority_levels pl ON mt.priority_id = pl.priority_id
                  LEFT JOIN users u ON mt.user_id = u.user_id
                  $where_clause
                  ORDER BY mt.created_at DESC";
$tickets = $db->runQuery($tickets_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Tickets - Admin</title>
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
        .section { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .filters { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-group label { display: block; font-weight: 600; margin-bottom: 5px; color: #2c3e50; font-size: 14px; }
        .filter-group select, .filter-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        .btn-filter { padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; height: fit-content; margin-top: auto; }
        .ticket-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .ticket-table th { background: #f8f9fa; padding: 12px; text-align: left; font-weight: 600; color: #2c3e50; border-bottom: 2px solid #dee2e6; font-size: 14px; }
        .ticket-table td { padding: 15px 12px; border-bottom: 1px solid #ecf0f1; }
        .ticket-table tr:hover { background: #f8f9fa; }
        .priority-badge, .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-open { background: #fff3cd; color: #856404; }
        .status-in-progress { background: #cce5ff; color: #004085; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #d6d8db; color: #1b1e21; }
        .btn-view { padding: 6px 12px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; text-decoration: none; display: inline-block; }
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
                <li><a href="all_tickets.php" class="active"><i class="fas fa-list"></i> All Tickets</a></li>
                <li><a href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="header">
                <h1>All Maintenance Tickets</h1>
            </div>

            <div class="section">
                <form method="GET" class="filters">
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="open" <?php echo $status_filter == 'open' ? 'selected' : ''; ?>>Open</option>
                            <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                            <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" name="search" placeholder="Ticket #, title, or employee..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button>
                </form>

                <table class="ticket-table">
                    <thead>
                        <tr>
                            <th>Ref #</th>
                            <th>Employee</th>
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
                                <td>
                                    <?php echo htmlspecialchars($ticket['requester_name']); ?><br>
                                    <small style="color: #7f8c8d;"><?php echo htmlspecialchars($ticket['employee_id']); ?></small>
                                </td>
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
            </div>
        </main>
    </div>
</body>
</html>