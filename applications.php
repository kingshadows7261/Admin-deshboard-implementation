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

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build the query
$query = "
    SELECT 
        aa.*,
        u.first_name,
        u.last_name,
        u.email as user_email,
        u.phone as user_phone,
        p.name as pet_name,
        p.type,
        p.status as pet_status,
        pi.image_url as pet_image
    FROM adoption_applications aa 
    JOIN users u ON aa.user_id = u.id
    JOIN pets p ON aa.pet_id = p.id 
    LEFT JOIN pet_images pi ON p.id = pi.pet_id AND pi.is_primary = 1
    WHERE 1=1";

// Add status filter if selected
if (!empty($status_filter)) {
    $query .= " AND aa.status = :status";
}

$query .= " ORDER BY aa.application_date DESC";

// Prepare and execute the query
$stmt = $pdo->prepare($query);
if (!empty($status_filter)) {
    $stmt->bindParam(':status', $status_filter);
}
$stmt->execute();
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM adoption_applications")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM adoption_applications WHERE status = 'pending'")->fetchColumn(),
    'approved' => $pdo->query("SELECT COUNT(*) FROM adoption_applications WHERE status = 'approved'")->fetchColumn(),
    'rejected' => $pdo->query("SELECT COUNT(*) FROM adoption_applications WHERE status = 'rejected'")->fetchColumn()
];

$page_title = "Adoption Applications";
require_once('includes/admin_header.php');
require_once('includes/admin_sidebar.php');
?>

<div class="admin-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Adoption Applications</h1>
                <p class="text-muted mb-0">Manage and review adoption applications</p>
            </div>
            <div class="d-flex gap-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" 
                           id="searchInput" placeholder="Search applications...">
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="applications.php" class="text-decoration-none">
                    <div class="card h-100 border-0">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="stats-icon bg-primary bg-opacity-10 text-primary rounded p-3">
                                        <i class="fas fa-file-alt fa-fw"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h3 class="mb-1"><?php echo $stats['total']; ?></h3>
                                    <div class="text-muted">Total Applications</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="applications.php?status=pending" class="text-decoration-none">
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
                                    <div class="text-muted">Pending Review</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="applications.php?status=approved" class="text-decoration-none">
                    <div class="card h-100 border-0">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="stats-icon bg-success bg-opacity-10 text-success rounded p-3">
                                        <i class="fas fa-check fa-fw"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h3 class="mb-1"><?php echo $stats['approved']; ?></h3>
                                    <div class="text-muted">Approved</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="applications.php?status=rejected" class="text-decoration-none">
                    <div class="card h-100 border-0">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="stats-icon bg-danger bg-opacity-10 text-danger rounded p-3">
                                        <i class="fas fa-times fa-fw"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h3 class="mb-1"><?php echo $stats['rejected']; ?></h3>
                                    <div class="text-muted">Rejected</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="card border-0 mb-4">
            <div class="card-body p-0">
                <ul class="nav nav-pills nav-fill">
                    <li class="nav-item">
                        <a class="nav-link <?php echo empty($status_filter) ? 'active' : ''; ?>" href="applications.php">
                            All Applications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $status_filter === 'pending' ? 'active' : ''; ?>" href="applications.php?status=pending">
                            <i class="fas fa-clock me-2"></i>Pending
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $status_filter === 'approved' ? 'active' : ''; ?>" href="applications.php?status=approved">
                            <i class="fas fa-check me-2"></i>Approved
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>" href="applications.php?status=rejected">
                            <i class="fas fa-times me-2"></i>Rejected
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Applications List -->
        <div class="card border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="applicationsTable">
                        <thead>
                            <tr>
                                <th class="ps-4">Application Details</th>
                                <th>Applicant</th>
                                <th>Meeting</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($applications)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted mb-2">
                                            <i class="fas fa-inbox fa-3x"></i>
                                        </div>
                                        <p class="mb-0">No applications found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($applications as $app): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <?php if ($app['pet_image']): ?>
                                                        <img src="<?php echo htmlspecialchars('../uploads/' . $app['pet_image']); ?>" 
                                                             alt="<?php echo htmlspecialchars($app['pet_name']); ?>"
                                                             class="rounded-circle"
                                                             style="width: 48px; height: 48px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="rounded-circle bg-secondary"
                                                             style="width: 48px; height: 48px;"></div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="ms-3">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($app['pet_name']); ?></h6>
                                                    <div class="text-muted small">
                                                        <?php echo ucfirst($app['type']); ?> • 
                                                        Applied <?php echo date('M d, Y', strtotime($app['application_date'])); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></h6>
                                                <div class="text-muted small">
                                                    <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($app['user_email']); ?>
                                                </div>
                                                <div class="text-muted small">
                                                    <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($app['user_phone']); ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <div class="text-body small">
                                                    <i class="fas fa-calendar me-2"></i>
                                                    <?php echo date('M d, Y', strtotime($app['preferred_date'])); ?>
                                                </div>
                                                <div class="text-body small">
                                                    <i class="fas fa-clock me-2"></i>
                                                    <?php echo date('h:i A', strtotime($app['preferred_time'])); ?>
                                                </div>
                                                <span class="badge bg-<?php 
                                                    echo match($app['meeting_status']) {
                                                        'scheduled' => 'info',
                                                        'completed' => 'success',
                                                        'cancelled' => 'danger',
                                                        default => 'secondary'
                                                    };
                                                ?> bg-opacity-10 text-<?php 
                                                    echo match($app['meeting_status']) {
                                                        'scheduled' => 'info',
                                                        'completed' => 'success',
                                                        'cancelled' => 'danger',
                                                        default => 'secondary'
                                                    };
                                                ?> mt-1">
                                                    <?php echo ucfirst($app['meeting_status']); ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo match($app['status']) {
                                                    'pending' => 'warning',
                                                    'approved' => 'success',
                                                    'rejected' => 'danger',
                                                    default => 'secondary'
                                                };
                                            ?> bg-opacity-10 text-<?php 
                                                echo match($app['status']) {
                                                    'pending' => 'warning',
                                                    'approved' => 'success',
                                                    'rejected' => 'danger',
                                                    default => 'secondary'
                                                };
                                            ?> px-3">
                                                <?php echo ucfirst($app['status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-light" 
                                                        onclick="viewApplication(<?php echo $app['id']; ?>)"
                                                        title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($app['status'] === 'pending'): ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-success me-2 approve-application"
                                                            data-application-id="<?php echo $app['id']; ?>"
                                                            data-pet-id="<?php echo $app['pet_id']; ?>"
                                                            title="Approve Application">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-danger reject-application"
                                                            data-application-id="<?php echo $app['id']; ?>"
                                                            data-pet-id="<?php echo $app['pet_id']; ?>"
                                                            title="Reject Application">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-outline-danger delete-application"
                                                            data-id="<?php echo $app['id']; ?>"
                                                            data-pet-name="<?php echo htmlspecialchars($app['pet_name']); ?>"
                                                            data-applicant="<?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>">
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

<!-- Application Details Modal -->
<div class="modal fade" id="applicationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title">Application Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="applicationDetails">
                Loading...
            </div>
        </div>
    </div>
</div>

<!-- Delete Application Modal -->
<div class="modal fade" id="deleteApplicationModal" tabindex="-1">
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
                <p>Are you sure you want to delete the application for <strong id="petNameSpan"></strong> by <strong id="applicantNameSpan"></strong>?</p>
                <p class="mb-0 text-muted"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">
                    <i class="fas fa-trash me-2"></i>Delete Application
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

.nav-pills .nav-link {
    color: #6b7280;
    padding: 1rem;
    border-radius: 0;
}

.nav-pills .nav-link:hover {
    color: var(--admin-primary);
    background: transparent;
}

.nav-pills .nav-link.active {
    color: var(--admin-primary);
    background: transparent;
    border-bottom: 2px solid var(--admin-primary);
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
function viewApplication(id) {
    const modal = new bootstrap.Modal(document.getElementById('applicationModal'));
    const detailsContainer = document.getElementById('applicationDetails');
    
    modal.show();
    detailsContainer.innerHTML = 'Loading...';
    
    fetch(`ajax/get_application_details.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                detailsContainer.innerHTML = `
                    <div class="row g-4">
                        <!-- Pet Information -->
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-4">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                                        <i class="fas fa-paw fa-fw fa-lg"></i>
                                    </div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="fw-bold mb-1">Pet Information</h6>
                                    <p class="text-muted mb-0">Details about the pet</p>
                                </div>
                            </div>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Name</small>
                                    <strong>${data.application.pet_name}</strong>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Type</small>
                                    <strong>${data.application.type}</strong>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Status</small>
                                    <span class="badge bg-${
                                        data.application.pet_status === 'available' ? 'success' :
                                        data.application.pet_status === 'pending' ? 'warning' : 'primary'
                                    } bg-opacity-10 text-${
                                        data.application.pet_status === 'available' ? 'success' :
                                        data.application.pet_status === 'pending' ? 'warning' : 'primary'
                                    }">
                                        ${data.application.pet_status}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Application Form Information -->
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-4">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                                        <i class="fas fa-file-alt fa-fw fa-lg"></i>
                                    </div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="fw-bold mb-1">Application Form Information</h6>
                                    <p class="text-muted mb-0">Information provided in the application form</p>
                                </div>
                            </div>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Full Name (as entered)</small>
                                    <strong>${data.application.full_name}</strong>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Phone Number (as entered)</small>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-phone text-muted me-2"></i>
                                        ${data.application.phone_number}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- User Account Information -->
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-4">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                                        <i class="fas fa-user fa-fw fa-lg"></i>
                                    </div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="fw-bold mb-1">User Account Information</h6>
                                    <p class="text-muted mb-0">Information from registered user account</p>
                                </div>
                            </div>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Registered Name</small>
                                    <strong>${data.application.first_name} ${data.application.last_name}</strong>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Email Address</small>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-envelope text-muted me-2"></i>
                                        ${data.application.email}
                                    </div>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Registered Phone</small>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-phone text-muted me-2"></i>
                                        ${data.application.user_phone || 'Not provided'}
                                    </div>
                                </div>
                                ${data.application.address ? `
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Registered Address</small>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-map-marker-alt text-muted me-2"></i>
                                        ${data.application.address}
                                    </div>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Living Situation and Pet Experience -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-4">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                                        <i class="fas fa-home fa-fw fa-lg"></i>
                                    </div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="fw-bold mb-1">Living Situation</h6>
                                    <p class="text-muted mb-0">Housing and environment details</p>
                                </div>
                            </div>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Living Situation Details</small>
                                    <div class="text-wrap">${data.application.living_situation || 'Not provided'}</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-4">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                                        <i class="fas fa-heart fa-fw fa-lg"></i>
                                    </div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="fw-bold mb-1">Pet Experience</h6>
                                    <p class="text-muted mb-0">Previous and current pets</p>
                                </div>
                            </div>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Current/Previous Pets</small>
                                    <div class="text-wrap">${data.application.current_pets || 'None'}</div>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Reason for Adoption</small>
                                    <div class="text-wrap">${data.application.adoption_reason || 'Not provided'}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Meeting Details -->
                    <div class="row">
                        <div class="col-12">
                            <div class="d-flex align-items-center mb-4">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                                        <i class="fas fa-calendar-alt fa-fw fa-lg"></i>
                                    </div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="fw-bold mb-1">Meeting Details</h6>
                                    <p class="text-muted mb-0">Scheduled meeting information</p>
                                </div>
                            </div>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Preferred Date</small>
                                    <strong>${new Date(data.application.preferred_date).toLocaleDateString('en-US', {
                                        weekday: 'long',
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric'
                                    })}</strong>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Preferred Time</small>
                                    <strong>${data.application.preferred_time}</strong>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Meeting Status</small>
                                    <span class="badge bg-${
                                        data.application.meeting_status === 'scheduled' ? 'info' :
                                        data.application.meeting_status === 'completed' ? 'success' :
                                        data.application.meeting_status === 'cancelled' ? 'danger' : 'warning'
                                    } bg-opacity-10 text-${
                                        data.application.meeting_status === 'scheduled' ? 'info' :
                                        data.application.meeting_status === 'completed' ? 'success' :
                                        data.application.meeting_status === 'cancelled' ? 'danger' : 'warning'
                                    }">
                                        ${data.application.meeting_status.charAt(0).toUpperCase() + data.application.meeting_status.slice(1)}
                                    </span>
                                </div>
                                ${data.application.meeting_notes ? `
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Meeting Notes</small>
                                    <div class="text-wrap">${data.application.meeting_notes}</div>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Application Status -->
                    <div class="row">
                        <div class="col-12">
                            <div class="d-flex align-items-center mb-4">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-3">
                                        <i class="fas fa-info-circle fa-fw fa-lg"></i>
                                    </div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="fw-bold mb-1">Application Status</h6>
                                    <p class="text-muted mb-0">Current status and submission date</p>
                                </div>
                            </div>
                            <div class="list-group list-group-flush">
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Status</small>
                                    <span class="badge bg-${
                                        data.application.status === 'pending' ? 'warning' :
                                        data.application.status === 'approved' ? 'success' : 'danger'
                                    } bg-opacity-10 text-${
                                        data.application.status === 'pending' ? 'warning' :
                                        data.application.status === 'approved' ? 'success' : 'danger'
                                    }">
                                        ${data.application.status.charAt(0).toUpperCase() + data.application.status.slice(1)}
                                    </span>
                                </div>
                                <div class="list-group-item px-0">
                                    <small class="text-muted d-block">Submission Date</small>
                                    <strong>${new Date(data.application.application_date).toLocaleDateString('en-US', {
                                        weekday: 'long',
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric'
                                    })}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                detailsContainer.innerHTML = `
                    <div class="alert alert-danger mb-0">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        ${data.message || 'Failed to load application details'}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            detailsContainer.innerHTML = `
                <div class="alert alert-danger mb-0">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    An unexpected error occurred. Please try again.
                </div>
            `;
        });
}

// Delete application functionality
document.querySelectorAll('.delete-application').forEach(button => {
    button.addEventListener('click', function() {
        const applicationId = this.dataset.id;
        const petName = this.dataset.petName;
        const applicant = this.dataset.applicant;
        const modal = new bootstrap.Modal(document.getElementById('deleteApplicationModal'));
        
        document.getElementById('petNameSpan').textContent = petName;
        document.getElementById('applicantNameSpan').textContent = applicant;
        
        document.getElementById('confirmDelete').onclick = function() {
            fetch('ajax/delete_application.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + encodeURIComponent(applicationId)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    location.reload();
                } else {
                    alert('Error deleting application: ' + result.message);
                }
                modal.hide();
            });
        };
        
        modal.show();
    });
});

function updateApplicationStatus(applicationId, petId, newStatus) {
    // Show confirmation dialog
    Swal.fire({
        title: `${newStatus === 'approved' ? 'Approve' : 'Reject'} Application?`,
        text: `Are you sure you want to ${newStatus} this application?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: newStatus === 'approved' ? '#10b981' : '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: newStatus === 'approved' ? 'Yes, Approve it!' : 'Yes, Reject it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading state
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we process your request.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Prepare form data
            const formData = new FormData();
            formData.append('application_id', applicationId);
            formData.append('pet_id', petId);
            formData.append('new_status', newStatus);

            // Send AJAX request
            fetch('ajax/update_application_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: `Application ${newStatus === 'approved' ? 'approved' : 'rejected'} successfully.`,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'An error occurred while processing your request.',
                        icon: 'error'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'An unexpected error occurred. Please try again.',
                    icon: 'error'
                });
            });
        }
    });
}

// Add click handlers for approve/reject buttons
document.addEventListener('DOMContentLoaded', function() {
    const applicationsTable = document.getElementById('applicationsTable');
    if (applicationsTable) {
        applicationsTable.addEventListener('click', function(e) {
            const target = e.target.closest('button');
            if (!target) return;
            
            if (target.classList.contains('approve-application')) {
                e.preventDefault();
                const applicationId = target.dataset.applicationId;
                const petId = target.dataset.petId;
                updateApplicationStatus(applicationId, petId, 'approved');
            } else if (target.classList.contains('reject-application')) {
                e.preventDefault();
                const applicationId = target.dataset.applicationId;
                const petId = target.dataset.petId;
                updateApplicationStatus(applicationId, petId, 'rejected');
            }
        });
    }
});

// Search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            const searchText = e.target.value.toLowerCase();
            const table = document.getElementById('applicationsTable');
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
    }
});
</script>

<?php require_once('includes/admin_footer.php'); ?> 