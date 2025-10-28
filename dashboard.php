<?php
include '../includes/config.php';

// Check if user is logged in and is an employer
if (!isLoggedIn() || !isEmployer()) {
    redirect('../auth/login.php', 'Please login as an employer to access this page.');
}

// Get employer's job statistics
$employer_id = $_SESSION['user_id'];

// Total jobs posted
$total_jobs_stmt = $conn->prepare("SELECT COUNT(*) as total FROM jobs WHERE employer_id = ?");
$total_jobs_stmt->bind_param("i", $employer_id);
$total_jobs_stmt->execute();
$total_jobs_result = $total_jobs_stmt->get_result();
$total_jobs = $total_jobs_result->fetch_assoc()['total'];
$total_jobs_stmt->close();

// Total applications received
$total_apps_stmt = $conn->prepare("SELECT COUNT(*) as total FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.employer_id = ?");
$total_apps_stmt->bind_param("i", $employer_id);
$total_apps_stmt->execute();
$total_apps_result = $total_apps_stmt->get_result();
$total_apps = $total_apps_result->fetch_assoc()['total'];
$total_apps_stmt->close();

// Get recent jobs with application counts
$recent_jobs_sql = "SELECT j.*, COUNT(a.id) as application_count 
                    FROM jobs j 
                    LEFT JOIN applications a ON j.id = a.job_id 
                    WHERE j.employer_id = ? 
                    GROUP BY j.id 
                    ORDER BY j.created_at DESC 
                    LIMIT 5";
$recent_jobs_stmt = $conn->prepare($recent_jobs_sql);
$recent_jobs_stmt->bind_param("i", $employer_id);
$recent_jobs_stmt->execute();
$recent_jobs_result = $recent_jobs_stmt->get_result();
$recent_jobs = $recent_jobs_result->fetch_all(MYSQLI_ASSOC);
$recent_jobs_stmt->close();
?>
<?php include '../includes/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Employer Dashboard</h2>
        <a href="post_job.php" class="btn btn-primary">Post New Job</a>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-5">
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_jobs; ?></h4>
                            <p class="mb-0">Total Jobs Posted</p>
                        </div>
                        <i class="fas fa-briefcase fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_apps; ?></h4>
                            <p class="mb-0">Total Applications</p>
                        </div>
                        <i class="fas fa-file-alt fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $total_jobs > 0 ? round($total_apps / $total_jobs, 1) : 0; ?></h4>
                            <p class="mb-0">Avg. Applications per Job</p>
                        </div>
                        <i class="fas fa-chart-bar fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0">Active</h4>
                            <p class="mb-0">Account Status</p>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Jobs -->
    <div class="card">
        <div class="card-header bg-light">
            <h5 class="mb-0">Recent Job Postings</h5>
        </div>
        <div class="card-body">
            <?php if (empty($recent_jobs)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-briefcase fa-3x text-muted mb-3"></i>
                    <h5>No Jobs Posted Yet</h5>
                    <p class="text-muted">Start by posting your first job opening.</p>
                    <a href="post_job.php" class="btn btn-primary">Post a Job</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Job Title</th>
                                <th>Applications</th>
                                <th>Date Posted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_jobs as $job): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($job['title']); ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo $job['application_count']; ?> applications</span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($job['created_at'])); ?></td>
                                    <td>
                                        <a href="#" class="btn btn-sm btn-outline-primary">View Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-center mt-3">
                    <a href="#" class="btn btn-outline-primary">View All Jobs</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>