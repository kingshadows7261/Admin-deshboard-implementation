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

// Check if ID is provided
if (!isset($_GET['id'])) {
    header('Location: pets.php');
    exit();
}

$pet_id = $_GET['id'];

// Get pet details
$stmt = $pdo->prepare("
    SELECT p.*, COALESCE(p.type, '') as type 
    FROM pets p 
    WHERE p.id = ?
");
$stmt->execute([$pet_id]);
$pet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pet) {
    header('Location: pets.php');
    exit();
}

// Debug pet type
error_log("Pet Type from database: " . print_r($pet['type'], true));

// Prevent editing of pending or adopted pets
if ($pet['status'] !== 'available') {
    $_SESSION['error'] = "You cannot edit pets that are " . strtolower($pet['status']) . ". The pet must be available for editing.";
    header('Location: pets.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $required_fields = ['name', 'type', 'age', 'gender', 'size', 'activity_level', 'description'];
        $errors = [];

        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst($field) . " is required.";
            }
        }

        // Validate type
        $valid_types = ['Dog', 'Cat', 'Bird', 'Other'];
        if (!in_array($_POST['type'], $valid_types)) {
            $errors[] = "Invalid pet type selected.";
        }

        // Validate age is numeric and positive
        if (!empty($_POST['age']) && (!is_numeric($_POST['age']) || $_POST['age'] < 0)) {
            $errors[] = "Age must be a positive number.";
        }

        if (!empty($errors)) {
            throw new Exception(implode("<br>", $errors));
        }

        // Start transaction
        $pdo->beginTransaction();

        // Update pet data
        $stmt = $pdo->prepare("
            UPDATE pets SET 
                name = :name,
                type = :type,
                age = :age,
                gender = :gender,
                size = :size,
                activity_level = :activity_level,
                description = :description,
                updated_at = NOW()
            WHERE id = :id
        ");

        $stmt->execute([
            'name' => trim($_POST['name']),
            'type' => in_array($_POST['type'], $valid_types) ? $_POST['type'] : $pet['type'],
            'age' => floatval($_POST['age']),
            'gender' => $_POST['gender'],
            'size' => $_POST['size'],
            'activity_level' => $_POST['activity_level'],
            'description' => trim($_POST['description']),
            'id' => $pet_id
        ]);

        // Handle new image uploads
        if (!empty($_FILES['images']['name'][0])) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            $upload_dir = '../uploads/';

            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['images']['error'][$key] === 0) {
                    // Validate file type
                    $file_type = $_FILES['images']['type'][$key];
                    if (!in_array($file_type, $allowed_types)) {
                        throw new Exception("Invalid file type. Only JPG, PNG and GIF are allowed.");
                    }

                    // Validate file size
                    if ($_FILES['images']['size'][$key] > $max_size) {
                        throw new Exception("File size too large. Maximum size is 5MB.");
                    }

                    $filename = uniqid() . '_' . $_FILES['images']['name'][$key];
                    if (move_uploaded_file($tmp_name, $upload_dir . $filename)) {
                        $stmt = $pdo->prepare("
                            INSERT INTO pet_images (
                                pet_id,
                                image_url,
                                is_primary,
                                created_at
                            ) VALUES (
                                :pet_id,
                                :image_url,
                                :is_primary,
                                NOW()
                            )
                        ");

                        $stmt->execute([
                            'pet_id' => $pet_id,
                            'image_url' => $filename,
                            'is_primary' => 0 // New uploads are not primary by default
                        ]);
                    }
                }
            }
        }

        // Commit transaction
        $pdo->commit();
        
        // Set success message and redirect
        $_SESSION['success'] = "Pet information has been successfully updated.";
        header('Location: pets.php');
        exit();

    } catch(Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Get pet images
$stmt = $pdo->prepare("
    SELECT * FROM pet_images 
    WHERE pet_id = ?
    ORDER BY is_primary DESC
");
$stmt->execute([$pet_id]);
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Edit Pet";
require_once('includes/admin_header.php');
require_once('includes/admin_sidebar.php');
?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-8">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h3 mb-0">Edit Pet</h1>
                        <a href="pets.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to List
                        </a>
                    </div>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Name</label>
                                <input type="text" name="name" class="form-control" required
                                       value="<?php echo htmlspecialchars($pet['name']); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Type</label>
                                <?php $currentType = isset($pet['type']) ? trim($pet['type']) : ''; ?>
                                <select name="type" class="form-select" required>
                                    <option value="">Select Type</option>
                                    <option value="Dog" <?php echo strtolower($currentType) === 'dog' ? 'selected' : ''; ?>>Dog</option>
                                    <option value="Cat" <?php echo strtolower($currentType) === 'cat' ? 'selected' : ''; ?>>Cat</option>
                                    <option value="Bird" <?php echo strtolower($currentType) === 'bird' ? 'selected' : ''; ?>>Bird</option>
                                    <option value="Other" <?php echo strtolower($currentType) === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Age (years)</label>
                                <input type="number" name="age" class="form-control" min="0" step="0.1" required
                                       value="<?php echo htmlspecialchars($pet['age']); ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" <?php echo $pet['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $pet['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Size</label>
                                <select name="size" class="form-select" required>
                                    <option value="">Select Size</option>
                                    <option value="small" <?php echo $pet['size'] === 'small' ? 'selected' : ''; ?>>Small</option>
                                    <option value="medium" <?php echo $pet['size'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="large" <?php echo $pet['size'] === 'large' ? 'selected' : ''; ?>>Large</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Activity Level</label>
                                <select name="activity_level" class="form-select" required>
                                    <option value="">Select Activity Level</option>
                                    <option value="low" <?php echo $pet['activity_level'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                    <option value="moderate" <?php echo $pet['activity_level'] === 'moderate' ? 'selected' : ''; ?>>Moderate</option>
                                    <option value="high" <?php echo $pet['activity_level'] === 'high' ? 'selected' : ''; ?>>High</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($pet['description']); ?></textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Current Images</label>
                                <div class="row g-2">
                                    <?php foreach ($images as $image): ?>
                                        <div class="col-auto">
                                            <div class="position-relative">
                                                <img src="<?php echo htmlspecialchars('../uploads/' . $image['image_url']); ?>" 
                                                     alt="Pet image"
                                                     class="rounded"
                                                     style="width: 100px; height: 100px; object-fit: cover;">
                                                <?php if ($image['is_primary']): ?>
                                                    <span class="position-absolute top-0 start-0 badge bg-primary m-1">Primary</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="mt-2">
                                    <a href="manage_images.php?id=<?php echo $pet_id; ?>" class="btn btn-sm btn-outline-primary">
                                        Manage Images
                                    </a>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Add More Images</label>
                                <input type="file" name="images[]" class="form-control" accept="image/*" multiple>
                                <small class="text-muted">You can upload multiple images at once.</small>
                            </div>

                            <div class="col-12">
                                <hr>
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="pets.php" class="btn btn-light">Cancel</a>
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once('includes/admin_footer.php'); ?> 