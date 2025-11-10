<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employee') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();
$user_id = $_SESSION['user_id'];
$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get ticket details
$ticket_query = "SELECT mt.*, tc.category_name, pl.priority_name, pl.color_code,
                 u1.full_name as requester_name,
                 u2.full_name as assigned_name
                 FROM maintenance_tickets mt
                 LEFT JOIN ticket_categories tc ON mt.category_id = tc.category_id
                 LEFT JOIN priority_levels pl ON mt.priority_id = pl.priority_id
                 LEFT JOIN users u1 ON mt.user_id = u1.user_id
                 LEFT JOIN users u2 ON mt.assigned_to = u2.user_id
                 WHERE mt.ticket_id = $ticket_id AND mt.user_id = $user_id";
$ticket_result = $db->runQuery($ticket_query);

if (mysqli_num_rows($ticket_result) === 0) {
    header("Location: dashboard.php");
    exit();
}

$ticket = mysqli_fetch_assoc($ticket_result);

// Get ticket images
$images_query = "SELECT * FROM ticket_images WHERE ticket_id = $ticket_id ORDER BY uploaded_at";
$images = $db->runQuery($images_query);

// Get ticket history
$history_query = "SELECT th.*, u.full_name 
                  FROM ticket_history th
                  LEFT JOIN users u ON th.changed_by = u.user_id
                  WHERE th.ticket_id = $ticket_id
                  ORDER BY th.created_at DESC";
$history = $db->runQuery($history_query);

// Get ticket comments
$comments_query = "SELECT tc.*, u.full_name, u.user_role
                   FROM ticket_comments tc
                   LEFT JOIN users u ON tc.user_id = u.user_id
                   WHERE tc.ticket_id = $ticket_id
                   ORDER BY tc.created_at ASC";
$comments = $db->runQuery($comments_query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Details - <?php echo htmlspecialchars($ticket['ticket_number']); ?></title>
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
        
        .sidebar-menu li a:hover {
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 24px;
        }
        
        .back-btn {
            padding: 10px 20px;
            background: #6c757d;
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
        
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }
        
        .ticket-status {
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 13px;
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
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin: 20px 0;
        }
        
        .info-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .info-label {
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .info-value {
            font-size: 15px;
            color: #2c3e50;
            font-weight: 500;
        }
        
        .priority-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .description-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            line-height: 1.8;
            color: #495057;
        }
        
        .images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .image-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
        }
        
        .image-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e9ecef;
        }
        
        .timeline-item {
            position: relative;
            padding-bottom: 25px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -26px;
            top: 5px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #3498db;
            border: 3px solid white;
            box-shadow: 0 0 0 2px #3498db;
        }
        
        .timeline-content {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }
        
        .timeline-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .timeline-user {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .timeline-date {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .timeline-action {
            font-size: 14px;
            color: #495057;
        }
        
        .timeline-details {
            font-size: 13px;
            color: #6c757d;
            margin-top: 5px;
            font-style: italic;
        }
        
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .no-data {
            text-align: center;
            padding: 30px;
            color: #95a5a6;
        }
        
        .badge-admin {
            background: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 11px;
            margin-left: 5px;
        }
        
        .queue-badge {
            background: #3498db;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            font-size: 14px;
            display: inline-block;
            margin-top: 10px;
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
                <li><a href="ticket_history.php"><i class="fas fa-history"></i> Ticket History</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="header">
                <h1><i class="fas fa-ticket-alt"></i> <?php echo htmlspecialchars($ticket['ticket_number']); ?></h1>
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <div class="content-grid">
                <div>
                    <!-- Ticket Details -->
                    <div class="section">
                        <div class="ticket-header">
                            <div>
                                <h2><?php echo htmlspecialchars($ticket['title']); ?></h2>
                            </div>
                            <span class="ticket-status status-<?php echo str_replace('_', '-', $ticket['status']); ?>">
                                <?php echo strtoupper(str_replace('_', ' ', $ticket['status'])); ?>
                            </span>
                        </div>

                        <div class="ticket-info">
                            <div class="info-item">
                                <div class="info-label">Category</div>
                                <div class="info-value"><?php echo htmlspecialchars($ticket['category_name']); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Priority</div>
                                <div class="info-value">
                                    <span class="priority-badge" style="background: <?php echo $ticket['color_code']; ?>20; color: <?php echo $ticket['color_code']; ?>">
                                        <?php echo htmlspecialchars($ticket['priority_name']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Location</div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($ticket['location']); ?>
                                    <?php if ($ticket['floor_number']): ?>
                                        - <?php echo htmlspecialchars($ticket['floor_number']); ?>
                                    <?php endif; ?>
                                    <?php if ($ticket['room_number']): ?>
                                        - <?php echo htmlspecialchars($ticket['room_number']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Submitted</div>
                                <div class="info-value"><?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></div>
                            </div>
                            <?php if ($ticket['assigned_name']): ?>
                            <div class="info-item">
                                <div class="info-label">Assigned To</div>
                                <div class="info-value"><?php echo htmlspecialchars($ticket['assigned_name']); ?></div>
                            </div>
                            <?php endif; ?>
                            <?php if ($ticket['estimated_completion']): ?>
                            <div class="info-item">
                                <div class="info-label">Estimated Completion</div>
                                <div class="info-value"><?php echo date('M d, Y H:i', strtotime($ticket['estimated_completion'])); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($ticket['status'] == 'open'): 
                            $queue_query = "SELECT COUNT(*) as position FROM maintenance_tickets 
                                          WHERE status = 'open' AND created_at < '{$ticket['created_at']}'";
                            $queue_result = mysqli_fetch_assoc($db->runQuery($queue_query));
                            $queue_position = $queue_result['position'] + 1;
                        ?>
                            <div class="queue-badge">
                                <i class="fas fa-clock"></i> Queue Position: #<?php echo $queue_position; ?>
                                (<?php echo $queue_position - 1; ?> ticket(s) ahead)
                            </div>
                        <?php endif; ?>

                        <h3 style="margin: 20px 0 10px; color: #2c3e50;">Description</h3>
                        <div class="description-box">
                            <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                        </div>

                        <?php if ($ticket['resolution_notes']): ?>
                            <h3 style="margin: 20px 0 10px; color: #2c3e50;">Resolution Notes</h3>
                            <div class="description-box" style="background: #d4edda; border-left: 4px solid #28a745;">
                                <?php echo nl2br(htmlspecialchars($ticket['resolution_notes'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Images -->
                    <?php if (mysqli_num_rows($images) > 0): ?>
                    <div class="section">
                        <h2 class="section-title">
                            <i class="fas fa-images"></i> Attached Images
                        </h2>
                        <div class="images-grid">
                            <?php while ($image = mysqli_fetch_assoc($images)): ?>
                                <div class="image-item" onclick="window.open('../uploads/tickets/<?php echo htmlspecialchars($image['image_path']); ?>', '_blank')">
                                    <img src="../uploads/tickets/<?php echo htmlspecialchars($image['image_path']); ?>" alt="Ticket Image">
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>

                <div>
                    <!-- Activity History -->
                    <div class="section">
                        <h2 class="section-title">
                            <i class="fas fa-history"></i> Activity History
                        </h2>
                        <div class="timeline">
                            <?php if (mysqli_num_rows($history) > 0): ?>
                                <?php while ($activity = mysqli_fetch_assoc($history)): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-content">
                                            <div class="timeline-header">
                                                <span class="timeline-user">
                                                    <?php echo htmlspecialchars($activity['full_name']); ?>
                                                </span>
                                                <span class="timeline-date">
                                                    <?php echo date('M d, H:i', strtotime($activity['created_at'])); ?>
                                                </span>
                                            </div>
                                            <div class="timeline-action">
                                                <?php 
                                                $action = $activity['action_type'];
                                                $icon = '';
                                                switch($action) {
                                                    case 'created':
                                                        $icon = 'fa-plus-circle';
                                                        $text = 'Created ticket';
                                                        break;
                                                    case 'status_changed':
                                                        $icon = 'fa-sync-alt';
                                                        $text = 'Changed status';
                                                        break;
                                                    case 'assigned':
                                                        $icon = 'fa-user-check';
                                                        $text = 'Assigned ticket';
                                                        break;
                                                    case 'priority_changed':
                                                        $icon = 'fa-flag';
                                                        $text = 'Changed priority';
                                                        break;
                                                    case 'commented':
                                                        $icon = 'fa-comment';
                                                        $text = 'Added comment';
                                                        break;
                                                    case 'resolved':
                                                        $icon = 'fa-check-circle';
                                                        $text = 'Resolved ticket';
                                                        break;
                                                    default:
                                                        $icon = 'fa-circle';
                                                        $text = ucfirst(str_replace('_', ' ', $action));
                                                }
                                                ?>
                                                <i class="fas <?php echo $icon; ?>"></i> <?php echo $text; ?>
                                            </div>
                                            <?php if ($activity['old_value'] || $activity['new_value']): ?>
                                                <div class="timeline-details">
                                                    <?php if ($activity['old_value']): ?>
                                                        From: <?php echo htmlspecialchars($activity['old_value']); ?>
                                                    <?php endif; ?>
                                                    <?php if ($activity['new_value']): ?>
                                                        → To: <?php echo htmlspecialchars($activity['new_value']); ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($activity['notes']): ?>
                                                <div class="timeline-details">
                                                    <?php echo htmlspecialchars($activity['notes']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="no-data">
                                    <i class="fas fa-history" style="font-size: 48px; margin-bottom: 10px;"></i>
                                    <p>No activity history</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>