<?php
require_once 'includes/db-connect.php';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get programme ID from URL
$programme_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($programme_id <= 0) {
    header("Location: programmes.php");
    exit;
}

// Get programme details
$stmt = $conn->prepare("
    SELECT p.*, l.LevelName, s.Name as LeaderName, s.StaffID 
    FROM Programmes p 
    LEFT JOIN Levels l ON p.LevelID = l.LevelID 
    LEFT JOIN Staff s ON p.ProgrammeLeaderID = s.StaffID 
    WHERE p.ProgrammeID = ?
");
$stmt->execute([$programme_id]);
$programme = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$programme) {
    echo "<p class='error'>Programme not found.</p>";
    require_once 'includes/footer.php';
    exit;
}

// Get modules for this programme by year
$stmt = $conn->prepare("
    SELECT m.ModuleID, m.ModuleName, m.Description, s.Name as LeaderName, pm.Year 
    FROM ProgrammeModules pm
    JOIN Modules m ON pm.ModuleID = m.ModuleID 
    LEFT JOIN Staff s ON m.ModuleLeaderID = s.StaffID 
    WHERE pm.ProgrammeID = ? 
    ORDER BY pm.Year, m.ModuleName
");
$stmt->execute([$programme_id]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group modules by year
$modules_by_year = [];
foreach ($modules as $module) {
    $year = $module['Year'];
    if (!isset($modules_by_year[$year])) {
        $modules_by_year[$year] = [];
    }
    $modules_by_year[$year][] = $module;
}
?>

<section class="programme-detail">
    <div class="programme-header">
        <h1><?php echo htmlspecialchars($programme['ProgrammeName']); ?></h1>
        <span class="level-badge <?php echo $programme['LevelID'] == 1 ? 'undergrad' : 'postgrad'; ?>">
            <?php echo htmlspecialchars($programme['LevelName']); ?>
        </span>
    </div>

    <div class="programme-info">
        <div class="info-card">
            <h3>Programme Overview</h3>
            <p><?php echo htmlspecialchars($programme['Description']); ?></p>
        </div>

        <div class="info-card">
            <h3>Programme Leader</h3>
            <p><?php echo htmlspecialchars($programme['LeaderName']); ?></p>
        </div>
    </div>

    <div class="action-section">
        <a href="register-interest.php?programme=<?php echo $programme_id; ?>" class="btn btn-large">Register Interest in This Programme</a>
    </div>

    <div class="modules-section">
        <h2>Programme Structure</h2>
        
        <?php if (empty($modules_by_year)): ?>
            <p>No modules information available.</p>
        <?php else: ?>
            <?php foreach ($modules_by_year as $year => $year_modules): ?>
                <div class="year-section">
                    <h3>Year <?php echo $year; ?></h3>
                    <div class="modules-grid">
                        <?php foreach ($year_modules as $module): ?>
                            <div class="module-card">
                                <h4><?php echo htmlspecialchars($module['ModuleName']); ?></h4>
                                <p class="module-description"><?php echo htmlspecialchars($module['Description']); ?></p>
                                <p class="module-leader"><strong>Module Leader:</strong> <?php echo htmlspecialchars($module['LeaderName']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>