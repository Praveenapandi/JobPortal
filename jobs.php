<?php
include '../includes/config.php';

// Check if user is logged in and is a job seeker
if (!isLoggedIn() || !isJobSeeker()) {
    redirect('../auth/login.php', 'Please login as a job seeker to access this page.');
}

// Handle job application with resume upload
if (isset($_POST['apply_job'])) {
    $job_id = intval($_POST['job_id']);
    
    // Check if already applied
    $check_stmt = $conn->prepare("SELECT id FROM applications WHERE job_id = ? AND job_seeker_id = ?");
    $check_stmt->bind_param("ii", $job_id, $_SESSION['user_id']);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $_SESSION['message'] = "You have already applied for this job.";
    } else {
        $resume_path = null;
        
        // Handle resume upload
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
                    $_SESSION['message'] = "Failed to upload resume. Please try again.";
                    redirect('jobs.php');
                }
            } else {
                $_SESSION['message'] = "Resume must be PDF or Word document and less than 5MB";
                redirect('jobs.php');
            }
        } else {
            $_SESSION['message'] = "Please upload your resume to apply for this job.";
            redirect('jobs.php');
        }
        
        // Apply for job with resume
        $apply_stmt = $conn->prepare("INSERT INTO applications (job_id, job_seeker_id, resume_path) VALUES (?, ?, ?)");
        $apply_stmt->bind_param("iis", $job_id, $_SESSION['user_id'], $resume_path);
        
        if ($apply_stmt->execute()) {
            $_SESSION['message'] = "Application submitted successfully with your resume!";
        } else {
            $_SESSION['message'] = "Failed to apply for job. Please try again.";
        }
        $apply_stmt->close();
    }
    $check_stmt->close();
    redirect('jobs.php');
}

// Get filter parameters with proper initialization
$category_filter = isset($_GET['category']) && $_GET['category'] !== '' ? intval($_GET['category']) : '';
$location_filter = isset($_GET['location']) ? trim($_GET['location']) : '';
$keyword_filter = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// Build query with filters
$sql = "SELECT j.*, c.name as category_name, u.name as employer_name, 
               (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id AND a.job_seeker_id = ?) as has_applied
        FROM jobs j 
        JOIN categories c ON j.category_id = c.id 
        JOIN users u ON j.employer_id = u.id 
        WHERE 1=1";
        
$params = [$_SESSION['user_id']];
$types = "i";

if (!empty($category_filter)) {
    $sql .= " AND j.category_id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

if (!empty($location_filter)) {
    $sql .= " AND j.location LIKE ?";
    $params[] = "%$location_filter%";
    $types .= "s";
}

if (!empty($keyword_filter)) {
    $sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR j.skills_required LIKE ?)";
    $params[] = "%$keyword_filter%";
    $params[] = "%$keyword_filter%";
    $params[] = "%$keyword_filter%";
    $types .= "sss";
}

$sql .= " ORDER BY j.created_at DESC";

// Prepare and execute query
$jobs = [];
if ($stmt = $conn->prepare($sql)) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $jobs = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Get categories for filter dropdown
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);
?>
<?php include '../includes/header.php'; ?>

<div class="container py-4">
    <div class="row">
        <div class="col-md-3">
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form id="filter-form" method="GET">
                        <div class="mb-3">
                            <label for="keyword" class="form-label">Keyword</label>
                            <input type="text" class="form-control" id="keyword" name="keyword" value="<?php echo htmlspecialchars($keyword_filter); ?>" placeholder="Job title, description...">
                        </div>
                        
                        <div class="mb-3">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location" value="<?php echo htmlspecialchars($location_filter); ?>" placeholder="City, State...">
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                        <a href="jobs.php" class="btn btn-outline-secondary w-100 mt-2">Clear Filters</a>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-9">
            <!-- Job Listings -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Available Jobs</h2>
                <span class="text-muted"><?php echo count($jobs); ?> jobs found</span>
            </div>
            
            <?php if (empty($jobs)): ?>
                <div class="card text-center py-5">
                    <div class="card-body">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h4>No jobs found</h4>
                        <p class="text-muted">Try adjusting your filters or search criteria.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($jobs as $job): ?>
                    <div class="card job-card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-primary"><?php echo htmlspecialchars($job['category_name']); ?></span>
                                <small class="text-muted"><?php echo date('M j, Y', strtotime($job['created_at'])); ?></small>
                            </div>
                            
                            <h4 class="card-title"><?php echo htmlspecialchars($job['title']); ?></h4>
                            <p class="card-text"><?php echo htmlspecialchars($job['description']); ?></p>
                            
                            <div class="job-meta mb-3">
                                <div class="d-flex flex-wrap gap-3">
                                    <small><i class="fas fa-map-marker-alt text-muted me-1"></i> <?php echo htmlspecialchars($job['location']); ?></small>
                                    <small><i class="fas fa-dollar-sign text-muted me-1"></i> <?php echo htmlspecialchars($job['salary_range']); ?></small>
                                    <small><i class="fas fa-briefcase text-muted me-1"></i> <?php echo htmlspecialchars($job['employer_name']); ?></small>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted"><strong>Skills Required:</strong> <?php echo htmlspecialchars($job['skills_required']); ?></small>
                                </div>
                            </div>
                            
                           <div class="d-flex justify-content-between align-items-center">
                            <?php if ($job['has_applied']): ?>
                                <span class="badge bg-success"><i class="fas fa-check me-1"></i> Applied</span>
                            <?php else: ?>
                                <a href="apply_job.php?job_id=<?php echo $job['id']; ?>" class="btn btn-success btn-sm">Apply Now</a>
                            <?php endif; ?>
                            <a href="#" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#jobModal<?php echo $job['id']; ?>">View Details</a>
                        </div>
                        </div>
                    </div>
                    
                    <!-- Apply Job Modal with Resume Upload -->
                    <div class="modal fade" id="applyModal<?php echo $job['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Apply for: <?php echo htmlspecialchars($job['title']); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="modal-body">
                                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                        
                                        <div class="mb-3">
                                            <label for="resume" class="form-label">Upload Your Resume <span class="text-danger">*</span></label>
                                            <input type="file" class="form-control" id="resume" name="resume" accept=".pdf,.doc,.docx" required>
                                            <div class="form-text">
                                                Accepted formats: PDF, DOC, DOCX (Max 5MB)
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="apply_job" class="btn btn-success">Submit Application</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Job Details Modal -->
                    <div class="modal fade" id="jobModal<?php echo $job['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title"><?php echo htmlspecialchars($job['title']); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Company:</strong> <?php echo htmlspecialchars($job['employer_name']); ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Location:</strong> <?php echo htmlspecialchars($job['location']); ?>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <strong>Category:</strong> <?php echo htmlspecialchars($job['category_name']); ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Salary:</strong> <?php echo htmlspecialchars($job['salary_range']); ?>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Skills Required:</strong>
                                        <p><?php echo htmlspecialchars($job['skills_required']); ?></p>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Job Description:</strong>
                                        <p><?php echo nl2br(htmlspecialchars($job['description'])); ?></p>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <?php if (!$job['has_applied']): ?>
                                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#applyModal<?php echo $job['id']; ?>">Apply Now</button>
                                    <?php else: ?>
                                        <span class="badge bg-success fs-6"><i class="fas fa-check me-1"></i> Applied</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>