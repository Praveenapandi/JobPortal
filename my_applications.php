<?php
include '../includes/config.php';

// Check if user is logged in and is a job seeker
if (!isLoggedIn() || !isJobSeeker()) {
    redirect('../auth/login.php', 'Please login as a job seeker to access this page.');
}

// Get user's applications with all details
$sql = "SELECT a.*, a.full_name, a.email, a.phone, a.cover_letter, a.resume_path, 
               j.title, j.description, j.location, j.salary_range, 
               c.name as category_name, u.name as employer_name
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        JOIN categories c ON j.category_id = c.id
        JOIN users u ON j.employer_id = u.id
        WHERE a.job_seeker_id = ?
        ORDER BY a.applied_at DESC";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$applications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<?php include '../includes/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Job Applications</h2>
        <a href="jobs.php" class="btn btn-primary">
            <i class="fas fa-search me-1"></i>Browse More Jobs
        </a>
    </div>
    
    <?php if (empty($applications)): ?>
        <div class="card text-center py-5">
            <div class="card-body">
                <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                <h4>No Applications Yet</h4>
                <p class="text-muted mb-4">You haven't applied to any jobs yet.</p>
                <a href="jobs.php" class="btn btn-primary">
                    <i class="fas fa-search me-1"></i>Browse Jobs
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($applications as $application): ?>
                <div class="col-12 mb-4">
                    <div class="card h-100">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><?php echo htmlspecialchars($application['title']); ?></h5>
                            <div>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($application['category_name']); ?></span>
                                <small class="text-muted ms-2">
                                    <i class="fas fa-calendar me-1"></i>
                                    Applied: <?php echo date('M j, Y g:i A', strtotime($application['applied_at'])); ?>
                                </small>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <!-- Job Information -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <strong><i class="fas fa-building me-2 text-muted"></i>Company:</strong>
                                        <?php echo htmlspecialchars($application['employer_name']); ?>
                                    </div>
                                    <div class="mb-2">
                                        <strong><i class="fas fa-map-marker-alt me-2 text-muted"></i>Location:</strong>
                                        <?php echo htmlspecialchars($application['location']); ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <strong><i class="fas fa-dollar-sign me-2 text-muted"></i>Salary:</strong>
                                        <?php echo htmlspecialchars($application['salary_range']); ?>
                                    </div>
                                    <div class="mb-2">
                                        <strong><i class="fas fa-clock me-2 text-muted"></i>Applied Date:</strong>
                                        <?php echo date('F j, Y', strtotime($application['applied_at'])); ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Job Description -->
                            <div class="mb-4">
                                <strong><i class="fas fa-file-alt me-2 text-muted"></i>Job Description:</strong>
                                <p class="mt-2"><?php echo nl2br(htmlspecialchars($application['description'])); ?></p>
                            </div>

                            <!-- Applicant Details -->
                            <div class="application-details border-top pt-3">
                                <h6 class="mb-3"><i class="fas fa-user me-2 text-primary"></i>Your Application Details</h6>
                                
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong>Full Name:</strong><br>
                                        <?php echo htmlspecialchars($application['full_name']); ?>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Email:</strong><br>
                                        <?php echo htmlspecialchars($application['email']); ?>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Phone:</strong><br>
                                        <?php echo htmlspecialchars($application['phone']); ?>
                                    </div>
                                </div>

                                <!-- Cover Letter -->
                                <?php if (!empty($application['cover_letter'])): ?>
                                    <div class="mb-3">
                                        <strong>Cover Letter:</strong>
                                        <div class="border rounded p-3 mt-2 bg-light">
                                            <?php echo nl2br(htmlspecialchars($application['cover_letter'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Resume -->
                                <?php if (!empty($application['resume_path'])): ?>
                                    <div class="mb-3">
                                        <strong>Resume:</strong>
                                        <div class="mt-2">
                                            <a href="<?php echo BASE_URL . '/' . $application['resume_path']; ?>" 
                                               target="_blank" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-download me-1"></i>Download Resume
                                            </a>
                                            <span class="text-muted ms-2">
                                                <i class="fas fa-file me-1"></i>
                                                <?php 
                                                    $filename = basename($application['resume_path']);
                                                    echo htmlspecialchars($filename);
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        No resume attached to this application.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Application Status -->
                            <div class="application-status mt-4 pt-3 border-top">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-success fs-6">
                                            <i class="fas fa-check-circle me-1"></i>Application Submitted
                                        </span>
                                        <small class="text-muted ms-2">
                                            Your application has been sent to the employer.
                                        </small>
                                    </div>
                                    <div>
                                        <button class="btn btn-outline-secondary btn-sm" 
                                                onclick="window.print()">
                                            <i class="fas fa-print me-1"></i>Print
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Application Statistics -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Application Statistics</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h3 class="text-primary mb-0"><?php echo count($applications); ?></h3>
                                    <small class="text-muted">Total Applications</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h3 class="text-success mb-0"><?php echo count($applications); ?></h3>
                                    <small class="text-muted">Applications Sent</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h3 class="text-info mb-0">0</h3>
                                    <small class="text-muted">Under Review</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h3 class="text-warning mb-0">0</h3>
                                    <small class="text-muted">Interviews</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.application-details {
    background-color: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
}

.job-card {
    transition: transform 0.2s ease-in-out;
}

.job-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.badge {
    font-size: 0.8em;
}

.card-header {
    border-bottom: 2px solid #e9ecef;
}
</style>

<?php include '../includes/footer.php'; ?>