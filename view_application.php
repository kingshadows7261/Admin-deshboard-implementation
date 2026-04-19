<?php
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

// Get application ID
$application_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$application_id) {
    header('Location: applications.php');
    exit();
}

// Get application details with pet and meeting information
$stmt = $pdo->prepare("
    SELECT 
        aa.*,
        p.name as pet_name,
        p.photo_url as pet_image,
        p.species,
        p.breed,
        p.age,
        p.gender,
        mr.preferred_date,
        mr.preferred_time,
        mr.status as meeting_status,
        mr.notes as meeting_notes
    FROM adoption_applications aa 
    JOIN pets p ON aa.pet_id = p.id 
    LEFT JOIN meeting_requests mr ON aa.id = mr.application_id
    WHERE aa.id = ?
");

$stmt->execute([$application_id]);
$application = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application) {
    header('Location: applications.php');
    exit();
}

$page_title = "View Application - Admin";
require_once('includes/admin_header.php');
require_once('includes/admin_sidebar.php');
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3 mb-0">Application Details</h2>
        <a href="applications.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i>Back to Applications
        </a>
    </div>

    <div class="row g-4">
        <!-- Application Status Card -->
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Application Status</h6>
                        <span class="badge bg-<?php 
                            echo match($application['status']) {
                                'pending' => 'warning',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'secondary'
                            };
                        ?> px-3 py-2 fs-6">
                            <?php echo ucfirst($application['status']); ?>
                        </span>
                    </div>
                    <?php if ($application['status'] == 'pending'): ?>
                        <div class="btn-group">
                            <button type="button" 
                                    class="btn btn-success update-status" 
                                    data-id="<?php echo $application_id; ?>"
                                    data-status="approved">
                                <i class="fas fa-check me-2"></i>Approve
                            </button>
                            <button type="button" 
                                    class="btn btn-danger update-status" 
                                    data-id="<?php echo $application_id; ?>"
                                    data-status="rejected">
                                <i class="fas fa-times me-2"></i>Reject
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pet Information -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-body">
                    <h5 class="card-title mb-4">Pet Information</h5>
                    <div class="d-flex align-items-center mb-4">
                        <img src="../uploads/<?php echo htmlspecialchars($application['pet_image']); ?>" 
                             alt="<?php echo htmlspecialchars($application['pet_name']); ?>"
                             class="rounded-circle me-3" 
                             style="width: 64px; height: 64px; object-fit: cover;">
                        <div>
                            <h4 class="mb-1"><?php echo htmlspecialchars($application['pet_name']); ?></h4>
                            <p class="text-muted mb-0">
                                <?php echo htmlspecialchars($application['species']); ?> - 
                                <?php echo htmlspecialchars($application['breed']); ?>
                            </p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 bg-light rounded-3">
                                <small class="text-muted d-block">Age</small>
                                <strong><?php echo htmlspecialchars($application['age']); ?></strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded-3">
                                <small class="text-muted d-block">Gender</small>
                                <strong><?php echo ucfirst(htmlspecialchars($application['gender'])); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Applicant Information -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-body">
                    <h5 class="card-title mb-4">Applicant Information</h5>
                    <div class="mb-4">
                        <h4 class="mb-1"><?php echo htmlspecialchars($application['applicant_name']); ?></h4>
                        <p class="text-muted mb-3">
                            Living Situation: <?php echo ucfirst(htmlspecialchars($application['living_situation'])); ?>
                        </p>
                        <div class="d-flex flex-column gap-2">
                            <span>
                                <i class="fas fa-envelope text-primary me-2"></i>
                                <?php echo htmlspecialchars($application['email']); ?>
                            </span>
                            <span>
                                <i class="fas fa-phone text-primary me-2"></i>
                                <?php echo htmlspecialchars($application['phone']); ?>
                            </span>
                            <span>
                                <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                <?php echo htmlspecialchars($application['address']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="mt-4">
                        <h6 class="mb-3">Previous Pet Experience</h6>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($application['pet_experience'])); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Meeting Information -->
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="card-title mb-0">Meeting Information</h5>
                        <?php if ($application['preferred_date'] && $application['meeting_status'] == 'pending'): ?>
                            <button type="button"
                                    class="btn btn-primary update-meeting"
                                    data-id="<?php echo $application_id; ?>">
                                <i class="fas fa-calendar-check me-2"></i>Confirm Meeting
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php if ($application['preferred_date'] && $application['preferred_time']): ?>
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3">
                                    <small class="text-muted d-block">Date</small>
                                    <strong>
                                        <i class="far fa-calendar text-primary me-2"></i>
                                        <?php echo date('l, F j, Y', strtotime($application['preferred_date'])); ?>
                                    </strong>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3">
                                    <small class="text-muted d-block">Time</small>
                                    <strong>
                                        <i class="far fa-clock text-primary me-2"></i>
                                        <?php echo date('g:i A', strtotime($application['preferred_time'])); ?>
                                    </strong>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3">
                                    <small class="text-muted d-block">Status</small>
                                    <span class="badge bg-<?php 
                                        echo match($application['meeting_status']) {
                                            'pending' => 'warning',
                                            'confirmed' => 'success',
                                            'cancelled' => 'danger',
                                            'completed' => 'primary',
                                            default => 'secondary'
                                        };
                                    ?> px-3 py-2">
                                        <?php echo ucfirst($application['meeting_status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php if ($application['meeting_notes']): ?>
                            <div class="mt-4">
                                <h6 class="mb-3">Additional Notes</h6>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($application['meeting_notes'])); ?></p>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times text-muted fa-3x mb-3"></i>
                            <p class="text-muted mb-0">No meeting has been scheduled yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once('includes/admin_footer.php'); ?>

<script>
$(document).ready(function() {
    // Update application status
    $('.update-status').click(function() {
        const applicationId = $(this).data('id');
        const newStatus = $(this).data('status');
        const statusText = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
        
        if (confirm('Are you sure you want to ' + statusText + ' this application?')) {
            $.post('ajax/update_application_status.php', {
                id: applicationId,
                status: newStatus
            }, function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Failed to update application status');
                }
            });
        }
    });

    // Update meeting status
    $('.update-meeting').click(function() {
        const applicationId = $(this).data('id');
        
        if (confirm('Are you sure you want to confirm this meeting?')) {
            $.post('ajax/update_meeting_status.php', {
                id: applicationId,
                status: 'confirmed'
            }, function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Failed to update meeting status');
                }
            });
        }
    });
});
</script> 