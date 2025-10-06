<?php
require_once 'includes/db-connect.php';
require_once 'includes/header.php';

$conn = getDBConnection();

// Check if we're filtering by level or searching
$level_filter = isset($_GET['level']) ? $_GET['level'] : '';
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build the SQL query
$sql = "
    SELECT p.*, l.LevelName, s.Name as LeaderName 
    FROM Programmes p 
    LEFT JOIN Levels l ON p.LevelID = l.LevelID 
    LEFT JOIN Staff s ON p.ProgrammeLeaderID = s.StaffID 
    WHERE 1=1
";

$params = [];

if ($level_filter && in_array($level_filter, ['1', '2'])) {
    $sql .= " AND p.LevelID = ?";
    $params[] = $level_filter;
}

if (!empty($search_term)) {
    $sql .= " AND (p.ProgrammeName LIKE ? OR p.Description LIKE ?)";
    $search_like = "%$search_term%";
    $params[] = $search_like;
    $params[] = $search_like;
}

$sql .= " ORDER BY l.LevelID, p.ProgrammeName";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$programmes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="page-header">
    <h1>All Programmes</h1>
    <p>Browse our undergraduate and postgraduate courses</p>
</section>

<section class="filters">
    <div class="search-box">
        <form method="GET" action="programmes.php" class="search-form">
            <input type="text" name="search" placeholder="Search programmes..." 
                   value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            <button type="submit">🔍 Search</button>
        </form>
    </div>
    
    <div class="filter-buttons">
        <a href="programmes.php" class="btn-filter <?php echo empty($level_filter) && empty($_GET['search']) ? 'active' : ''; ?>">All Programmes</a>
        <a href="programmes.php?level=1" class="btn-filter <?php echo $level_filter == '1' ? 'active' : ''; ?>">Undergraduate</a>
        <a href="programmes.php?level=2" class="btn-filter <?php echo $level_filter == '2' ? 'active' : ''; ?>">Postgraduate</a>
    </div>
</section>

<?php if (!empty($search_term)): ?>
    <div class="search-results-info">
        Search results for: "<strong><?php echo htmlspecialchars($search_term); ?></strong>" 
        (<?php echo count($programmes); ?> programme<?php echo count($programmes) != 1 ? 's' : ''; ?> found)
        <a href="programmes.php" style="margin-left: 1rem;">✕ Clear search</a>
    </div>
<?php endif; ?>

<section class="programmes-list">
    <?php if (count($programmes) > 0): ?>
        <div class="programme-cards">
            <?php foreach($programmes as $programme): ?>
                <div class="programme-card-large">
                    <?php if (!empty($programme['ImageURL'])): ?>
                        <div class="programme-image">
                            <img src="<?php echo htmlspecialchars($programme['ImageURL']); ?>" alt="<?php echo htmlspecialchars($programme['ProgrammeName']); ?>">
                        </div>
                    <?php endif; ?>
                    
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
        <p class="no-results">
            <?php if (!empty($search_term)): ?>
                No programmes found for "<?php echo htmlspecialchars($search_term); ?>". 
                <a href="programmes.php">View all programmes</a>
            <?php else: ?>
                No programmes found.
            <?php endif; ?>
        </p>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>