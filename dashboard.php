<?php
require_once('../includes/session_config.php');
require_once('../includes/config.php');
require_once('../php/db_connection.php');
require_once('../php/auth.php');

// Initialize auth
$auth = new Auth($pdo);

// Check if user is logged in and is admin
if(!$auth->isAdmin()) {
    header('Location: ../login.php');
    exit();
}

// Get statistics
$stats = [
    'total_pets' => $pdo->query("SELECT COUNT(*) FROM pets")->fetchColumn(),
    'available_pets' => $pdo->query("SELECT COUNT(*) FROM pets WHERE status = 'available'")->fetchColumn(),
    'pending_applications' => $pdo->query("SELECT COUNT(*) FROM adoption_applications WHERE status = 'pending'")->fetchColumn(),
    'total_adoptions' => $pdo->query("SELECT COUNT(*) FROM adoption_applications WHERE status = 'approved'")->fetchColumn()
];

// Get recent applications with pet details
$recent_applications = $pdo->query("
    SELECT 
        aa.id, 
        aa.status,
        aa.application_date,
        p.name as pet_name,
        p.type as pet_type,
        pi.image_url as pet_image,
        CONCAT(u.first_name, ' ', u.last_name) as applicant_name 
    FROM adoption_applications aa 
    JOIN pets p ON aa.pet_id = p.id 
    JOIN users u ON aa.user_id = u.id 
    LEFT JOIN pet_images pi ON p.id = pi.pet_id AND pi.is_primary = 1
    ORDER BY aa.application_date DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Get recent pets
$recent_pets = $pdo->query("
    SELECT 
        p.id,
        p.name,
        p.type as species,
        p.status,
        p.created_at,
        pi.image_url as pet_image
    FROM pets p
    LEFT JOIN pet_images pi ON p.id = pi.pet_id AND pi.is_primary = 1
    ORDER BY p.created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Dashboard";
require_once('includes/admin_header.php');
require_once('includes/admin_sidebar.php');
?>

<div class="admin-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Dashboard</h1>
                <p class="text-muted mb-0">Welcome back, Admin!</p>
            </div>
            <div>
                <a href="add_pet.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add New Pet
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card blue position-relative">
                    <div class="stat-number"><?php echo $stats['total_pets']; ?></div>
                    <div class="stat-label">Total Pets</div>
                    <i class="fas fa-paw stat-icon"></i>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card green position-relative">
                    <div class="stat-number"><?php echo $stats['available_pets']; ?></div>
                    <div class="stat-label">Available Pets</div>
                    <i class="fas fa-home stat-icon"></i>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card yellow position-relative">
                    <div class="stat-number"><?php echo $stats['pending_applications']; ?></div>
                    <div class="stat-label">Pending Applications</div>
                    <i class="fas fa-clock stat-icon"></i>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card teal position-relative">
                    <div class="stat-number"><?php echo $stats['total_adoptions']; ?></div>
                    <div class="stat-label">Total Adoptions</div>
                    <i class="fas fa-heart stat-icon"></i>
                </div>
            </div>
        </div>

        <!-- Recent Items -->
        <div class="row g-4">
            <!-- Recent Applications -->
            <div class="col-12 col-xl-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="section-title mb-0">Recent Applications</h5>
                            <a href="applications.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <?php if (empty($recent_applications)): ?>
                            <div class="text-center py-4">
                                <div class="text-muted mb-2">
                                    <i class="fas fa-inbox fa-3x"></i>
                                </div>
                                <p class="mb-0">No recent applications</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recent_applications as $app): ?>
                                    <div class="list-group-item px-0">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <img src="<?php 
                                                    echo $app['pet_image'] 
                                                        ? '../uploads/' . htmlspecialchars($app['pet_image'])
                                                        : '../assets/images/no-pet-image.jpg';
                                                ?>" 
                                                     alt="<?php echo htmlspecialchars($app['pet_name']); ?>"
                                                     class="rounded-circle"
                                                     style="width: 48px; height: 48px; object-fit: cover;">
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($app['applicant_name']); ?></h6>
                                                        <p class="text-muted small mb-0">
                                                            Applied for <?php echo htmlspecialchars($app['pet_name']); ?> 
                                                            (<?php echo htmlspecialchars($app['pet_type']); ?>)
                                                        </p>
                                                    </div>
                                                    <div class="text-end">
                                                        <span class="badge bg-<?php 
                                                            echo match($app['status']) {
                                                                'pending' => 'warning',
                                                                'approved' => 'success',
                                                                'rejected' => 'danger',
                                                                default => 'secondary'
                                                            };
                                                        ?>">
                                                            <?php echo ucfirst($app['status']); ?>
                                                        </span>
                                                        <div class="text-muted small">
                                                            <?php echo date('M d, Y', strtotime($app['application_date'])); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Pets -->
            <div class="col-12 col-xl-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="section-title mb-0">Recently Added Pets</h5>
                            <a href="pets.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <?php if (empty($recent_pets)): ?>
                            <div class="text-center py-4">
                                <div class="text-muted mb-2">
                                    <i class="fas fa-paw fa-3x"></i>
                                </div>
                                <p class="mb-0">No pets added yet</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recent_pets as $pet): ?>
                                    <div class="list-group-item px-0">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <img src="<?php 
                                                    echo $pet['pet_image'] 
                                                        ? '../uploads/' . htmlspecialchars($pet['pet_image'])
                                                        : '../assets/images/no-pet-image.jpg';
                                                ?>" 
                                                     alt="<?php echo htmlspecialchars($pet['name']); ?>"
                                                     class="rounded-circle"
                                                     style="width: 48px; height: 48px; object-fit: cover;">
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($pet['name']); ?></h6>
                                                        <p class="text-muted small mb-0">
                                                            <?php echo htmlspecialchars(ucfirst($pet['species'])); ?>
                                                        </p>
                                                    </div>
                                                    <div class="text-end">
                                                        <span class="badge bg-<?php 
                                                            echo match($pet['status']) {
                                                                'available' => 'success',
                                                                'pending' => 'warning',
                                                                'adopted' => 'primary',
                                                                default => 'secondary'
                                                            };
                                                        ?>">
                                                            <?php echo ucfirst($pet['status']); ?>
                                                        </span>
                                                        <div class="text-muted small">
                                                            Added <?php echo date('M d, Y', strtotime($pet['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once('includes/admin_footer.php'); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html> 