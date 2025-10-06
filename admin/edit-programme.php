<?php
session_start();
require_once __DIR__ . '/../includes/db-connect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$conn = getDBConnection();

// Get programme ID from URL
$programme_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($programme_id <= 0) {
    header("Location: programmes.php");
    exit;
}

// Get levels and staff for dropdowns
$levels = $conn->query("SELECT * FROM Levels")->fetchAll(PDO::FETCH_ASSOC);
$staff = $conn->query("SELECT * FROM Staff")->fetchAll(PDO::FETCH_ASSOC);

// Get current programme data
$stmt = $conn->prepare("SELECT * FROM Programmes WHERE ProgrammeID = ?");
$stmt->execute([$programme_id]);
$programme = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$programme) {
    header("Location: programmes.php");
    exit;
}

$success_message = "";
$error_message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $programme_name = trim($_POST['programme_name']);
    $level_id = intval($_POST['level_id']);
    $leader_id = intval($_POST['leader_id']);
    $description = trim($_POST['description']);
    $image_url = trim($_POST['image_url']);
    
    if (empty($programme_name) || empty($description) || $level_id <= 0 || $leader_id <= 0) {
        $error_message = "Please fill in all required fields.";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE Programmes SET ProgrammeName = ?, LevelID = ?, ProgrammeLeaderID = ?, Description = ?, ImageURL = ? WHERE ProgrammeID = ?");
            $stmt->execute([$programme_name, $level_id, $leader_id, $description, $image_url, $programme_id]);
            
            $success_message = "Programme updated successfully!";
            
            // Refresh programme data
            $stmt = $conn->prepare("SELECT * FROM Programmes WHERE ProgrammeID = ?");
            $stmt->execute([$programme_id]);
            $programme = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            $error_message = "Error updating programme: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Programme - Admin Dashboard</title>
    <link rel="stylesheet" href="/course-hub-project/css/style.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-card {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group textarea {
            height: 120px;
            resize: vertical;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }
        
        .btn-cancel {
            background: #95a5a6;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
        }
        
        .btn-cancel:hover {
            background: #7f8c8d;
        }
        
        .programme-info {
            background: #e8f4fd;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
        }
        
        .image-preview {
            margin-top: 0.5rem;
            text-align: center;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 5px;
            border: 2px solid #e9ecef;
        }
        
        .current-image {
            margin-top: 0.5rem;
        }
        
        .current-image img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 5px;
            border: 2px solid #e9ecef;
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <nav class="admin-nav">
                <h1>Edit Programme</h1>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="programmes.php">Manage Programmes</a></li>
                    <li><a href="registrations.php">View Registrations</a></li>
                    <li><a href="logout.php" class="logout-btn">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="form-container">
            <div class="welcome-message">
                <h2>Edit Programme</h2>
                <p>Update the programme information below.</p>
            </div>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div class="programme-info">
                <strong>Programme ID:</strong> <?php echo $programme['ProgrammeID']; ?> | 
                <strong>Currently Editing:</strong> <?php echo htmlspecialchars($programme['ProgrammeName']); ?>
            </div>

            <div class="form-card">
                <form method="POST" action="edit-programme.php?id=<?php echo $programme_id; ?>">
                    <div class="form-group">
                        <label for="programme_name">Programme Name *</label>
                        <input type="text" id="programme_name" name="programme_name" 
                               value="<?php echo htmlspecialchars($programme['ProgrammeName']); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="level_id">Level *</label>
                        <select id="level_id" name="level_id" required>
                            <option value="">Select Level</option>
                            <?php foreach($levels as $level): ?>
                                <option value="<?php echo $level['LevelID']; ?>" 
                                    <?php echo $level['LevelID'] == $programme['LevelID'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($level['LevelName']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="leader_id">Programme Leader *</label>
                        <select id="leader_id" name="leader_id" required>
                            <option value="">Select Programme Leader</option>
                            <?php foreach($staff as $staff_member): ?>
                                <option value="<?php echo $staff_member['StaffID']; ?>" 
                                    <?php echo $staff_member['StaffID'] == $programme['ProgrammeLeaderID'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($staff_member['Name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="image_url">Image URL</label>
                        <input type="url" id="image_url" name="image_url" 
                               value="<?php echo htmlspecialchars($programme['ImageURL']); ?>" 
                               placeholder="https://example.com/image.jpg"
                               onchange="previewImage(this.value)">
                        <small>Optional: Add a programme image URL. You can use <a href="https://unsplash.com" target="_blank">Unsplash</a> for free images.</small>
                        
                        <?php if (!empty($programme['ImageURL'])): ?>
                            <div class="current-image">
                                <strong>Current Image:</strong>
                                <img src="<?php echo htmlspecialchars($programme['ImageURL']); ?>" alt="Current programme image">
                            </div>
                        <?php endif; ?>
                        
                        <div class="image-preview">
                            <img id="image_preview" src="" alt="Image preview" style="display: none;">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" required><?php echo htmlspecialchars($programme['Description']); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <a href="programmes.php" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn">Update Programme</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        function previewImage(url) {
            const preview = document.getElementById('image_preview');
            if (url) {
                preview.src = url;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
        }
        
        // Preview image when page loads if there's already a URL
        document.addEventListener('DOMContentLoaded', function() {
            const imageUrl = document.getElementById('image_url').value;
            if (imageUrl) {
                previewImage(imageUrl);
            }
        });
    </script>
</body>
</html>