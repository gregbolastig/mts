<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();
$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get ticket details
$ticket_query = "SELECT mt.*, tc.category_name, pl.priority_name, pl.color_code,
                 u.full_name as requester_name, u.employee_id, u.email, u.phone, u.department
                 FROM maintenance_tickets mt
                 LEFT JOIN ticket_categories tc ON mt.category_id = tc.category_id
                 LEFT JOIN priority_levels pl ON mt.priority_id = pl.priority_id
                 LEFT JOIN users u ON mt.user_id = u.user_id
                 WHERE mt.ticket_id = $ticket_id";
$ticket_result = $db->runQuery($ticket_query);
$ticket = mysqli_fetch_assoc($ticket_result);

if (!$ticket) {
    header("Location: all_tickets.php");
    exit();
}

// Get ticket images
$images_query = "SELECT * FROM ticket_images WHERE ticket_id = $ticket_id ORDER BY uploaded_at";
$images = $db->runQuery($images_query);

// Get ticket history
$history_query = "SELECT th.*, u.full_name as changed_by_name
                  FROM ticket_history th
                  LEFT JOIN users u ON th.changed_by = u.user_id
                  WHERE th.ticket_id = $ticket_id
                  ORDER BY th.created_at DESC";
$history = $db->runQuery($history_query);

// Get queue position if open
$queue_position = 0;
if ($ticket['status'] == 'open') {
    $queue_query = "SELECT COUNT(*) as position FROM maintenance_tickets 
                   WHERE status = 'open' AND created_at < '{$ticket['created_at']}'";
    $queue_result = mysqli_fetch_assoc($db->runQuery($queue_query));
    $queue_position = $queue_result['position'] + 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Ticket - Admin</title>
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
        .header { background: white; padding: 20px 30px; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header h1 { color: #2c3e50; font-size: 28px; }
        .back-btn { padding: 10px 20px; background: #95a5a6; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; display: inline-block; margin-bottom: 20px; }
        .ticket-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .section { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .section-title { font-size: 20px; color: #2c3e50; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #ecf0f1; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .info-item { margin-bottom: 15px; }
        .info-label { font-size: 12px; color: #7f8c8d; text-transform: uppercase; margin-bottom: 5px; font-weight: 600; }
        .info-value { font-size: 15px; color: #2c3e50; font-weight: 500; }
        .status-badge { display: inline-block; padding: 6px 15px; border-radius: 20px; font-size: 13px; font-weight: 600; }
        .status-open { background: #fff3cd; color: #856404; }
        .status-in-progress { background: #cce5ff; color: #004085; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #d6d8db; color: #1b1e21; }
        .priority-badge { display: inline-block; padding: 6px 15px; border-radius: 20px; font-size: 13px; font-weight: 600; }
        .description-box { background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #3498db; line-height: 1.6; }
        .images-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; margin-top: 15px; }
        .image-item { position: relative; overflow: hidden; border-radius: 8px; height: 150px; }
        .image-item img { width: 100%; height: 100%; object-fit: cover; cursor: pointer; transition: transform 0.3s; }
        .image-item img:hover { transform: scale(1.1); }
        .queue-alert { background: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107; margin-bottom: 20px; }
        .history-item { padding: 15px; border-left: 3px solid #3498db; margin-bottom: 15px; background: #f8f9fa; border-radius: 5px; }
        .history-item .time { font-size: 12px; color: #7f8c8d; margin-bottom: 5px; }
        .history-item .action { font-weight: 600; color: #2c3e50; margin-bottom: 5px; }
        .history-item .details { font-size: 14px; color: #495057; }
        .no-data { text-align: center; padding: 30px; color: #95a5a6; }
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
            <a href="all_tickets.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Tickets</a>
            
            <div class="header">
                <h1>Ticket Details - <?php echo htmlspecialchars($ticket['ticket_number']); ?></h1>
            </div>

            <?php if ($queue_position > 0): ?>
                <div class="queue-alert">
                    <strong><i class="fas fa-clock"></i> Queue Position: #<?php echo $queue_position; ?></strong> - 
                    There are <?php echo $queue_position - 1; ?> ticket(s) ahead of this request
                </div>
            <?php endif; ?>

            <div class="ticket-grid">
                <div>
                    <div class="section">
                        <h2 class="section-title">Ticket Information</h2>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label">Reference Number</div>
                                <div class="info-value" style="font-size: 18px; font-weight: bold; color: #e74c3c;">
                                    <?php echo htmlspecialchars($ticket['ticket_number']); ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Status</div>
                                <div class="info-value">
                                    <span class="status-badge status-<?php echo str_replace('_', '-', $ticket['status']); ?>">
                                        <?php echo strtoupper(str_replace('_', ' ', $ticket['status'])); ?>
                                    </span>
                                </div>
                            </div>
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
                                <div class="info-value"><?php echo htmlspecialchars($ticket['location'] ?: 'Not specified'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Floor / Room</div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($ticket['floor_number'] ?: 'N/A'); ?> / 
                                    <?php echo htmlspecialchars($ticket['room_number'] ?: 'N/A'); ?>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Submitted</div>
                                <div class="info-value"><?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></div>
                            </div>
                            <?php if ($ticket['resolved_at']): ?>
                                <div class="info-item">
                                    <div class="info-label">Resolved</div>
                                    <div class="info-value"><?php echo date('M d, Y H:i', strtotime($ticket['resolved_at'])); ?></div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="margin-top: 25px;">
                            <div class="info-label">Title</div>
                            <div class="info-value" style="font-size: 18px; margin-bottom: 15px;">
                                <?php echo htmlspecialchars($ticket['title']); ?>
                            </div>
                            
                            <div class="info-label">Description</div>
                            <div class="description-box">
                                <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                            </div>
                        </div>

                        <?php if ($ticket['resolution_notes']): ?>
                            <div style="margin-top: 25px;">
                                <div class="info-label">Resolution Notes</div>
                                <div class="description-box" style="border-left-color: #27ae60;">
                                    <?php echo nl2br(htmlspecialchars($ticket['resolution_notes'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (mysqli_num_rows($images) > 0): ?>
                            <div style="margin-top: 25px;">
                                <div class="info-label">Attached Images</div>
                                <div class="images-grid">
                                    <?php while ($image = mysqli_fetch_assoc($images)): ?>
                                        <div class="image-item">
                                            <img src="../uploads/tickets/<?php echo htmlspecialchars($image['image_path']); ?>" 
                                                 alt="Ticket Image"
                                                 onclick="window.open(this.src, '_blank')">
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <div class="section">
                        <h2 class="section-title">Requester Information</h2>
                        <div class="info-item">
                            <div class="info-label">Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['requester_name']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Employee ID</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['employee_id']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Department</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['department'] ?: 'Not specified'); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['email']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Phone</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['phone'] ?: 'Not provided'); ?></div>
                        </div>
                    </div>

                    <div class="section">
                        <h2 class="section-title">Activity History</h2>
                        <?php if (mysqli_num_rows($history) > 0): ?>
                            <?php while ($h = mysqli_fetch_assoc($history)): ?>
                                <div class="history-item">
                                    <div class="time">
                                        <i class="fas fa-clock"></i> 
                                        <?php echo date('M d, Y H:i', strtotime($h['created_at'])); ?>
                                    </div>
                                    <div class="action">
                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $h['action_type']))); ?>
                                    </div>
                                    <div class="details">
                                        By: <?php echo htmlspecialchars($h['changed_by_name']); ?><br>
                                        <?php if ($h['new_value']): ?>
                                            New Value: <strong><?php echo htmlspecialchars($h['new_value']); ?></strong><br>
                                        <?php endif; ?>
                                        <?php if ($h['notes']): ?>
                                            Notes: <?php echo htmlspecialchars($h['notes']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="no-data">
                                <i class="fas fa-history"></i>
                                <p>No activity history yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>