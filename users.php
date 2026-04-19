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

// Get all users except current admin
$stmt = $pdo->prepare("
    SELECT 
        id,
        email,
        first_name,
        last_name,
        phone,
        role,
        created_at,
        (SELECT COUNT(*) FROM adoption_applications WHERE user_id = users.id) as applications_count
    FROM users 
    WHERE id != ? 
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Users Management";
require_once('includes/admin_header.php');
require_once('includes/admin_sidebar.php');
?>

<div class="admin-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Users Management</h1>
                <p class="text-muted mb-0">Manage registered users and their roles</p>
            </div>
            <div class="d-flex gap-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" 
                           id="searchInput" placeholder="Search users...">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="usersTable">
                        <thead>
                            <tr>
                                <th class="ps-4">User</th>
                                <th>Contact</th>
                                <th>Role</th>
                                <th>Activity</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="text-muted mb-2">
                                        <i class="fas fa-users fa-3x"></i>
                                    </div>
                                    <p class="mb-0">No users found</p>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar rounded-circle bg-primary bg-opacity-10 text-primary">
                                                <?php 
                                                    $initials = strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1));
                                                    echo $initials;
                                                ?>
                                            </div>
                                            <div class="ms-3">
                                                <h6 class="mb-0"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="text-body">
                                                <i class="fas fa-phone text-muted me-2"></i>
                                                <?php echo $user['phone'] ? htmlspecialchars($user['phone']) : 'N/A'; ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'info'; ?> bg-opacity-10 text-<?php echo $user['role'] === 'admin' ? 'danger' : 'info'; ?> px-3">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar text-muted me-2"></i>
                                                Joined <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                            </small>
                                            <small class="text-muted">
                                                <i class="fas fa-file-alt text-muted me-2"></i>
                                                <?php echo $user['applications_count']; ?> applications
                                            </small>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-light" 
                                                    onclick="viewUser(<?php echo $user['id']; ?>)"
                                                    title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($user['role'] !== 'admin'): ?>
                                            <button type="button" class="btn btn-sm btn-light text-danger" 
                                                    onclick="deleteUser(<?php echo $user['id']; ?>)"
                                                    title="Delete User">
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

<!-- View User Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title">User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userDetails">
                Loading...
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
                <p>Are you sure you want to delete this user? This action cannot be undone.</p>
                <p class="mb-0"><strong>Note:</strong> All associated data including adoption applications will be permanently removed.</p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete User</button>
            </div>
        </div>
    </div>
</div>

<?php require_once('includes/admin_footer.php'); ?>

<style>
.user-avatar {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
}

.table > :not(caption) > * > * {
    padding: 1rem 0.75rem;
}

.input-group-text {
    color: #6b7280;
}

.form-control:focus {
    border-color: #e5e7eb;
    box-shadow: none;
}

.btn-light {
    background-color: #f3f4f6;
    border-color: transparent;
}

.btn-light:hover {
    background-color: #e5e7eb;
    border-color: transparent;
}
</style>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function(e) {
    const searchText = e.target.value.toLowerCase();
    const table = document.getElementById('usersTable');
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

function viewUser(userId) {
    const modal = new bootstrap.Modal(document.getElementById('viewUserModal'));
    const detailsContainer = document.getElementById('userDetails');
    
    modal.show();
    detailsContainer.innerHTML = 'Loading...';
    
    fetch(`get_user.php?id=${userId}`)
        .then(response => response.json())
        .then(user => {
            detailsContainer.innerHTML = `
                <div class="text-center mb-4">
                    <div class="user-avatar rounded-circle bg-primary bg-opacity-10 text-primary mx-auto mb-3" style="width: 64px; height: 64px; font-size: 1.5rem;">
                        ${user.first_name[0]}${user.last_name[0]}
                    </div>
                    <h5 class="mb-1">${user.first_name} ${user.last_name}</h5>
                    <p class="text-muted mb-0">${user.role}</p>
                </div>
                <div class="list-group list-group-flush">
                    <div class="list-group-item px-0">
                        <small class="text-muted d-block">Email Address</small>
                        <div class="d-flex align-items-center mt-1">
                            <i class="fas fa-envelope text-muted me-2"></i>
                            ${user.email}
                        </div>
                    </div>
                    <div class="list-group-item px-0">
                        <small class="text-muted d-block">Phone Number</small>
                        <div class="d-flex align-items-center mt-1">
                            <i class="fas fa-phone text-muted me-2"></i>
                            ${user.phone || 'Not provided'}
                        </div>
                    </div>
                    <div class="list-group-item px-0">
                        <small class="text-muted d-block">Registration Date</small>
                        <div class="d-flex align-items-center mt-1">
                            <i class="fas fa-calendar text-muted me-2"></i>
                            ${new Date(user.created_at).toLocaleDateString('en-US', {
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            })}
                        </div>
                    </div>
                </div>
            `;
        });
}

function deleteUser(userId) {
    const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    
    modal.show();
    
    confirmBtn.onclick = function() {
        fetch('delete_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: userId })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                location.reload();
            } else {
                alert('Error deleting user: ' + result.message);
            }
        });
    };
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html> 