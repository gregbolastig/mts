<?php
session_start();
require_once('../dbcontroller.php');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employee') {
    header("Location: ../index.php");
    exit();
}

$db = new DBController();
$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get categories
$categories_query = "SELECT * FROM ticket_categories WHERE is_active = 1 ORDER BY category_name";
$categories = $db->runQuery($categories_query);

// Get priority levels
$priorities_query = "SELECT * FROM priority_levels ORDER BY priority_level";
$priorities = $db->runQuery($priorities_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    $title = $db->escapeString($_POST['title']);
    $category_id = (int)$_POST['category_id'];
    $priority_id = (int)$_POST['priority_id'];
    $description = $db->escapeString($_POST['description']);
    $location = $db->escapeString($_POST['location']);
    $floor_number = $db->escapeString($_POST['floor_number']);
    $room_number = $db->escapeString($_POST['room_number']);
    
    // Generate ticket number
    $ticket_number = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    
    // Insert ticket
    $insert_query = "INSERT INTO maintenance_tickets 
                    (ticket_number, user_id, category_id, priority_id, title, description, location, floor_number, room_number, status) 
                    VALUES 
                    ('$ticket_number', $user_id, $category_id, $priority_id, '$title', '$description', '$location', '$floor_number', '$room_number', 'open')";
    
    $ticket_id = $db->insertQuery($insert_query);
    
    // Debug: Check for SQL errors
    if (!$ticket_id) {
        $error = "Database Error: " . mysqli_error($db->conn);
    }
    
    if ($ticket_id) {
        // Handle image upload
        if (isset($_FILES['ticket_image']) && $_FILES['ticket_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/tickets/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['ticket_image']['name'], PATHINFO_EXTENSION);
            $new_filename = 'ticket_' . $ticket_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['ticket_image']['tmp_name'], $upload_path)) {
                $image_query = "INSERT INTO ticket_images (ticket_id, image_path, is_before_image) 
                               VALUES ($ticket_id, '$new_filename', 1)";
                $db->runQuery($image_query);
            }
        }
        
        // Add to history
        $history_query = "INSERT INTO ticket_history (ticket_id, changed_by, action_type, new_value) 
                         VALUES ($ticket_id, $user_id, 'created', 'Ticket created')";
        $db->runQuery($history_query);
        
        $success = "Ticket filed successfully! Reference Number: <strong>$ticket_number</strong>";
    } else {
        $error = "Failed to submit ticket. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File New Ticket - Maintenance System</title>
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
        
        .form-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group label .required {
            color: #e74c3c;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .image-upload {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .image-upload:hover {
            border-color: #3498db;
            background: #f8f9fa;
        }
        
        .image-upload i {
            font-size: 48px;
            color: #95a5a6;
            margin-bottom: 15px;
        }
        
        .image-upload input[type="file"] {
            display: none;
        }
        
        .image-preview {
            margin-top: 15px;
            text-align: center;
        }
        
        .image-preview img {
            max-width: 300px;
            max-height: 300px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .camera-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            justify-content: center;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-camera {
            background: #17a2b8;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ecf0f1;
        }
        
        video {
            max-width: 100%;
            border-radius: 8px;
            margin-top: 15px;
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
                <li><a href="file_ticket.php" class="active"><i class="fas fa-plus-circle"></i> File New Ticket</a></li>
                <li><a href="ticket_history.php"><i class="fas fa-history"></i> Ticket History</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="header">
                <h1>File New Maintenance Ticket</h1>
            </div>

            <div class="form-section">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        <br><br>
                        <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label>Title <span class="required">*</span></label>
                            <input type="text" name="title" required placeholder="Brief description of the issue">
                        </div>

                        <div class="form-group">
                            <label>Category <span class="required">*</span></label>
                            <select name="category_id" required>
                                <option value="">Select Category</option>
                                <?php 
                                mysqli_data_seek($categories, 0); // Reset pointer
                                while ($category = mysqli_fetch_assoc($categories)): 
                                ?>
                                    <option value="<?php echo $category['category_id']; ?>">
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Priority Level <span class="required">*</span></label>
                            <select name="priority_id" required>
                                <option value="">Select Priority</option>
                                <?php while ($priority = mysqli_fetch_assoc($priorities)): ?>
                                    <option value="<?php echo $priority['priority_id']; ?>" 
                                            <?php echo $priority['priority_level'] == 3 ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($priority['priority_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Location <span class="required">*</span></label>
                            <input type="text" name="location" required placeholder="e.g., Building A">
                        </div>

                        <div class="form-group">
                            <label>Floor Number</label>
                            <input type="text" name="floor_number" placeholder="e.g., 2nd Floor">
                        </div>

                        <div class="form-group">
                            <label>Room Number</label>
                            <input type="text" name="room_number" placeholder="e.g., Room 201">
                        </div>

                        <div class="form-group full-width">
                            <label>Detailed Description <span class="required">*</span></label>
                            <textarea name="description" required placeholder="Please provide detailed information about the maintenance issue..."></textarea>
                        </div>

                        <div class="form-group full-width">
                            <label>Upload Image (Optional)</label>
                            <div class="image-upload" onclick="document.getElementById('imageInput').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload an image or use camera</p>
                                <input type="file" id="imageInput" name="ticket_image" accept="image/*" onchange="previewImage(this)">
                            </div>
                            <div class="camera-buttons">
                                <button type="button" class="btn btn-camera" onclick="openCamera()">
                                    <i class="fas fa-camera"></i> Use Camera
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="document.getElementById('imageInput').click()">
                                    <i class="fas fa-folder-open"></i> Choose File
                                </button>
                            </div>
                            <div id="imagePreview" class="image-preview"></div>
                            <video id="cameraVideo" style="display:none;" autoplay></video>
                            <canvas id="canvas" style="display:none;"></canvas>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="submit_ticket" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Submit Ticket
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        let stream = null;

        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        async function openCamera() {
            const video = document.getElementById('cameraVideo');
            const preview = document.getElementById('imagePreview');
            
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
                video.style.display = 'block';
                preview.innerHTML = '<button type="button" class="btn btn-primary" onclick="captureImage()"><i class="fas fa-camera"></i> Capture Photo</button>';
            } catch (err) {
                alert('Error accessing camera: ' + err.message);
            }
        }

        function captureImage() {
            const video = document.getElementById('cameraVideo');
            const canvas = document.getElementById('canvas');
            const preview = document.getElementById('imagePreview');
            
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            
            canvas.toBlob(function(blob) {
                const file = new File([blob], "camera-capture.jpg", { type: "image/jpeg" });
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                document.getElementById('imageInput').files = dataTransfer.files;
                
                preview.innerHTML = '<img src="' + canvas.toDataURL() + '" alt="Captured">';
                video.style.display = 'none';
                
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
            }, 'image/jpeg');
        }
    </script>
</body>
</html>