<?php
session_start();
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

// Get all pets with their primary images
$stmt = $pdo->query("
    SELECT 
        p.*,
        pi.image_url as primary_image,
        COUNT(DISTINCT aa.id) as application_count,
        COUNT(DISTINCT CASE WHEN aa.status = 'pending' THEN aa.id END) as pending_applications
    FROM pets p
    LEFT JOIN pet_images pi ON p.id = pi.pet_id AND pi.is_primary = 1
    LEFT JOIN adoption_applications aa ON p.id = aa.pet_id
    GROUP BY p.id
    ORDER BY p.created_at DESC
");
$pets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = [
    'total' => count($pets),
    'available' => count(array_filter($pets, fn($pet) => $pet['status'] === 'available')),
    'pending' => count(array_filter($pets, fn($pet) => $pet['status'] === 'pending')),
    'adopted' => count(array_filter($pets, fn($pet) => $pet['status'] === 'adopted'))
];

$page_title = "Manage Pets";
require_once('includes/admin_header.php');
require_once('includes/admin_sidebar.php');
?>

<div class="admin-content">
    <div class="container-fluid">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Manage Pets</h1>
                <p class="text-muted mb-0">Add, edit and manage pet listings</p>
            </div>
            <div class="d-flex gap-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" 
                           id="searchInput" placeholder="Search pets...">
                </div>
                <a href="add_pet.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add New Pet
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stats-icon bg-primary bg-opacity-10 text-primary rounded p-3">
                                    <i class="fas fa-paw fa-fw"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h3 class="mb-1"><?php echo $stats['total']; ?></h3>
                                <div class="text-muted">Total Pets</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stats-icon bg-success bg-opacity-10 text-success rounded p-3">
                                    <i class="fas fa-home fa-fw"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h3 class="mb-1"><?php echo $stats['available']; ?></h3>
                                <div class="text-muted">Available</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stats-icon bg-warning bg-opacity-10 text-warning rounded p-3">
                                    <i class="fas fa-clock fa-fw"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h3 class="mb-1"><?php echo $stats['pending']; ?></h3>
                                <div class="text-muted">Pending Adoption</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stats-icon bg-info bg-opacity-10 text-info rounded p-3">
                                    <i class="fas fa-heart fa-fw"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h3 class="mb-1"><?php echo $stats['adopted']; ?></h3>
                                <div class="text-muted">Adopted</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pets List -->
        <div class="card border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="petsTable">
                        <thead>
                            <tr>
                                <th class="ps-4">Pet Details</th>
                                <th>Information</th>
                                <th>Status</th>
                                <th>Applications</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pets)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted mb-2">
                                            <i class="fas fa-paw fa-3x"></i>
                                        </div>
                                        <p class="mb-0">No pets found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pets as $pet): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <img src="<?php 
                                                        if (!empty($pet['primary_image'])) {
                                                            echo htmlspecialchars('../uploads/' . $pet['primary_image']);
                                                        } else {
                                                            echo htmlspecialchars('../assets/images/no-pet-image.jpg');
                                                        }
                                                    ?>" 
                                                         alt="<?php echo htmlspecialchars($pet['name']); ?>"
                                                         class="rounded"
                                                         style="width: 48px; height: 48px; object-fit: cover;"
                                                         onerror="this.src='../assets/images/no-pet-image.jpg'">
                                                </div>
                                                <div class="ms-3">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($pet['name']); ?></h6>
                                                    <div class="text-muted small">
                                                        Added <?php echo date('M d, Y', strtotime($pet['created_at'])); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <div class="text-body small">
                                                    <i class="fas fa-paw text-muted me-2"></i>
                                                    <?php echo htmlspecialchars($pet['type']); ?>
                                                </div>
                                                <div class="text-body small">
                                                    <i class="fas fa-birthday-cake text-muted me-2"></i>
                                                    <?php echo htmlspecialchars($pet['age']); ?> years old
                                                </div>
                                                <?php if (!empty($pet['breed'])): ?>
                                                <div class="text-body small">
                                                    <i class="fas fa-tag text-muted me-2"></i>
                                                    <?php echo htmlspecialchars($pet['breed']); ?>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo match($pet['status']) {
                                                    'available' => 'success',
                                                    'pending' => 'warning',
                                                    'adopted' => 'primary',
                                                    default => 'secondary'
                                                };
                                            ?> bg-opacity-10 text-<?php 
                                                echo match($pet['status']) {
                                                    'available' => 'success',
                                                    'pending' => 'warning',
                                                    'adopted' => 'primary',
                                                    default => 'secondary'
                                                };
                                            ?> px-3">
                                                <?php echo ucfirst($pet['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($pet['application_count'] > 0): ?>
                                                <a href="applications.php?pet_id=<?php echo $pet['id']; ?>" 
                                                   class="text-decoration-none">
                                                    <div class="d-flex flex-column">
                                                        <span class="badge bg-info bg-opacity-10 text-info px-3">
                                                            <?php echo $pet['application_count']; ?> application<?php echo $pet['application_count'] != 1 ? 's' : ''; ?>
                                                        </span>
                                                        <?php if ($pet['pending_applications'] > 0): ?>
                                                            <small class="text-warning mt-1">
                                                                <?php echo $pet['pending_applications']; ?> pending
                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">No applications</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="btn-group">
                                                <?php if ($pet['status'] === 'available' || $pet['status'] === 'adopted'): ?>
                                                    <?php if ($pet['status'] === 'available'): ?>
                                                        <a href="edit_pet.php?id=<?php echo $pet['id']; ?>" 
                                                           class="btn btn-sm btn-light"
                                                           title="Edit Pet">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <button type="button" 
                                                                class="btn btn-sm btn-light"
                                                                title="Cannot edit adopted pets"
                                                                disabled>
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-light text-danger delete-pet" 
                                                            data-id="<?php echo $pet['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($pet['name']); ?>"
                                                            title="Delete Pet">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-light"
                                                            title="Cannot edit pending pets"
                                                            disabled>
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-light"
                                                            title="Cannot delete pending pets"
                                                            disabled>
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Confirm Delete
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="petNameSpan"></strong>?</p>
                <p class="mb-0"><strong>Note:</strong> This action cannot be undone and will remove all associated data including images and applications.</p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">
                    <i class="fas fa-trash me-2"></i>Delete Pet
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.stats-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stats-icon i {
    font-size: 1.25rem;
}

.table > :not(caption) > * > * {
    padding: 1rem 0.75rem;
}

.btn-light {
    background-color: #f3f4f6;
    border-color: transparent;
}

.btn-light:hover {
    background-color: #e5e7eb;
    border-color: transparent;
}

.card {
    box-shadow: var(--admin-card-shadow);
}

.card:hover {
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
}
</style>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function(e) {
    const searchText = e.target.value.toLowerCase();
    const table = document.getElementById('petsTable');
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;

        for (let j = 0; j < cells.length; j++) {
            const cell = cells[j];
            if (cell.textContent.toLowerCase().indexOf(searchText) > -1) {
                found = true;
                break;
            }
        }

        row.style.display = found ? '' : 'none';
    }
});

// Delete pet functionality
document.querySelectorAll('.delete-pet').forEach(button => {
    button.addEventListener('click', function() {
        const petId = this.dataset.id;
        const petName = this.dataset.name;
        const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        
        document.getElementById('petNameSpan').textContent = petName;
        document.getElementById('confirmDelete').onclick = function() {
            fetch('ajax/delete_pet.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + encodeURIComponent(petId)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    location.reload();
                } else {
                    alert('Error deleting pet: ' + result.message);
                }
            });
        };
        
        modal.show();
    });
});
</script> 