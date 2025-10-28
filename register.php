<?php
include '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = $_POST['user_type'];
    
    // Basic validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $errors[] = "Email already registered";
        }
        $stmt->close();
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Update to include admin
    if (empty($user_type) || !in_array($user_type, ['employer', 'job_seeker', 'admin'])) {
        $errors[] = "Please select a valid user type";
    }
    
    // Handle resume upload for job seekers only
    $resume_path = null;
    if ($user_type === 'job_seeker' && isset($_FILES['resume']) && $_FILES['resume']['error'] === 0) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['resume']['type'], $allowed_types) && $_FILES['resume']['size'] <= $max_size) {
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
            $resume_filename = 'resume_' . time() . '_' . uniqid() . '.' . $file_extension;
            $resume_path = $upload_dir . $resume_filename;
            
            if (!move_uploaded_file($_FILES['resume']['tmp_name'], $resume_path)) {
                $errors[] = "Failed to upload resume";
            } else {
                $resume_path = 'uploads/' . $resume_filename;
            }
        } else {
            $errors[] = "Resume must be a PDF or Word document and less than 5MB";
        }
    }
    
    // If no errors, register user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, user_type, resume_path) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $hashed_password, $user_type, $resume_path);
        
        if ($stmt->execute()) {
            // If admin registration, log them in directly
            if ($user_type === 'admin') {
                $admin_id = $stmt->insert_id;
                $_SESSION['user_id'] = $admin_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_type'] = 'admin';
                
                redirect('../admin/dashboard.php', 'Admin registration successful!');
            } else {
                $_SESSION['message'] = "Registration successful! Please login.";
                redirect('login.php');
            }
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
        $stmt->close();
    }
}

// Get user type from URL if provided
$user_type = isset($_GET['type']) && in_array($_GET['type'], ['employer', 'job_seeker', 'admin']) ? $_GET['type'] : '';
?>
<?php include '../includes/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h3 class="mb-0"><i class="fas fa-user-plus me-2"></i>Create an Account</h3>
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
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">I am a:</label>
                            <div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="user_type" id="job_seeker" value="job_seeker" <?php echo ($user_type === 'job_seeker' || (isset($_POST['user_type']) && $_POST['user_type'] === 'job_seeker')) ? 'checked' : ''; ?> required>
                                    <label class="form-check-label" for="job_seeker">
                                        <i class="fas fa-search me-1"></i>Job Seeker
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="user_type" id="employer" value="employer" <?php echo ($user_type === 'employer' || (isset($_POST['user_type']) && $_POST['user_type'] === 'employer')) ? 'checked' : ''; ?> required>
                                    <label class="form-check-label" for="employer">
                                        <i class="fas fa-building me-1"></i>Employer
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="user_type" id="admin" value="admin" <?php echo ($user_type === 'admin' || (isset($_POST['user_type']) && $_POST['user_type'] === 'admin')) ? 'checked' : ''; ?> required>
                                    <label class="form-check-label" for="admin">
                                        <i class="fas fa-user-shield me-1"></i>Admin
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div id="resume-field" class="mb-3" style="display: none;">
                            <label for="resume" class="form-label">Upload Resume (Optional)</label>
                            <input type="file" class="form-control" id="resume" name="resume" accept=".pdf,.doc,.docx">
                            <div class="form-text">Accepted formats: PDF, DOC, DOCX (Max 5MB)</div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus me-2"></i>Register
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p>Already have an account? <a href="login.php">Login here</a></p>
                        <p class="text-muted small">
                            <i class="fas fa-info-circle me-1"></i>
                            Admin access? <a href="admin_login.php">Admin Login</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Show/hide resume field based on user type
    document.addEventListener('DOMContentLoaded', function() {
        const jobSeekerRadio = document.getElementById('job_seeker');
        const employerRadio = document.getElementById('employer');
        const adminRadio = document.getElementById('admin');
        const resumeField = document.getElementById('resume-field');
        
        function toggleResumeField() {
            if (jobSeekerRadio.checked) {
                resumeField.style.display = 'block';
            } else {
                resumeField.style.display = 'none';
            }
        }
        
        jobSeekerRadio.addEventListener('change', toggleResumeField);
        employerRadio.addEventListener('change', toggleResumeField);
        adminRadio.addEventListener('change', toggleResumeField);
        
        // Initialize on page load
        toggleResumeField();
    });
</script>

<?php include '../includes/footer.php'; ?>