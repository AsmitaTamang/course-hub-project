<?php
session_start();
require_once __DIR__ . '/../includes/db-connect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}


$conn = getDBConnection();

// Handle programme deletion
if (isset($_GET['delete'])) {
    $programme_id = intval($_GET['delete']);
    if ($programme_id > 0) {
        try {
            // First delete related records
            $stmt = $conn->prepare("DELETE FROM InterestedStudents WHERE ProgrammeID = ?");
            $stmt->execute([$programme_id]);
            
            $stmt = $conn->prepare("DELETE FROM ProgrammeModules WHERE ProgrammeID = ?");
            $stmt->execute([$programme_id]);
            
            // Then delete the programme
            $stmt = $conn->prepare("DELETE FROM Programmes WHERE ProgrammeID = ?");
            $stmt->execute([$programme_id]);
            
            $success_message = "Programme deleted successfully!";
        } catch (PDOException $e) {
            $error_message = "Error deleting programme: " . $e->getMessage();
        }
    }
}

// Check if we're searching
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$search_active = !empty($search);

// Build SQL query for programmes
$sql = "
    SELECT p.*, l.LevelName, s.Name as LeaderName 
    FROM Programmes p 
    LEFT JOIN Levels l ON p.LevelID = l.LevelID 
    LEFT JOIN Staff s ON p.ProgrammeLeaderID = s.StaffID 
";

$params = [];

// Add search condition
if ($search_active) {
    $sql .= " WHERE (p.ProgrammeName LIKE ? OR p.Description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

// Add ordering
$sql .= " ORDER BY p.ProgrammeName";

// Prepare and execute query
$stmt = $conn->prepare($sql);
$stmt->execute($params);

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
        .admin-header {
            background: #2c3e50;
            color: white;
            padding: 1rem 0;
        }
        
        .admin-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-nav h1 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .admin-nav ul {
            display: flex;
            list-style: none;
            gap: 1rem;
        }
        
        .admin-nav a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
        }
        
        .admin-nav a:hover {
            background: #34495e;
        }
        
        .logout-btn {
            background: #e74c3c;
        }
        
        .logout-btn:hover {
            background: #c0392b;
        }
        
        .welcome-message {
            background: #e8f4fd;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 2rem 0;
        }
        
        .add-programme-btn {
            background: #27ae60;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin: 1rem 0;
        }
        
        .add-programme-btn:hover {
            background: #219653;
        }
        
        .programmes-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        
        .btn-edit:hover {
            background: #2980b9;
        }
        
        .btn-delete:hover {
            background: #c0392b;
        }
        
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .no-image {
            color: #7f8c8d;
            font-style: italic;
        }
        
        .programme-image-small {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
            border: 2px solid #e9ecef;
        }
        
        .search-box {
            margin-bottom: 1.5rem;
        }
        
        .search-form {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            max-width: 400px;
        }
        
        .search-form input {
            flex: 1;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .search-form button {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .search-form button:hover {
            background: #2980b9;
        }
        
        .clear-search {
            color: #e74c3c;
            text-decoration: none;
            padding: 8px 12px;
            border: 1px solid #e74c3c;
            border-radius: 4px;
        }
        
        .clear-search:hover {
            background: #e74c3c;
            color: white;
        }
        
        .search-results-info {
            background: #e8f4fd;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border-left: 4px solid #3498db;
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
                    <li><a href="programmes.php" style="background: #34495e;">Programmes</a></li>
                    <li><a href="registrations.php">Registrations</a></li>
                    <li><a href="logout.php" class="logout-btn">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="welcome-message">
            <h2>Manage Programmes</h2>
            <p>Add, edit, or delete undergraduate and postgraduate programmes.</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="search-box">
            <form method="GET" action="programmes.php" class="search-form">
                <input type="text" name="search" placeholder="Search programmes by name or description..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">Search</button>
                <?php if ($search_active): ?>
                    <a href="programmes.php" class="clear-search">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($search_active): ?>
            <div class="search-results-info">
                <p>Found <?php echo count($programmes); ?> programme(s) matching "<?php echo htmlspecialchars($search); ?>"</p>
            </div>
        <?php endif; ?>

        <a href="add-programme.php" class="add-programme-btn">➕ Add New Programme</a>

        <div class="recent-registrations">
            <?php if (count($programmes) > 0): ?>
                <table class="programmes-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Programme Name</th>
                            <th>Level</th>
                            <th>Programme Leader</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($programmes as $programme): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($programme['ImageURL'])): ?>
                                        <img src="<?php echo htmlspecialchars($programme['ImageURL']); ?>" 
                                             alt="<?php echo htmlspecialchars($programme['ProgrammeName']); ?>" 
                                             class="programme-image-small">
                                    <?php else: ?>
                                        <span class="no-image">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($programme['ProgrammeName']); ?></td>
                                <td><?php echo htmlspecialchars($programme['LevelName']); ?></td>
                                <td><?php echo htmlspecialchars($programme['LeaderName']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit-programme.php?id=<?php echo $programme['ProgrammeID']; ?>" class="btn-edit">Edit</a>
                                        <a href="programmes.php?delete=<?php echo $programme['ProgrammeID']; ?>" 
                                           class="btn-delete" 
                                           onclick="return confirm('Are you sure you want to delete this programme? This action cannot be undone.')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>
                    <?php if ($search_active): ?>
                        No programmes found matching "<?php echo htmlspecialchars($search); ?>". 
                        <a href="programmes.php">View all programmes</a>
                    <?php else: ?>
                        No programmes found. <a href="add-programme.php">Add your first programme</a>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>