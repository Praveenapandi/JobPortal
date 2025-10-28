<?php
include '../includes/config.php';

// Check if user is logged in and is a job seeker
if (!isLoggedIn() || !isJobSeeker()) {
    redirect('../auth/login.php', 'Please login as a job seeker to access this page.');
}

// Get job details
$job_id = isset($_GET['job_id']) ? intval($_GET['job_id']) : 0;
if (!$job_id) {
    redirect('jobs.php', 'Invalid job selection.');
}

// Fetch job details
$job_sql = "SELECT j.*, c.name as category_name, u.name as employer_name 
            FROM jobs j 
            JOIN categories c ON j.category_id = c.id 
            JOIN users u ON j.employer_id = u.id 
            WHERE j.id = ?";
$job_stmt = $conn->prepare($job_sql);
$job_stmt->bind_param("i", $job_id);
$job_stmt->execute();
$job_result = $job_stmt->get_result();
$job = $job_result->fetch_assoc();
$job_stmt->close();

if (!$job) {
    redirect('jobs.php', 'Job not found.');
}

// Check if already applied
$check_sql = "SELECT id FROM applications WHERE job_id = ? AND job_seeker_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $job_id, $_SESSION['user_id']);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    redirect('jobs.php', 'You have already applied for this job.');
}
$check_stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $cover_letter = trim($_POST['cover_letter']);
    
    $errors = [];
    
    // Validation
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    $resume_path = null;
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === 0) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['resume']['type'], $allowed_types) && $_FILES['resume']['size'] <= $max_size) {
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
            $resume_filename = 'resume_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
            $resume_path = $upload_dir . $resume_filename;
            
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $resume_path)) {
                $resume_path = 'uploads/' . $resume_filename;
            } else {
                $errors[] = "Failed to upload resume. Please try again.";
            }
        } else {
            $errors[] = "Resume must be PDF or Word document and less than 5MB";
        }
    } else {
        $errors[] = "Please upload your resume";
    }
    
    if (empty($errors)) {
        // Save application to database
        $apply_sql = "INSERT INTO applications (job_id, job_seeker_id, full_name, email, phone, cover_letter, resume_path) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
        $apply_stmt = $conn->prepare($apply_sql);
        $apply_stmt->bind_param("iisssss", $job_id, $_SESSION['user_id'], $full_name, $email, $phone, $cover_letter, $resume_path);
        
        if ($apply_stmt->execute()) {
            $_SESSION['message'] = "Application submitted successfully!";
            redirect('my_applications.php');
        } else {
            $errors[] = "Failed to submit application. Please try again.";
        }
        $apply_stmt->close();
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <!-- Job Summary -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h4 class="mb-0">Applying for: <?php echo htmlspecialchars($job['title']); ?></h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Company:</strong> <?php echo htmlspecialchars($job['employer_name']); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Location:</strong> <?php echo htmlspecialchars($job['location']); ?>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <strong>Category:</strong> <?php echo htmlspecialchars($job['category_name']); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Salary:</strong> <?php echo htmlspecialchars($job['salary_range']); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Application Form -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Application Form</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : $_SESSION['user_name']; ?>" 
                                       required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : $_SESSION['user_email']; ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="resume" class="form-label">Upload Resume <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" id="resume" name="resume" 
                                       accept=".pdf,.doc,.docx" required>
                                <div class="form-text">Accepted formats: PDF, DOC, DOCX (Max 5MB)</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="cover_letter" class="form-label">Cover Letter</label>
                            <textarea class="form-control" id="cover_letter" name="cover_letter" 
                                      rows="6" placeholder="Tell the employer why you are a good fit for this position..."><?php echo isset($_POST['cover_letter']) ? htmlspecialchars($_POST['cover_letter']) : ''; ?></textarea>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="jobs.php" class="btn btn-secondary me-md-2">Cancel</a>
                            <button type="submit" class="btn btn-success">Submit Application</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>