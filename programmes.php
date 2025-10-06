<?php
require_once 'includes/db-connect.php';
require_once 'includes/header.php';

$conn = getDBConnection();

// Check if we're filtering by level
$level_filter = isset($_GET['level']) ? $_GET['level'] : '';

// Check if we're searching
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$search_active = !empty($search);

// Build the SQL query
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
    
    // If level filter is also active, add AND condition
    if ($level_filter && in_array($level_filter, ['1', '2'])) {
        $sql .= " AND p.LevelID = ?";
        $params[] = $level_filter;
    }
} 
// If only level filter is active
elseif ($level_filter && in_array($level_filter, ['1', '2'])) {
    $sql .= " WHERE p.LevelID = ?";
    $params[] = $level_filter;
}

// Add ordering
$sql .= " ORDER BY l.LevelID, p.ProgrammeName";

// Prepare and execute query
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
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Search</button>
            <?php if ($search_active): ?>
                <a href="programmes.php<?php echo $level_filter ? '?level=' . $level_filter : ''; ?>" class="clear-search">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="filter-buttons">
        <a href="programmes.php<?php echo $search_active ? '?search=' . urlencode($search) : ''; ?>" 
           class="btn-filter <?php echo empty($level_filter) ? 'active' : ''; ?>">All Programmes</a>
        <a href="programmes.php?level=1<?php echo $search_active ? '&search=' . urlencode($search) : ''; ?>" 
           class="btn-filter <?php echo $level_filter == '1' ? 'active' : ''; ?>">Undergraduate</a>
        <a href="programmes.php?level=2<?php echo $search_active ? '&search=' . urlencode($search) : ''; ?>" 
           class="btn-filter <?php echo $level_filter == '2' ? 'active' : ''; ?>">Postgraduate</a>
    </div>
</section>

<section class="programmes-list">
    <?php if (count($programmes) > 0): ?>
        <?php if ($search_active): ?>
            <div class="search-results-info">
                <p>Found <?php echo count($programmes); ?> programme(s) matching "<?php echo htmlspecialchars($search); ?>"</p>
            </div>
        <?php endif; ?>
        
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
        <p class="no-results">
            <?php if ($search_active): ?>
                No programmes found matching "<?php echo htmlspecialchars($search); ?>". 
                <a href="programmes.php">View all programmes</a>
            <?php else: ?>
                No programmes found.
            <?php endif; ?>
        </p>
    <?php endif; ?>
</section>

<style>
    .search-box {
        margin-bottom: 1.5rem;
        text-align: center;
    }
    
    .search-form {
        display: inline-flex;
        gap: 0.5rem;
        align-items: center;
        max-width: 500px;
        width: 100%;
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
        margin-bottom: 1.5rem;
        text-align: center;
        border-left: 4px solid #3498db;
    }
</style>

<?php require_once 'includes/footer.php'; ?>