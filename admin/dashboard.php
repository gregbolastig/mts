<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();

// Get tickets by priority
$tickets_query = "SELECT mt.*, tc.category_name, pl.priority_name, pl.color_code, pl.priority_level,
                  u.full_name as requester_name, u.employee_id, u.department
                  FROM maintenance_tickets mt
                  LEFT JOIN ticket_categories tc ON mt.category_id = tc.category_id
                  LEFT JOIN priority_levels pl ON mt.priority_id = pl.priority_id
                  LEFT JOIN users u ON mt.user_id = u.user_id
                  WHERE mt.status IN ('open', 'in_progress')
                  ORDER BY pl.priority_level ASC, mt.created_at ASC";
$tickets = $db->runQuery($tickets_query);

// Get statistics
$stats = [];
$stats['total_tickets'] = $db->numRows("SELECT * FROM maintenance_tickets");
$stats['open_tickets'] = $db->numRows("SELECT * FROM maintenance_tickets WHERE status = 'open'");
$stats['in_progress'] = $db->numRows("SELECT * FROM maintenance_tickets WHERE status = 'in_progress'");
$stats['resolved_today'] = $db->numRows("SELECT * FROM maintenance_tickets WHERE status = 'resolved' AND DATE(resolved_at) = CURDATE()");

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $new_status = $db->escapeString($_POST['status']);
    $notes = $db->escapeString($_POST['notes']);
    
    $update_query = "UPDATE maintenance_tickets SET status = '$new_status'";
    if ($new_status == 'resolved') {
        $update_query .= ", resolved_at = NOW(), resolution_notes = '$notes'";
    }
    $update_query .= " WHERE ticket_id = $ticket_id";
    
    if ($db->runQuery($update_query)) {
        // Add to history
        $history = "INSERT INTO ticket_history (ticket_id, changed_by, action_type, new_value, notes) 
                   VALUES ($ticket_id, {$_SESSION['user_id']}, 'status_change', '$new_status', '$notes')";
        $db->runQuery($history);
        
        header("Location: dashboard.php?success=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Maintenance System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
        }
        
        .container { display: flex; min-height: 100vh; }
        
        .sidebar {
            width: 260px;
            background: #1e272e;
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid #2d3436;
        }
        
        .sidebar-header h2 { font-size: 20px; margin-bottom: 5px; }
        .sidebar-header p { font-size: 14px; color: #95a5a6; }
        
        .sidebar-menu { list-style: none; padding: 20px 0; }
        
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
            background: #2d3436;
            border-left: 4px solid #e74c3c;
        }
        
        .sidebar-menu li a i { margin-right: 10px; width: 20px; }
        
        .main-content { margin-left: 260px; flex: 1; padding: 30px; }
        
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
        
        .header h1 { color: #2c3e50; font-size: 28px; }
        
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
        
        .stat-card.red { border-left: 4px solid #e74c3c; }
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
        
        .section-header h2 { color: #2c3e50; font-size: 22px; }
        
        .ticket-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .ticket-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #dee2e6;
        }
        
        .ticket-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .ticket-table tr:hover {
            background: #f8f9fa;
        }
        
        .priority-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-badge {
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
        
        .btn-action {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-right: 5px;
        }
        
        .btn-view {
            background: #3498db;
            color: white;
        }
        
        .btn-update {
            background: #27ae60;
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        
        .modal.active { display: flex; }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-header h2 {
            color: #2c3e50;
            font-size: 22px;
        }
        
        .close-modal {
            font-size: 28px;
            cursor: pointer;
            color: #95a5a6;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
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
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        
        .ticket-ref {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .queue-position {
            font-size: 12px;
            color: #7f8c8d;
            font-style: italic;
        }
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
                <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="all_tickets.php"><i class="fas fa-list"></i> All Tickets</a></li>
                <li><a href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
                <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="header">
                <h1>Admin Dashboard</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert-success">
                    <i class="fas fa-check-circle"></i> Ticket status updated successfully!
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card red">
                    <h3>Total Tickets</h3>
                    <div class="number"><?php echo $stats['total_tickets']; ?></div>
                </div>
                <div class="stat-card orange">
                    <h3>Open Tickets</h3>
                    <div class="number"><?php echo $stats['open_tickets']; ?></div>
                </div>
                <div class="stat-card blue">
                    <h3>In Progress</h3>
                    <div class="number"><?php echo $stats['in_progress']; ?></div>
                </div>
                <div class="stat-card green">
                    <h3>Resolved Today</h3>
                    <div class="number"><?php echo $stats['resolved_today']; ?></div>
                </div>
            </div>

            <div class="section">
                <div class="section-header">
                    <h2>Active Tickets (Priority Order)</h2>
                </div>

                <?php if (mysqli_num_rows($tickets) > 0): ?>
                    <table class="ticket-table">
                        <thead>
                            <tr>
                                <th>Ref #</th>
                                <th>Queue</th>
                                <th>Employee</th>
                                <th>Category</th>
                                <th>Title</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $position = 1;
                            while ($ticket = mysqli_fetch_assoc($tickets)): 
                            ?>
                                <tr>
                                    <td>
                                        <span class="ticket-ref"><?php echo htmlspecialchars($ticket['ticket_number']); ?></span>
                                    </td>
                                    <td>
                                        <span class="queue-position">#<?php echo $position++; ?></span>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($ticket['requester_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($ticket['employee_id']); ?></small>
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
                                        <button class="btn-action btn-view" onclick="viewTicket(<?php echo $ticket['ticket_id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn-action btn-update" onclick="updateStatus(<?php echo $ticket['ticket_id']; ?>, '<?php echo htmlspecialchars($ticket['ticket_number']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-tickets">
                        <i class="fas fa-inbox"></i>
                        <h3>No Active Tickets</h3>
                        <p>All tickets have been resolved!</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Update Status Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Ticket Status</h2>
                <span class="close-modal" onclick="document.getElementById('statusModal').classList.remove('active')">&times;</span>
            </div>
            <form method="POST" id="statusForm">
                <input type="hidden" name="ticket_id" id="modal_ticket_id">
                <div class="form-group">
                    <label>Ticket Reference</label>
                    <input type="text" id="modal_ticket_ref" readonly style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; background: #f8f9fa;">
                </div>
                <div class="form-group">
                    <label>New Status</label>
                    <select name="status" required>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" placeholder="Add notes about this status change..."></textarea>
                </div>
                <button type="submit" name="update_status" class="btn-submit">
                    <i class="fas fa-check"></i> Update Status
                </button>
            </form>
        </div>
    </div>

    <script>
        function updateStatus(ticketId, ticketRef) {
            document.getElementById('modal_ticket_id').value = ticketId;
            document.getElementById('modal_ticket_ref').value = ticketRef;
            document.getElementById('statusModal').classList.add('active');
        }

        function viewTicket(ticketId) {
            window.location.href = 'view_ticket.php?id=' + ticketId;
        }

        window.onclick = function(event) {
            const modal = document.getElementById('statusModal');
            if (event.target == modal) {
                modal.classList.remove('active');
            }
        }
    </script>
</body>
</html>