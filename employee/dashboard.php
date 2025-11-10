<?php
session_start();
require_once('../dbcontroller.php');

// Check if user is logged in and is an employee
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employee') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();
$user_id = $_SESSION['user_id'];

// Get current open/in-progress tickets
$current_tickets_query = "SELECT mt.*, tc.category_name, pl.priority_name, pl.color_code 
                          FROM maintenance_tickets mt
                          LEFT JOIN ticket_categories tc ON mt.category_id = tc.category_id
                          LEFT JOIN priority_levels pl ON mt.priority_id = pl.priority_id
                          WHERE mt.user_id = $user_id 
                          AND mt.status IN ('open', 'in_progress')
                          ORDER BY mt.created_at DESC";
$current_tickets = $db->runQuery($current_tickets_query);

// Get ticket statistics
$stats_query = "SELECT 
                COUNT(*) as total_tickets,
                SUM(CASE WHEN status IN ('open', 'in_progress') THEN 1 ELSE 0 END) as active_tickets,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_tickets
                FROM maintenance_tickets 
                WHERE user_id = $user_id";
$stats = mysqli_fetch_assoc($db->runQuery($stats_query));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - Maintenance System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 260px;
            background: #2c3e50;
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid #34495e;
        }
        
        .sidebar-header h2 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        
        .sidebar-header p {
            font-size: 14px;
            color: #95a5a6;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: #34495e;
            border-left: 4px solid #3498db;
        }
        
        .sidebar-menu li a i {
            margin-right: 10px;
            width: 20px;
        }
        
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 30px;
        }
        
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 28px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logout-btn {
            padding: 10px 20px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-card.blue { border-left: 4px solid #3498db; }
        .stat-card.orange { border-left: 4px solid #e67e22; }
        .stat-card.green { border-left: 4px solid #27ae60; }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .section-header h2 {
            color: #2c3e50;
            font-size: 22px;
        }
        
        .btn-new-ticket {
            padding: 12px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .ticket-card {
            border: 1px solid #ecf0f1;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .ticket-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .ticket-number {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .ticket-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-open {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-in-progress {
            background: #cce5ff;
            color: #004085;
        }
        
        .ticket-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .info-item {
            font-size: 14px;
            color: #7f8c8d;
        }
        
        .info-item strong {
            color: #2c3e50;
        }
        
        .ticket-title {
            font-size: 16px;
            color: #2c3e50;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .ticket-description {
            color: #7f8c8d;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .queue-info {
            margin-top: 15px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 5px;
            font-size: 14px;
            color: #495057;
        }
        
        .no-tickets {
            text-align: center;
            padding: 40px;
            color: #95a5a6;
        }
        
        .no-tickets i {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .priority-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Maintenance System</h2>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="file_ticket.php"><i class="fas fa-plus-circle"></i> File New Ticket</a></li>
                <li><a href="ticket_history.php"><i class="fas fa-history"></i> Ticket History</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="header">
                <h1>Dashboard</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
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
            </div>

            <div class="section">
                <div class="section-header">
                    <h2>Current Active Tickets</h2>
                    <a href="file_ticket.php" class="btn-new-ticket">
                        <i class="fas fa-plus"></i> File New Ticket
                    </a>
                </div>

                <?php if (mysqli_num_rows($current_tickets) > 0): ?>
                    <?php while ($ticket = mysqli_fetch_assoc($current_tickets)): 
                        // Get queue position
                        $queue_query = "SELECT COUNT(*) as position FROM maintenance_tickets 
                                      WHERE status = 'open' AND created_at < '{$ticket['created_at']}'";
                        $queue_result = mysqli_fetch_assoc($db->runQuery($queue_query));
                        $queue_position = $queue_result['position'] + 1;
                    ?>
                        <div class="ticket-card">
                            <div class="ticket-header">
                                <div>
                                    <div class="ticket-number"><?php echo htmlspecialchars($ticket['ticket_number']); ?></div>
                                </div>
                                <span class="ticket-status status-<?php echo str_replace('_', '-', $ticket['status']); ?>">
                                    <?php echo strtoupper(str_replace('_', ' ', $ticket['status'])); ?>
                                </span>
                            </div>

                            <div class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></div>
                            <div class="ticket-description"><?php echo htmlspecialchars(substr($ticket['description'], 0, 150)) . '...'; ?></div>

                            <div class="ticket-info">
                                <div class="info-item">
                                    <strong>Category:</strong> <?php echo htmlspecialchars($ticket['category_name']); ?>
                                </div>
                                <div class="info-item">
                                    <strong>Priority:</strong> 
                                    <span class="priority-badge" style="background: <?php echo $ticket['color_code']; ?>20; color: <?php echo $ticket['color_code']; ?>">
                                        <?php echo htmlspecialchars($ticket['priority_name']); ?>
                                    </span>
                                </div>
                                <div class="info-item">
                                    <strong>Location:</strong> <?php echo htmlspecialchars($ticket['location']); ?>
                                </div>
                                <div class="info-item">
                                    <strong>Submitted:</strong> <?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?>
                                </div>
                            </div>

                            <?php if ($ticket['status'] == 'open'): ?>
                                <div class="queue-info">
                                    <i class="fas fa-clock"></i> Queue Position: <strong>#<?php echo $queue_position; ?></strong> 
                                    - There are <?php echo $queue_position - 1; ?> ticket(s) ahead of yours
                                </div>
                            <?php endif; ?>

                            <div style="margin-top: 15px;">
                                <a href="ticket_details.php?id=<?php echo $ticket['ticket_id']; ?>" class="btn-new-ticket" style="font-size: 13px; padding: 8px 15px;">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-tickets">
                        <i class="fas fa-inbox"></i>
                        <h3>No Active Tickets</h3>
                        <p>You don't have any active maintenance tickets at the moment.</p>
                        <br>
                        <a href="file_ticket.php" class="btn-new-ticket">File New Ticket</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>