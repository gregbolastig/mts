<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employee') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();
$user_id = $_SESSION['user_id'];

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query based on filter
$tickets_query = "SELECT mt.*, tc.category_name, pl.priority_name, pl.color_code 
                  FROM maintenance_tickets mt
                  LEFT JOIN ticket_categories tc ON mt.category_id = tc.category_id
                  LEFT JOIN priority_levels pl ON mt.priority_id = pl.priority_id
                  WHERE mt.user_id = $user_id";

if ($status_filter !== 'all') {
    $status_filter = $db->escapeString($status_filter);
    $tickets_query .= " AND mt.status = '$status_filter'";
}

$tickets_query .= " ORDER BY mt.created_at DESC";
$tickets = $db->runQuery($tickets_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket History - Maintenance System</title>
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 28px;
        }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .filter-label {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .filter-btn {
            padding: 8px 20px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            color: #666;
        }
        
        .filter-btn:hover,
        .filter-btn.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .tickets-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .ticket-item {
            border: 1px solid #ecf0f1;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .ticket-item:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        
        .status-open { background: #fff3cd; color: #856404; }
        .status-in-progress { background: #cce5ff; color: #004085; }
        .status-on-hold { background: #f8d7da; color: #721c24; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #d6d8db; color: #383d41; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .ticket-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .info-item {
            font-size: 14px;
            color: #7f8c8d;
        }
        
        .info-item strong {
            color: #2c3e50;
            display: block;
            margin-bottom: 3px;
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
            margin-bottom: 15px;
        }
        
        .priority-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .view-details {
            padding: 8px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
        }
        
        .view-details:hover {
            background: #2980b9;
        }
        
        .no-tickets {
            text-align: center;
            padding: 60px 20px;
            color: #95a5a6;
        }
        
        .no-tickets i {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .rating {
            color: #f39c12;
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
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="file_ticket.php"><i class="fas fa-plus-circle"></i> File New Ticket</a></li>
                <li><a href="ticket_history.php" class="active"><i class="fas fa-history"></i> Ticket History</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="header">
                <h1>Ticket History</h1>
            </div>

            <div class="filters">
                <span class="filter-label">Filter by Status:</span>
                <a href="?status=all" class="filter-btn <?php echo $status_filter === 'all' ? 'active' : ''; ?>">All</a>
                <a href="?status=open" class="filter-btn <?php echo $status_filter === 'open' ? 'active' : ''; ?>">Open</a>
                <a href="?status=in_progress" class="filter-btn <?php echo $status_filter === 'in_progress' ? 'active' : ''; ?>">In Progress</a>
                <a href="?status=resolved" class="filter-btn <?php echo $status_filter === 'resolved' ? 'active' : ''; ?>">Resolved</a>
                <a href="?status=closed" class="filter-btn <?php echo $status_filter === 'closed' ? 'active' : ''; ?>">Closed</a>
            </div>

            <div class="tickets-section">
                <?php if (mysqli_num_rows($tickets) > 0): ?>
                    <?php while ($ticket = mysqli_fetch_assoc($tickets)): ?>
                        <div class="ticket-item">
                            <div class="ticket-header">
                                <div class="ticket-number">
                                    <i class="fas fa-ticket-alt"></i> <?php echo htmlspecialchars($ticket['ticket_number']); ?>
                                </div>
                                <span class="ticket-status status-<?php echo str_replace('_', '-', $ticket['status']); ?>">
                                    <?php echo strtoupper(str_replace('_', ' ', $ticket['status'])); ?>
                                </span>
                            </div>

                            <div class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></div>
                            <div class="ticket-description">
                                <?php echo htmlspecialchars(substr($ticket['description'], 0, 200)) . (strlen($ticket['description']) > 200 ? '...' : ''); ?>
                            </div>

                            <div class="ticket-info">
                                <div class="info-item">
                                    <strong>Category</strong>
                                    <?php echo htmlspecialchars($ticket['category_name']); ?>
                                </div>
                                <div class="info-item">
                                    <strong>Priority</strong>
                                    <span class="priority-badge" style="background: <?php echo $ticket['color_code']; ?>20; color: <?php echo $ticket['color_code']; ?>">
                                        <?php echo htmlspecialchars($ticket['priority_name']); ?>
                                    </span>
                                </div>
                                <div class="info-item">
                                    <strong>Location</strong>
                                    <?php echo htmlspecialchars($ticket['location']); ?>
                                    <?php if ($ticket['room_number']): ?>
                                        - <?php echo htmlspecialchars($ticket['room_number']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="info-item">
                                    <strong>Submitted</strong>
                                    <?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?>
                                </div>
                                <?php if ($ticket['resolved_at']): ?>
                                    <div class="info-item">
                                        <strong>Resolved</strong>
                                        <?php echo date('M d, Y H:i', strtotime($ticket['resolved_at'])); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($ticket['rating']): ?>
                                    <div class="info-item">
                                        <strong>Rating</strong>
                                        <span class="rating">
                                            <?php for ($i = 0; $i < $ticket['rating']; $i++): ?>
                                                <i class="fas fa-star"></i>
                                            <?php endfor; ?>
                                            <?php for ($i = $ticket['rating']; $i < 5; $i++): ?>
                                                <i class="far fa-star"></i>
                                            <?php endfor; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($ticket['resolution_notes']): ?>
                                <div class="ticket-info" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ecf0f1;">
                                    <div class="info-item" style="grid-column: 1 / -1;">
                                        <strong>Resolution Notes</strong>
                                        <?php echo htmlspecialchars($ticket['resolution_notes']); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-tickets">
                        <i class="fas fa-inbox"></i>
                        <h3>No Tickets Found</h3>
                        <p>You haven't submitted any maintenance tickets yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>