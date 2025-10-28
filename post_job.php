<?php
include '../includes/config.php';

// Check if user is logged in and is an employer
if (!isLoggedIn() || !isEmployer()) {
    redirect('../auth/login.php', 'Please login as an employer to access this page.');
}

// Get categories for dropdown
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $category_id = intval($_POST['category_id']);
    $skills_required = trim($_POST['skills_required']);
    $salary_range = trim($_POST['salary_range']);
    
    $errors = [];
    
    // Validation
    if (empty($title)) {
        $errors[] = "Job title is required";
    }
    
    if (empty($description)) {
        $errors[] = "Job description is required";
    }
    
    if (empty($location)) {
        $errors[] = "Location is required";
    }
    
    if (empty($category_id)) {
        $errors[] = "Category is required";
    }
    
    if (empty($skills_required)) {
        $errors[] = "Skills required is required";
    }
    
    if (empty($errors)) {
        $employer_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO jobs (employer_id, title, description, location, category_id, skills_required, salary_range) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssiss", $employer_id, $title, $description, $location, $category_id, $skills_required, $salary_range);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Job posted successfully!";
            redirect('dashboard.php');
        } else {
            $errors[] = "Failed to post job. Please try again.";
        }
        $stmt->close();
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h3 class="mb-0">Post a New Job</h3>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label for="title" class="form-label">Job Title</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Job Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location</label>
                                <input type="text" class="form-control" id="location" name="location" value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label">Category</label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="skills_required" class="form-label">Skills Required</label>
                            <textarea class="form-control" id="skills_required" name="skills_required" rows="3" required><?php echo isset($_POST['skills_required']) ? htmlspecialchars($_POST['skills_required']) : ''; ?></textarea>
                            <div class="form-text">List the key skills and qualifications required for this position.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="salary_range" class="form-label">Salary Range</label>
                            <input type="text" class="form-control" id="salary_range" name="salary_range" value="<?php echo isset($_POST['salary_range']) ? htmlspecialchars($_POST['salary_range']) : ''; ?>" placeholder="e.g., $50,000 - $70,000 per year">
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">Post Job</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>