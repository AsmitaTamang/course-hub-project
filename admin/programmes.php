<?php
session_start();
require_once '../includes/db-connect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$conn = getDBConnection();

// Handle programme deletion
if (isset($_GET['delete'])) {
    $programme_id = intval($_GET['delete']);
    
    try {
        // First delete related records to avoid foreign key constraints
        $stmt = $conn->prepare("DELETE FROM ProgrammeModules WHERE ProgrammeID = ?");
        $stmt->execute([$programme_id]);
        
        $stmt = $conn->prepare("DELETE FROM InterestedStudents WHERE ProgrammeID = ?");
        $stmt->execute([$programme_id]);
        
        // Then delete the programme
        $stmt = $conn->prepare("DELETE FROM Programmes WHERE ProgrammeID = ?");
        $stmt->execute([$programme_id]);
        
        $success_message = "Programme deleted successfully!";
    } catch (PDOException $e) {
        $error_message = "Error deleting programme: " . $e->getMessage();
    }
}

// Get all programmes with their levels and leaders
$stmt = $conn->prepare("
    SELECT p.*, l.LevelName, s.Name as LeaderName 
    FROM Programmes p 
    LEFT JOIN Levels l ON p.LevelID = l.LevelID 
    LEFT JOIN Staff s ON p.ProgrammeLeaderID = s.StaffID 
    ORDER BY p.ProgrammeName
");
$stmt->execute();
$programmes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Programmes - Admin Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .page-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 2rem 0;
        }
        
        .add-btn {
            background: #27ae60;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
        }
        
        .add-btn:hover {
            background: #219653;
        }
        
        .programmes-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .programmes-table th,
        .programmes-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        .programmes-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-edit {
            background: #3498db;
            color: white;
            padding: 5px 10px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 0.8rem;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
            padding: 5px 10px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 0.8rem;
        }
        
        .btn-edit:hover {
            background: #2980b9;
        }
        
        .btn-delete:hover {
            background: #c0392b;
        }
        
        .level-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .level-undergrad {
            background: #e8f4fd;
            color: #3498db;
        }
        
        .level-postgrad {
            background: #f0e8fd;
            color: #9b59b6;
        }
        
        .no-data {
            text-align: center;
            padding: 2rem;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <nav class="admin-nav">
                <h1>Manage Programmes</h1>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="programmes.php" style="background: #34495e;">Manage Programmes</a></li>
                    <li><a href="registrations.php">View Registrations</a></li>
                    <li><a href="logout.php" class="logout-btn">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="welcome-message">
            <h2>Programme Management</h2>
            <p>View, edit, and delete academic programmes.</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="page-actions">
            <h3>All Programmes (<?php echo count($programmes); ?>)</h3>
            <a href="add-programme.php" class="add-btn">+ Add New Programme</a>
        </div>

        <div class="recent-registrations">
            <?php if (count($programmes) > 0): ?>
                <table class="programmes-table">
                    <thead>
                        <tr>
                            <th>Programme Name</th>
                            <th>Level</th>
                            <th>Programme Leader</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($programmes as $programme): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($programme['ProgrammeName']); ?></strong></td>
                                <td>
                                    <span class="level-badge <?php echo $programme['LevelID'] == 1 ? 'level-undergrad' : 'level-postgrad'; ?>">
                                        <?php echo htmlspecialchars($programme['LevelName']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($programme['LeaderName']); ?></td>
                                <td><?php echo substr(htmlspecialchars($programme['Description']), 0, 100) . '...'; ?></td>
                                <td class="action-buttons">
                                    <a href="edit-programme.php?id=<?php echo $programme['ProgrammeID']; ?>" class="btn-edit">Edit</a>
                                    <a href="programmes.php?delete=<?php echo $programme['ProgrammeID']; ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this programme? This will also delete all student registrations for this programme.')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="no-data">No programmes found. <a href="add-programme.php">Add your first programme</a>.</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>