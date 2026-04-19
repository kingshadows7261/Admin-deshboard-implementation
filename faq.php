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

// Get all FAQs
$stmt = $pdo->query("
    SELECT 
        f.*,
        (SELECT COUNT(*) FROM faq WHERE is_visible = 1) as visible_count,
        (SELECT COUNT(*) FROM faq WHERE is_visible = 0) as hidden_count
    FROM faq f 
    ORDER BY display_order ASC
");
$faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = [
    'total' => count($faqs),
    'visible' => $faqs[0]['visible_count'] ?? 0,
    'hidden' => $faqs[0]['hidden_count'] ?? 0
];

$page_title = "FAQ Management";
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
                <h1 class="h3 mb-0">FAQ Management</h1>
                <p class="text-muted mb-0">Manage frequently asked questions and their visibility</p>
            </div>
            <div class="d-flex gap-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 ps-0" 
                           id="searchInput" placeholder="Search FAQs...">
                </div>
                <button class="btn btn-primary" onclick="showAddFaqModal()">
                    <i class="fas fa-plus me-2"></i>Add FAQ
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stats-icon bg-primary bg-opacity-10 text-primary rounded p-3">
                                    <i class="fas fa-question-circle fa-fw"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h3 class="mb-1"><?php echo $stats['total']; ?></h3>
                                <div class="text-muted">Total FAQs</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stats-icon bg-success bg-opacity-10 text-success rounded p-3">
                                    <i class="fas fa-eye fa-fw"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h3 class="mb-1"><?php echo $stats['visible']; ?></h3>
                                <div class="text-muted">Visible FAQs</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stats-icon bg-secondary bg-opacity-10 text-secondary rounded p-3">
                                    <i class="fas fa-eye-slash fa-fw"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h3 class="mb-1"><?php echo $stats['hidden']; ?></h3>
                                <div class="text-muted">Hidden FAQs</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FAQs List -->
        <div class="card border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="faqTable">
                        <thead>
                            <tr>
                                <th class="ps-4" style="width: 80px;">Order</th>
                                <th>Question</th>
                                <th>Answer</th>
                                <th style="width: 100px;">Status</th>
                                <th class="text-end pe-4" style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="faqTableBody">
                            <?php if (empty($faqs)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="text-muted mb-2">
                                        <i class="fas fa-question-circle fa-3x"></i>
                                    </div>
                                    <p class="mb-0">No FAQs found</p>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($faqs as $faq): ?>
                                <tr data-id="<?php echo $faq['id']; ?>">
                                    <td class="ps-4">
                                        <input type="number" class="form-control form-control-sm order-input" 
                                               value="<?php echo $faq['display_order']; ?>" 
                                               onchange="updateOrder(<?php echo $faq['id']; ?>, this.value)">
                                    </td>
                                    <td>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($faq['question']); ?></h6>
                                    </td>
                                    <td>
                                        <p class="text-muted mb-0 text-truncate" style="max-width: 300px;">
                                            <?php echo htmlspecialchars($faq['answer']); ?>
                                        </p>
                                    </td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" 
                                                   <?php echo $faq['is_visible'] ? 'checked' : ''; ?>
                                                   onchange="toggleVisibility(<?php echo $faq['id']; ?>, this.checked)">
                                            <label class="form-check-label text-muted small">
                                                <?php echo $faq['is_visible'] ? 'Visible' : 'Hidden'; ?>
                                            </label>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-light" 
                                                    onclick="editFaq(<?php echo $faq['id']; ?>)"
                                                    title="Edit FAQ">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-light text-danger" 
                                                    onclick="deleteFaq(<?php echo $faq['id']; ?>)"
                                                    title="Delete FAQ">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

<!-- Add/Edit FAQ Modal -->
<div class="modal fade" id="faqModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="modalTitle">Add FAQ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="faqForm">
                    <input type="hidden" id="faqId">
                    <div class="mb-4">
                        <label for="question" class="form-label small text-muted">Question</label>
                        <input type="text" class="form-control" id="question" required
                               placeholder="Enter the frequently asked question">
                    </div>
                    <div class="mb-4">
                        <label for="answer" class="form-label small text-muted">Answer</label>
                        <textarea class="form-control" id="answer" rows="5" required
                                  placeholder="Enter the detailed answer"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label for="displayOrder" class="form-label small text-muted">Display Order</label>
                                <input type="number" class="form-control" id="displayOrder" 
                                       value="0" min="0" placeholder="Enter display order">
                                <div class="form-text">Lower numbers appear first</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted d-block">Visibility</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="isVisible" checked>
                                    <label class="form-check-label" for="isVisible">
                                        Show this FAQ on the website
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveFaq()">
                    <i class="fas fa-save me-2"></i>Save FAQ
                </button>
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
                <p>Are you sure you want to delete this FAQ?</p>
                <p class="mb-0"><strong>Note:</strong> This action cannot be undone.</p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">
                    <i class="fas fa-trash me-2"></i>Delete FAQ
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

.order-input {
    width: 60px;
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

.form-switch .form-check-input {
    width: 2.5em;
}

.form-check-input:checked {
    background-color: var(--admin-primary);
    border-color: var(--admin-primary);
}
</style>

<script>
let faqModal;
let deleteModal;
let deleteCallback;

document.addEventListener('DOMContentLoaded', function() {
    faqModal = new bootstrap.Modal(document.getElementById('faqModal'));
    deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
    
    // Initialize search functionality
    document.getElementById('searchInput').addEventListener('keyup', function(e) {
        const searchText = e.target.value.toLowerCase();
        const table = document.getElementById('faqTable');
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
});

function showAddFaqModal() {
    document.getElementById('modalTitle').textContent = 'Add FAQ';
    document.getElementById('faqForm').reset();
    document.getElementById('faqId').value = '';
    faqModal.show();
}

function editFaq(id) {
    fetch(`get_faq.php?id=${id}`)
        .then(response => response.json())
        .then(faq => {
            document.getElementById('modalTitle').textContent = 'Edit FAQ';
            document.getElementById('faqId').value = faq.id;
            document.getElementById('question').value = faq.question;
            document.getElementById('answer').value = faq.answer;
            document.getElementById('displayOrder').value = faq.display_order;
            document.getElementById('isVisible').checked = faq.is_visible == 1;
            faqModal.show();
        });
}

function saveFaq() {
    const data = {
        id: document.getElementById('faqId').value,
        question: document.getElementById('question').value,
        answer: document.getElementById('answer').value,
        display_order: document.getElementById('displayOrder').value,
        is_visible: document.getElementById('isVisible').checked ? 1 : 0
    };

    fetch('save_faq.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            location.reload();
        } else {
            alert('Error saving FAQ: ' + result.message);
        }
    });
}

function deleteFaq(id) {
    deleteCallback = () => {
        fetch('delete_faq.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                location.reload();
            } else {
                alert('Error deleting FAQ: ' + result.message);
            }
        });
    };
    
    deleteModal.show();
}

function updateOrder(id, order) {
    fetch('update_faq_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id, display_order: order })
    })
    .then(response => response.json())
    .then(result => {
        if (!result.success) {
            alert('Error updating order: ' + result.message);
        }
    });
}

function toggleVisibility(id, visible) {
    const checkbox = document.querySelector(`tr[data-id="${id}"] .form-check-input`);
    const label = checkbox.nextElementSibling;
    const originalState = checkbox.checked;

    fetch('ajax/toggle_faq_visibility.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id, is_visible: visible ? 1 : 0 })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            // Update the label text
            label.textContent = visible ? 'Visible' : 'Hidden';
            
            // Update stats
            const visibleCount = document.querySelector('.stats-icon.bg-success').closest('.card').querySelector('h3');
            const hiddenCount = document.querySelector('.stats-icon.bg-secondary').closest('.card').querySelector('h3');
            
            if (visible) {
                visibleCount.textContent = parseInt(visibleCount.textContent) + 1;
                hiddenCount.textContent = parseInt(hiddenCount.textContent) - 1;
            } else {
                visibleCount.textContent = parseInt(visibleCount.textContent) - 1;
                hiddenCount.textContent = parseInt(hiddenCount.textContent) + 1;
            }
        } else {
            // Revert the checkbox if update failed
            checkbox.checked = originalState;
            label.textContent = originalState ? 'Visible' : 'Hidden';
            alert('Error updating visibility: ' + result.message);
        }
    })
    .catch(error => {
        // Revert the checkbox if there was an error
        checkbox.checked = originalState;
        label.textContent = originalState ? 'Visible' : 'Hidden';
        alert('Error updating visibility: ' + error);
    });
}

// Set up delete confirmation
document.getElementById('confirmDelete').addEventListener('click', function() {
    if (typeof deleteCallback === 'function') {
        deleteCallback();
        deleteModal.hide();
    }
});
</script> 