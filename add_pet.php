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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Start transaction
        $pdo->beginTransaction();

        // Insert pet data
        $stmt = $pdo->prepare("
            INSERT INTO pets (
                name, 
                type, 
                age, 
                gender, 
                size,
                activity_level,
                description,
                status
            ) VALUES (
                :name,
                :type,
                :age,
                :gender,
                :size,
                :activity_level,
                :description,
                'available'
            )
        ");

        $stmt->execute([
            'name' => $_POST['name'],
            'type' => $_POST['type'],
            'age' => $_POST['age'],
            'gender' => $_POST['gender'],
            'size' => $_POST['size'],
            'activity_level' => $_POST['activity_level'],
            'description' => $_POST['description']
        ]);

        $pet_id = $pdo->lastInsertId();

        // Handle image uploads
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = '../uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['images']['error'][$key] === 0) {
                    $filename = uniqid() . '_' . $_FILES['images']['name'][$key];
                    if (move_uploaded_file($tmp_name, $upload_dir . $filename)) {
                        $stmt = $pdo->prepare("
                            INSERT INTO pet_images (
                                pet_id,
                                image_url,
                                is_primary
                            ) VALUES (
                                :pet_id,
                                :image_url,
                                :is_primary
                            )
                        ");

                        $stmt->execute([
                            'pet_id' => $pet_id,
                            'image_url' => $filename,
                            'is_primary' => $key === 0 ? 1 : 0
                        ]);
                    }
                }
            }
        }

        // Commit transaction
        $pdo->commit();
        
        header('Location: pets.php');
        exit();

    } catch(PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error = "Database error: " . $e->getMessage();
    }
}

$page_title = "Add New Pet";
require_once('includes/admin_header.php');
require_once('includes/admin_sidebar.php');
?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-8">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h3 mb-4">Add New Pet</h1>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Type</label>
                                <select name="type" class="form-select" required>
                                    <option value="">Select Type</option>
                                    <option value="Dog">Dog</option>
                                    <option value="Cat">Cat</option>
                                    <option value="Bird">Bird</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Age (years)</label>
                                <input type="number" name="age" class="form-control" min="0" step="0.1" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Size</label>
                                <select name="size" class="form-select" required>
                                    <option value="">Select Size</option>
                                    <option value="small">Small</option>
                                    <option value="medium">Medium</option>
                                    <option value="large">Large</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Activity Level</label>
                                <select name="activity_level" class="form-select" required>
                                    <option value="">Select Activity Level</option>
                                    <option value="low">Low</option>
                                    <option value="moderate">Moderate</option>
                                    <option value="high">High</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="4" required></textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Images</label>
                                <input type="file" name="images[]" class="form-control" accept="image/*" multiple required>
                                <small class="text-muted">First image will be set as primary. You can upload multiple images.</small>
                            </div>

                            <div class="col-12">
                                <hr>
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="pets.php" class="btn btn-light">Cancel</a>
                                    <button type="submit" class="btn btn-primary">Add Pet</button>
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