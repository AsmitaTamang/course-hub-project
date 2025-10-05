<?php
require_once 'includes/db-connect.php';
require_once 'includes/header.php';

$conn = getDBConnection();

// Check if we're filtering by level
$level_filter = isset($_GET['level']) ? $_GET['level'] : '';

// Build the SQL query
if ($level_filter && in_array($level_filter, ['1', '2'])) {
    $stmt = $conn->prepare("
        SELECT p.*, l.LevelName, s.Name as LeaderName 
        FROM Programmes p 
        LEFT JOIN Levels l ON p.LevelID = l.LevelID 
        LEFT JOIN Staff s ON p.ProgrammeLeaderID = s.StaffID 
        WHERE p.LevelID = ?
        ORDER BY p.ProgrammeName
    ");
    $stmt->execute([$level_filter]);
} else {
    $stmt = $conn->prepare("
        SELECT p.*, l.LevelName, s.Name as LeaderName 
        FROM Programmes p 
        LEFT JOIN Levels l ON p.LevelID = l.LevelID 
        LEFT JOIN Staff s ON p.ProgrammeLeaderID = s.StaffID 
        ORDER BY l.LevelID, p.ProgrammeName
    ");
    $stmt->execute();
}

$programmes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="page-header">
    <h1>All Programmes</h1>
    <p>Browse our undergraduate and postgraduate courses</p>
</section>

<section class="filters">
    <div class="filter-buttons">
        <a href="programmes.php" class="btn-filter <?php echo empty($level_filter) ? 'active' : ''; ?>">All Programmes</a>
        <a href="programmes.php?level=1" class="btn-filter <?php echo $level_filter == '1' ? 'active' : ''; ?>">Undergraduate</a>
        <a href="programmes.php?level=2" class="btn-filter <?php echo $level_filter == '2' ? 'active' : ''; ?>">Postgraduate</a>
    </div>
</section>

<section class="programmes-list">
    <?php if (count($programmes) > 0): ?>
        <div class="programme-cards">
            <?php foreach($programmes as $programme): ?>
                <div class="programme-card-large">
                    <div class="programme-header">
                        <h3><?php echo htmlspecialchars($programme['ProgrammeName']); ?></h3>
                        <span class="level-badge <?php echo $programme['LevelID'] == 1 ? 'undergrad' : 'postgrad'; ?>">
                            <?php echo htmlspecialchars($programme['LevelName']); ?>
                        </span>
                    </div>
                    <p class="programme-description"><?php echo htmlspecialchars($programme['Description']); ?></p>
                    <div class="programme-details">
                        <p><strong>Programme Leader:</strong> <?php echo htmlspecialchars($programme['LeaderName']); ?></p>
                    </div>
                    <div class="programme-actions">
                        <a href="programme-detail.php?id=<?php echo $programme['ProgrammeID']; ?>" class="btn">View Details</a>
                        <a href="register-interest.php?programme=<?php echo $programme['ProgrammeID']; ?>" class="btn-secondary">Register Interest</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="no-results">No programmes found.</p>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>