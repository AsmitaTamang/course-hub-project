<?php
require_once 'includes/db-connect.php';
require_once 'includes/header.php';

$conn = getDBConnection();
?>

<section class="hero">
    <h2>Find Your Perfect Course</h2>
    <p>Discover undergraduate and postgraduate programmes at our university</p>
    <a href="programmes.php" class="btn">Browse Programmes</a>
</section>

<section class="featured-programmes">
    <h2>Popular Programmes</h2>
    <div class="programme-grid">
        <?php
        // Get 4 random programmes to feature
        $stmt = $conn->prepare("SELECT ProgrammeID, ProgrammeName, Description FROM Programmes ORDER BY RAND() LIMIT 4");
        $stmt->execute();
        $programmes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach($programmes as $programme) {
            echo '<div class="programme-card">';
            echo '<h3>' . htmlspecialchars($programme['ProgrammeName']) . '</h3>';
            echo '<p>' . substr(htmlspecialchars($programme['Description']), 0, 100) . '...</p>';
            echo '<a href="programmes.php?programme=' . $programme['ProgrammeID'] . '" class="btn-small">Learn More</a>';
            echo '</div>';
        }
        ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>