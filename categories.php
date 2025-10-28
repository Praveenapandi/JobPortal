<?php
include '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php', 'Please login as admin to access this page.');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    
    if (isset($_POST['add_category'])) {
        // Add new category
        $name = trim($_POST['name']);
        
        if (empty($name)) {
            $errors[] = "Category name is required";
        } else {
            // Check if category already exists
            $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $errors[] = "Category already exists";
            } else {
                $stmt->close();
                $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->bind_param("s", $name);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Category added successfully!";
                    redirect('categories.php');
                } else {
                    $errors[] = "Failed to add category";
                }
            }
            $stmt->close();
        }
    }
    
    if (isset($_POST['edit_category'])) {
        // Edit category
        $category_id = $_POST['category_id'];
        $name = trim($_POST['name']);
        
        if (empty($name)) {
            $errors[] = "Category name is required";
        } else {
            // Check if category already exists for other categories
            $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
            $stmt->bind_param("si", $name, $category_id);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $errors[] = "Category name already exists";
            } else {
                $stmt->close();
                $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
                $stmt->bind_param("si", $name, $category_id);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Category updated successfully!";
                    redirect('categories.php');
                } else {
                    $errors[] = "Failed to update category";
                }
            }
            $stmt->close();
        }
    }
    
    if (isset($_POST['delete_category'])) {
        // Delete category
        $category_id = $_POST['category_id'];
        
        // Check if category is being used in jobs
        $stmt = $conn->prepare("SELECT COUNT(*) as job_count FROM jobs WHERE category_id = ?");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $job_count = $result->fetch_assoc()['job_count'];
        $stmt->close();
        
        if ($job_count > 0) {
            $errors[] = "Cannot delete category. It is being used by $job_count job(s).";
        } else {
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->bind_param("i", $category_id);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "Category deleted successfully!";
                redirect('categories.php');
            } else {
                $errors[] = "Failed to delete category";
            }
            $stmt->close();
        }
    }
}

// Get current page for pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 5;
$offset = ($page - 1) * $records_per_page;

// Get total categories count
$total_categories = getTotalCount($conn, 'categories');

// Get categories for current page
$categories = getCategories($conn, $offset, $records_per_page);

$page_title = "Manage Categories";
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
            <div class="position-sticky pt-3">
                <div class="sidebar-header text-center py-4">
                    <h4 class="text-white">
                        <i class="fas fa-user-shield me-2"></i>Admin Panel
                    </h4>
                </div>
                
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link text-white" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="users.php">
                            <i class="fas fa-users me-2"></i>
                            Manage Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="jobs.php">
                            <i class="fas fa-briefcase me-2"></i>
                            Manage Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active text-white" href="categories.php">
                            <i class="fas fa-tags me-2"></i>
                            Manage Categories
                        </a>
                    </li>
                    <li class="nav-item mt-4">
                        <a class="nav-link text-warning" href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-tags me-2"></i>Manage Categories
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="fas fa-plus me-1"></i>Add New Category
                    </button>
                </div>
            </div>

            <!-- Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $_SESSION['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['message']); ?>
            <?php endif; ?>

            <!-- Categories Table -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-list me-2"></i>Categories List (<?php echo $total_categories; ?> total)
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Job Count</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($categories->num_rows > 0): ?>
                                    <?php while($category = $categories->fetch_assoc()): 
                                        $job_count = getJobCountByCategory($conn, $category['id']);
                                    ?>
                                    <tr>
                                        <td><?php echo $category['id']; ?></td>
                                        <td><?php echo htmlspecialchars($category['name']); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $job_count; ?> jobs</span>
                                        </td>
                                        <td>
                                            <button class="btn btn-warning btn-sm edit-category-btn" 
                                                    data-id="<?php echo $category['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($category['name']); ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="btn btn-danger btn-sm delete-category-btn" 
                                                    data-id="<?php echo $category['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($category['name']); ?>"
                                                    data-job_count="<?php echo $job_count; ?>">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">No categories found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php echo createPagination($conn, 'categories', $page, $records_per_page, 'categories.php'); ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-tag me-2"></i>Add New Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" name="add_category">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="edit_category_id" name="category_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning" name="edit_category">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Category Modal -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="delete_category_id" name="category_id">
                <div class="modal-body">
                    <p>Are you sure you want to delete category: <strong id="delete_category_name"></strong>?</p>
                    <p id="delete_warning_message" class="text-danger"></p>
                    <p class="text-danger">This action cannot be undone!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" name="delete_category">Delete Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<style>
.sidebar {
    min-height: 100vh;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
}
.sidebar .nav-link {
    padding: 15px 20px;
    border-radius: 5px;
    margin: 5px 10px;
    transition: all 0.3s;
}
.sidebar .nav-link:hover {
    background-color: rgba(255,255,255,0.1);
    transform: translateX(5px);
}
.sidebar .nav-link.active {
    background-color: #0d6efd;
}
</style>

<script>
// Edit category functionality
document.querySelectorAll('.edit-category-btn').forEach(button => {
    button.addEventListener('click', function() {
        const categoryId = this.dataset.id;
        const categoryName = this.dataset.name;
        
        document.getElementById('edit_category_id').value = categoryId;
        document.getElementById('edit_name').value = categoryName;
        
        const editModal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
        editModal.show();
    });
});

// Delete category functionality
document.querySelectorAll('.delete-category-btn').forEach(button => {
    button.addEventListener('click', function() {
        const categoryId = this.dataset.id;
        const categoryName = this.dataset.name;
        const jobCount = this.dataset.job_count;
        
        document.getElementById('delete_category_id').value = categoryId;
        document.getElementById('delete_category_name').textContent = categoryName;
        
        let warningMessage = '';
        if (jobCount > 0) {
            warningMessage = `Warning: This category has ${jobCount} job(s). Deleting it will affect those jobs.`;
        }
        document.getElementById('delete_warning_message').textContent = warningMessage;
        
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteCategoryModal'));
        deleteModal.show();
    });
});
</script>

<?php
// Helper functions
function getTotalCount($conn, $table) {
    $result = $conn->query("SELECT COUNT(*) as total FROM $table");
    return $result->fetch_assoc()['total'];
}

function getCategories($conn, $offset, $limit) {
    $stmt = $conn->prepare("SELECT * FROM categories ORDER BY name LIMIT ?, ?");
    $stmt->bind_param("ii", $offset, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function getJobCountByCategory($conn, $category_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as job_count FROM jobs WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['job_count'];
}

function createPagination($conn, $table, $current_page, $per_page, $url) {
    $total_records = getTotalCount($conn, $table);
    $total_pages = ceil($total_records / $per_page);
    
    if ($total_pages <= 1) return '';
    
    $pagination = '<nav><ul class="pagination justify-content-center">';
    
    // Previous button
    if ($current_page > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="'.$url.'?page='.($current_page-1).'">Previous</a></li>';
    }
    
    // Page numbers
    for ($i = 1; $i <= $total_pages; $i++) {
        $active = $i == $current_page ? ' active' : '';
        $pagination .= '<li class="page-item'.$active.'"><a class="page-link" href="'.$url.'?page='.$i.'">'.$i.'</a></li>';
    }
    
    // Next button
    if ($current_page < $total_pages) {
        $pagination .= '<li class="page-item"><a class="page-link" href="'.$url.'?page='.($current_page+1).'">Next</a></li>';
    }
    
    $pagination .= '</ul></nav>';
    return $pagination;
}
?>