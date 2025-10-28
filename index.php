<?php include 'includes/config.php'; ?>
<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">Find Your Dream Job Today</h1>
                <p class="lead mb-4">Connect with top employers and discover opportunities that match your skills and aspirations.</p>
                <?php if (!isLoggedIn()): ?>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="auth/register.php?type=job_seeker" class="btn btn-light btn-lg">Find Jobs</a>
                        <a href="auth/register.php?type=employer" class="btn btn-outline-light btn-lg">Post Jobs</a>
                    </div>
                <?php else: ?>
                    <?php if (isJobSeeker()): ?>
                        <a href="job_seeker/jobs.php" class="btn btn-light btn-lg">Browse Jobs</a>
                    <?php else: ?>
                        <a href="employer/post_job.php" class="btn btn-light btn-lg">Post a Job</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="col-lg-6 text-center">
                <img src="https://cdn.pixabay.com/photo/2018/03/10/12/00/paper-3213924_1280.jpg" alt="Job Search" class="img-fluid rounded-3">
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col">
                <h2 class="fw-bold">Why Choose JobPortal?</h2>
                <p class="text-muted">We provide the best platform for job seekers and employers</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-primary bg-opacity-10 text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                            <i class="fas fa-search fa-2x"></i>
                        </div>
                        <h5>Easy Job Search</h5>
                        <p class="text-muted">Find jobs that match your skills and preferences with our advanced search filters.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-success bg-opacity-10 text-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                            <i class="fas fa-briefcase fa-2x"></i>
                        </div>
                        <h5>Top Employers</h5>
                        <p class="text-muted">Connect with reputable companies and discover exciting career opportunities.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-info bg-opacity-10 text-info rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                            <i class="fas fa-chart-line fa-2x"></i>
                        </div>
                        <h5>Career Growth</h5>
                        <p class="text-muted">Access resources and opportunities to advance your career and skills.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Jobs Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row mb-4">
            <div class="col">
                <h2 class="fw-bold">Recent Job Postings</h2>
                <p class="text-muted">Check out the latest opportunities</p>
            </div>
            <div class="col-auto">
                <a href="job_seeker/jobs.php" class="btn btn-outline-primary">View All Jobs</a>
            </div>
        </div>
        <div class="row g-4">
            <?php
            // Fetch recent jobs
            $sql = "SELECT j.*, c.name as category_name, u.name as employer_name 
                    FROM jobs j 
                    JOIN categories c ON j.category_id = c.id 
                    JOIN users u ON j.employer_id = u.id 
                    ORDER BY j.created_at DESC LIMIT 6";
            $result = $conn->query($sql);
            
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo '
                    <div class="col-md-6 col-lg-4">
                        <div class="card job-card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="badge bg-primary">' . $row['category_name'] . '</span>
                                    <small class="text-muted">' . date('M j, Y', strtotime($row['created_at'])) . '</small>
                                </div>
                                <h5 class="card-title">' . $row['title'] . '</h5>
                                <p class="card-text text-muted">' . substr($row['description'], 0, 100) . '...</p>
                                <div class="job-meta mb-3">
                                    <div class="d-flex flex-wrap gap-2">
                                        <small><i class="fas fa-map-marker-alt text-muted me-1"></i> ' . $row['location'] . '</small>
                                        <small><i class="fas fa-dollar-sign text-muted me-1"></i> ' . $row['salary_range'] . '</small>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">By: ' . $row['employer_name'] . '</small>
                                    <a href="job_seeker/jobs.php" class="btn btn-sm btn-outline-primary">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>';
                }
            } else {
                echo '<div class="col-12 text-center py-4"><p class="text-muted">No jobs posted yet.</p></div>';
            }
            ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>