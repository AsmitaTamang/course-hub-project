<?php
session_start();
require_once __DIR__ . '/../includes/db-connect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$conn = getDBConnection();

// Get statistics for dashboard
$stmt = $conn->query("SELECT COUNT(*) as total FROM Programmes");
$total_programmes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM InterestedStudents");
$total_registrations = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM Modules");
$total_modules = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get recent registrations WITH programme images
$stmt = $conn->query("
    SELECT i.*, p.ProgrammeName, p.ImageURL 
    FROM InterestedStudents i 
    JOIN Programmes p ON i.ProgrammeID = p.ProgrammeID 
    ORDER BY i.RegisteredAt DESC 
    LIMIT 5
");
$recent_registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - University Course Hub</title>
    <link rel="stylesheet" href="/course-hub-project/css/style.css">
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
        
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 1.1rem;
        }
        
        .recent-registrations {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }
        
        .registrations-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .registrations-table th,
        .registrations-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        .registrations-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .welcome-message {
            background: #e8f4fd;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 2rem 0;
        }
        
        .programme-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
            border: 2px solid #e9ecef;
        }
        
        .no-image {
            width: 50px;
            height: 50px;
            background: #f8f9fa;
            border-radius: 4px;
            border: 2px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 0.7rem;
            text-align: center;
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <nav class="admin-nav">
                <h1>Admin Dashboard</h1>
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
        <div class="welcome-message">
            <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h2>
            <p>Here's what's happening with your course hub today.</p>
        </div>

        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_programmes; ?></div>
                <div class="stat-label">Total Programmes</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_modules; ?></div>
                <div class="stat-label">Total Modules</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_registrations; ?></div>
                <div class="stat-label">Student Registrations</div>
            </div>
        </div>

        <div class="recent-registrations">
            <h2>Recent Student Registrations</h2>
            <?php if (count($recent_registrations) > 0): ?>
                <table class="registrations-table">
                    <thead>
                        <tr>
                            <th>Programme Image</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Programme</th>
                            <th>Registered At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_registrations as $registration): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($registration['ImageURL'])): ?>
                                        <img src="<?php echo htmlspecialchars($registration['ImageURL']); ?>" 
                                             alt="<?php echo htmlspecialchars($registration['ProgrammeName']); ?>" 
                                             class="programme-image">
                                    <?php else: ?>
                                        <div class="no-image">
                                            No Image
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($registration['StudentName']); ?></td>
                                <td><?php echo htmlspecialchars($registration['Email']); ?></td>
                                <td><?php echo htmlspecialchars($registration['ProgrammeName']); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($registration['RegisteredAt'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No student registrations yet.</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>