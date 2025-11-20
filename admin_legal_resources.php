<?php
// admin_legal_resources.php
session_start();
require_once __DIR__ . "/classes/Database.php";

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// Initialize messages
$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_resource':
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $content = trim($_POST['content']);
                $category = $_POST['category'];
                $type = $_POST['type'];
                $visibility = $_POST['visibility'];
                $priority = $_POST['priority'];
                $tags = trim($_POST['tags']);
                $external_url = trim($_POST['external_url']);
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                
                if (empty($title) || empty($content)) {
                    $error_message = "Title and content are required fields.";
                } else {
                    $stmt = $conn->prepare("INSERT INTO legal_resources (title, description, content, category, type, external_url, author_id, visibility, priority, tags, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssssisssi", $title, $description, $content, $category, $type, $external_url, $_SESSION['user_id'], $visibility, $priority, $tags, $is_featured);
                    
                    if ($stmt->execute()) {
                        $success_message = "Legal resource added successfully!";
                    } else {
                        $error_message = "Failed to add resource: " . $conn->error;
                    }
                    $stmt->close();
                }
                break;
                
            case 'edit_resource':
                $resource_id = intval($_POST['resource_id']);
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $content = trim($_POST['content']);
                $category = $_POST['category'];
                $type = $_POST['type'];
                $visibility = $_POST['visibility'];
                $priority = $_POST['priority'];
                $tags = trim($_POST['tags']);
                $external_url = trim($_POST['external_url']);
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($title) || empty($content)) {
                    $error_message = "Title and content are required fields.";
                } else {
                    $stmt = $conn->prepare("UPDATE legal_resources SET title=?, description=?, content=?, category=?, type=?, external_url=?, visibility=?, priority=?, tags=?, is_featured=?, is_active=?, updated_at=CURRENT_TIMESTAMP WHERE id=?");
                    $stmt->bind_param("sssssssssiii", $title, $description, $content, $category, $type, $external_url, $visibility, $priority, $tags, $is_featured, $is_active, $resource_id);
                    
                    if ($stmt->execute()) {
                        $success_message = "Legal resource updated successfully!";
                    } else {
                        $error_message = "Failed to update resource: " . $conn->error;
                    }
                    $stmt->close();
                }
                break;
                
            case 'delete_resource':
                $resource_id = intval($_POST['resource_id']);
                $stmt = $conn->prepare("DELETE FROM legal_resources WHERE id=?");
                $stmt->bind_param("i", $resource_id);
                
                if ($stmt->execute()) {
                    $success_message = "Legal resource deleted successfully!";
                } else {
                    $error_message = "Failed to delete resource: " . $conn->error;
                }
                $stmt->close();
                break;
                
            case 'toggle_status':
                $resource_id = intval($_POST['resource_id']);
                $stmt = $conn->prepare("UPDATE legal_resources SET is_active = NOT is_active WHERE id=?");
                $stmt->bind_param("i", $resource_id);
                
                if ($stmt->execute()) {
                    $success_message = "Resource status updated successfully!";
                } else {
                    $error_message = "Failed to update resource status: " . $conn->error;
                }
                $stmt->close();
                break;
        }
    }
}

// Get resource for editing if requested
$edit_resource = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM legal_resources WHERE id=?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $edit_resource = $result->fetch_assoc();
    }
    $stmt->close();
}

// Get all resources with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR description LIKE ? OR tags LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'sss';
}

if (!empty($category_filter)) {
    $where_conditions[] = "category = ?";
    $params[] = $category_filter;
    $param_types .= 's';
}

if ($status_filter !== '') {
    $where_conditions[] = "is_active = ?";
    $params[] = $status_filter;
    $param_types .= 'i';
}

$where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM legal_resources $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$total_resources = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_resources / $per_page);
$count_stmt->close();

// Get resources
$sql = "SELECT lr.*, u.full_name as author_name 
        FROM legal_resources lr 
        LEFT JOIN users u ON lr.author_id = u.id 
        $where_clause 
        ORDER BY lr.created_at DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$params[] = $per_page;
$params[] = $offset;
$param_types .= 'ii';

if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$resources_result = $stmt->get_result();
$resources = [];
while ($row = $resources_result->fetch_assoc()) {
    $resources[] = $row;
}
$stmt->close();

// Get statistics
$stats = [
    'total_resources' => $conn->query("SELECT COUNT(*) as count FROM legal_resources")->fetch_assoc()['count'],
    'active_resources' => $conn->query("SELECT COUNT(*) as count FROM legal_resources WHERE is_active = 1")->fetch_assoc()['count'],
    'featured_resources' => $conn->query("SELECT COUNT(*) as count FROM legal_resources WHERE is_featured = 1")->fetch_assoc()['count'],
    'total_views' => $conn->query("SELECT SUM(view_count) as total FROM legal_resources")->fetch_assoc()['total'] ?? 0,
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Legal Help Center Management | MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6c5ce7;
            --primary-light: #7c6ce9;
            --secondary: #a29bfe;
            --success: #00b894;
            --danger: #d63031;
            --warning: #fdcb6e;
            --info: #0984e3;
            --dark-bg: #121826;
            --dark-card: #1a2236;
            --dark-border: #2a3449;
            --text-primary: #f8f9fa;
            --text-secondary: #adb5bd;
            --sidebar-width: 280px;
            --header-height: 70px;
            --border-radius: 12px;
            --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--dark-card);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: var(--transition);
            z-index: 1000;
            border-right: 1px solid var(--dark-border);
        }

        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid var(--dark-border);
        }

        .sidebar-header h3 {
            font-weight: 700;
            font-size: 1.5rem;
            margin: 0;
            color: var(--primary-light);
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin: 4px 12px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 8px;
            transition: var(--transition);
            font-weight: 500;
        }

        .nav-link:hover, .nav-link.active {
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            color: white;
            transform: translateX(4px);
        }

        .nav-link i {
            width: 20px;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 0;
        }

        .header {
            background: var(--dark-card);
            height: var(--header-height);
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--box-shadow);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--dark-border);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .content {
            padding: 30px;
        }

        /* Cards */
        .card {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }

        .card-header {
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            border-bottom: 1px solid var(--dark-border);
            padding: 20px;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }

        .card-header h5 {
            margin: 0;
            color: white;
            font-weight: 600;
        }

        .card-body {
            padding: 24px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--dark-card);
            border-radius: var(--border-radius);
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border: 1px solid var(--dark-border);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.blue { background: linear-gradient(135deg, var(--info), #74b9ff); }
        .stat-icon.green { background: linear-gradient(135deg, var(--success), #55efc4); }
        .stat-icon.purple { background: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .stat-icon.orange { background: linear-gradient(135deg, var(--warning), #fab1a0); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        /* Forms */
        .form-control, .form-select {
            background: var(--dark-bg);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
            border-radius: 8px;
            padding: 12px;
        }

        .form-control:focus, .form-select:focus {
            background: var(--dark-bg);
            border-color: var(--primary);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(108, 92, 231, 0.25);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        /* Buttons */
        .btn {
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: var(--transition);
            border: none;
        }

        .btn-primary {
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(90deg, var(--primary-light), var(--secondary));
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(108, 92, 231, 0.3);
        }

        .btn-success { background: var(--success); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-warning { background: var(--warning); color: white; }
        .btn-info { background: var(--info); color: white; }

        .btn-success:hover { background: #00a382; transform: translateY(-2px); }
        .btn-danger:hover { background: #c02a2a; transform: translateY(-2px); }
        .btn-warning:hover { background: #e1a85a; transform: translateY(-2px); }
        .btn-info:hover { background: #0875d1; transform: translateY(-2px); }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.875rem;
        }

        /* Table */
        .table-dark {
            background: var(--dark-card);
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .table-dark th {
            background: var(--dark-bg);
            border-color: var(--dark-border);
            color: var(--text-primary);
            font-weight: 600;
        }

        .table-dark td {
            border-color: var(--dark-border);
            color: var(--text-secondary);
        }

        /* Badges */
        .badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge-primary { background: var(--primary); }
        .badge-success { background: var(--success); }
        .badge-danger { background: var(--danger); }
        .badge-warning { background: var(--warning); }
        .badge-info { background: var(--info); }

        /* Alerts */
        .alert {
            border-radius: var(--border-radius);
            border: none;
            padding: 16px 20px;
            margin-bottom: 24px;
        }

        .alert-success {
            background: rgba(0, 184, 148, 0.15);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background: rgba(214, 48, 49, 0.15);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Pagination */
        .pagination .page-link {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        .pagination .page-link:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .pagination .page-item.active .page-link {
            background: var(--primary);
            border-color: var(--primary);
        }

        /* Resource item styles */
        .resource-item {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 20px;
            transition: var(--transition);
        }

        .resource-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }

        .resource-meta {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .resource-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Search and filter bar */
        .filter-bar {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 24px;
        }

        /* Form check styling */
        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .form-check-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(108, 92, 231, 0.25);
        }

        /* Modal styling */
        .modal-content {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
        }

        .modal-header {
            border-bottom: 1px solid var(--dark-border);
        }

        .modal-footer {
            border-top: 1px solid var(--dark-border);
        }

        .close {
            color: var(--text-primary);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-scale-balanced"></i> MyCourtConnect</h3>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="admin_dashboard.php" class="nav-link">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_lawyers.php" class="nav-link">
                        <i class="fas fa-gavel"></i> Lawyer Management
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_clients.php" class="nav-link">
                        <i class="fas fa-users"></i> Client Management
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_students.php" class="nav-link">
                        <i class="fas fa-graduation-cap"></i> Apprentice Management
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_legal_resources.php" class="nav-link active">
                        <i class="fas fa-book-open"></i> Legal Help Center
                    </a>
                </div>
                <div class="nav-item mt-4">
                    <a href="logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <header class="header">
                <h4><i class="fas fa-book-open me-2"></i>Legal Help Center Management</h4>
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
                    </div>
                    <span>Welcome, <?= htmlspecialchars($_SESSION['name']) ?></span>
                </div>
            </header>

            <!-- Content -->
            <div class="content">
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
                    </div>
                <?php endif; ?>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue">
                            <i class="fas fa-book"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?= $stats['total_resources'] ?></div>
                            <div class="stat-label">Total Resources</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon green">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?= $stats['active_resources'] ?></div>
                            <div class="stat-label">Active Resources</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon purple">
                            <i class="fas fa-star"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?= $stats['featured_resources'] ?></div>
                            <div class="stat-label">Featured Resources</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon orange">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?= number_format($stats['total_views']) ?></div>
                            <div class="stat-label">Total Views</div>
                        </div>
                    </div>
                </div>

                <!-- Add Resource Button -->
                <div class="mb-4">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addResourceModal">
                        <i class="fas fa-plus"></i> Add New Resource
                    </button>
                </div>

                <!-- Search and Filter Bar -->
                <div class="filter-bar">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="search" placeholder="Search resources..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="category" class="form-select">
                                <option value="">All Categories</option>
                                <option value="Legal Forms" <?= $category_filter === 'Legal Forms' ? 'selected' : '' ?>>Legal Forms</option>
                                <option value="Guides" <?= $category_filter === 'Guides' ? 'selected' : '' ?>>Guides</option>
                                <option value="Court Procedures" <?= $category_filter === 'Court Procedures' ? 'selected' : '' ?>>Court Procedures</option>
                                <option value="Rights Information" <?= $category_filter === 'Rights Information' ? 'selected' : '' ?>>Rights Information</option>
                                <option value="FAQs" <?= $category_filter === 'FAQs' ? 'selected' : '' ?>>FAQs</option>
                                <option value="Case Studies" <?= $category_filter === 'Case Studies' ? 'selected' : '' ?>>Case Studies</option>
                                <option value="Legal Templates" <?= $category_filter === 'Legal Templates' ? 'selected' : '' ?>>Legal Templates</option>
                                <option value="Other" <?= $category_filter === 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="1" <?= $status_filter === '1' ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= $status_filter === '0' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Filter
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Resources List -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> Legal Resources (<?= $total_resources ?> total)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($resources)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-folder-open fa-3x text-secondary mb-3"></i>
                                <h5>No resources found</h5>
                                <p class="text-secondary">Try adjusting your search criteria or add some resources.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($resources as $resource): ?>
                                <div class="resource-item">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="mb-0"><?= htmlspecialchars($resource['title']) ?></h6>
                                        <div class="resource-actions">
                                            <a href="?edit=<?= $resource['id'] ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Toggle resource status?')">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="resource_id" value="<?= $resource['id'] ?>">
                                                <button type="submit" class="btn btn-sm <?= $resource['is_active'] ? 'btn-danger' : 'btn-success' ?>">
                                                    <i class="fas <?= $resource['is_active'] ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                                    <?= $resource['is_active'] ? 'Deactivate' : 'Activate' ?>
                                                </button>
                                            </form>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this resource?')">
                                                <input type="hidden" name="action" value="delete_resource">
                                                <input type="hidden" name="resource_id" value="<?= $resource['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    
                                    <div class="resource-meta">
                                        <span class="badge badge-primary"><?= htmlspecialchars($resource['category']) ?></span>
                                        <span class="badge badge-info"><?= htmlspecialchars($resource['type']) ?></span>
                                        <span class="badge badge-<?= $resource['priority'] === 'Critical' ? 'danger' : ($resource['priority'] === 'High' ? 'warning' : 'success') ?>">
                                            <?= htmlspecialchars($resource['priority']) ?>
                                        </span>
                                        <span class="badge <?= $resource['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                                            <?= $resource['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                        <?php if ($resource['is_featured']): ?>
                                            <span class="badge" style="background: gold; color: black;">
                                                <i class="fas fa-star"></i> Featured
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <p class="text-secondary mb-2"><?= htmlspecialchars($resource['description']) ?></p>
                                    
                                    <small class="text-secondary">
                                        <i class="fas fa-user"></i> By <?= htmlspecialchars($resource['author_name']) ?> |
                                        <i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($resource['created_at'])) ?> |
                                        <i class="fas fa-eye"></i> <?= number_format($resource['view_count']) ?> views
                                    </small>
                                </div>
                            <?php endforeach; ?>

                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <nav aria-label="Resources pagination" class="mt-4">
                                    <ul class="pagination justify-content-center">
                                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category_filter) ?>&status=<?= urlencode($status_filter) ?>">Previous</a>
                                        </li>
                                        
                                        <?php for ($i = max(1, $page - 3); $i <= min($total_pages, $page + 3); $i++): ?>
                                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category_filter) ?>&status=<?= urlencode($status_filter) ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category_filter) ?>&status=<?= urlencode($status_filter) ?>">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Resource Modal -->
    <div class="modal fade" id="addResourceModal" tabindex="-1" aria-labelledby="addResourceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addResourceModalLabel">
                            <i class="fas fa-plus"></i> Add New Legal Resource
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_resource">
                        
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="title" class="form-label">Title *</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            
                            <div class="col-12">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="category" class="form-label">Category</label>
                                <select class="form-select" id="category" name="category">
                                    <option value="Legal Forms">Legal Forms</option>
                                    <option value="Guides">Guides</option>
                                    <option value="Court Procedures">Court Procedures</option>
                                    <option value="Rights Information">Rights Information</option>
                                    <option value="FAQs">FAQs</option>
                                    <option value="Case Studies">Case Studies</option>
                                    <option value="Legal Templates">Legal Templates</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="type" class="form-label">Type</label>
                                <select class="form-select" id="type" name="type">
                                    <option value="Article">Article</option>
                                    <option value="Document">Document</option>
                                    <option value="Video">Video</option>
                                    <option value="Audio">Audio</option>
                                    <option value="Link">Link</option>
                                    <option value="PDF">PDF</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="visibility" class="form-label">Visibility</label>
                                <select class="form-select" id="visibility" name="visibility">
                                    <option value="Public">Public</option>
                                    <option value="Lawyers Only">Lawyers Only</option>
                                    <option value="Students Only">Students Only</option>
                                    <option value="Private">Private</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="priority" class="form-label">Priority</label>
                                <select class="form-select" id="priority" name="priority">
                                    <option value="Low">Low</option>
                                    <option value="Medium" selected>Medium</option>
                                    <option value="High">High</option>
                                    <option value="Critical">Critical</option>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <label for="external_url" class="form-label">External URL (Optional)</label>
                                <input type="url" class="form-control" id="external_url" name="external_url">
                            </div>
                            
                            <div class="col-12">
                                <label for="tags" class="form-label">Tags (comma-separated)</label>
                                <input type="text" class="form-control" id="tags" name="tags" placeholder="e.g., legal forms, contracts, court">
                            </div>
                            
                            <div class="col-12">
                                <label for="content" class="form-label">Content *</label>
                                <textarea class="form-control" id="content" name="content" rows="8" required></textarea>
                            </div>
                            
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured">
                                    <label class="form-check-label" for="is_featured">
                                        <i class="fas fa-star text-warning"></i> Mark as Featured
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Resource
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Resource Modal -->
    <?php if ($edit_resource): ?>
    <div class="modal fade show" id="editResourceModal" tabindex="-1" aria-labelledby="editResourceModalLabel" style="display: block;" aria-modal="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editResourceModalLabel">
                            <i class="fas fa-edit"></i> Edit Legal Resource
                        </h5>
                        <a href="admin_legal_resources.php" class="btn-close" style="text-decoration: none;"></a>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_resource">
                        <input type="hidden" name="resource_id" value="<?= $edit_resource['id'] ?>">
                        
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="edit_title" class="form-label">Title *</label>
                                <input type="text" class="form-control" id="edit_title" name="title" value="<?= htmlspecialchars($edit_resource['title']) ?>" required>
                            </div>
                            
                            <div class="col-12">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="3"><?= htmlspecialchars($edit_resource['description']) ?></textarea>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="edit_category" class="form-label">Category</label>
                                <select class="form-select" id="edit_category" name="category">
                                    <option value="Legal Forms" <?= $edit_resource['category'] === 'Legal Forms' ? 'selected' : '' ?>>Legal Forms</option>
                                    <option value="Guides" <?= $edit_resource['category'] === 'Guides' ? 'selected' : '' ?>>Guides</option>
                                    <option value="Court Procedures" <?= $edit_resource['category'] === 'Court Procedures' ? 'selected' : '' ?>>Court Procedures</option>
                                    <option value="Rights Information" <?= $edit_resource['category'] === 'Rights Information' ? 'selected' : '' ?>>Rights Information</option>
                                    <option value="FAQs" <?= $edit_resource['category'] === 'FAQs' ? 'selected' : '' ?>>FAQs</option>
                                    <option value="Case Studies" <?= $edit_resource['category'] === 'Case Studies' ? 'selected' : '' ?>>Case Studies</option>
                                    <option value="Legal Templates" <?= $edit_resource['category'] === 'Legal Templates' ? 'selected' : '' ?>>Legal Templates</option>
                                    <option value="Other" <?= $edit_resource['category'] === 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="edit_type" class="form-label">Type</label>
                                <select class="form-select" id="edit_type" name="type">
                                    <option value="Article" <?= $edit_resource['type'] === 'Article' ? 'selected' : '' ?>>Article</option>
                                    <option value="Document" <?= $edit_resource['type'] === 'Document' ? 'selected' : '' ?>>Document</option>
                                    <option value="Video" <?= $edit_resource['type'] === 'Video' ? 'selected' : '' ?>>Video</option>
                                    <option value="Audio" <?= $edit_resource['type'] === 'Audio' ? 'selected' : '' ?>>Audio</option>
                                    <option value="Link" <?= $edit_resource['type'] === 'Link' ? 'selected' : '' ?>>Link</option>
                                    <option value="PDF" <?= $edit_resource['type'] === 'PDF' ? 'selected' : '' ?>>PDF</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="edit_visibility" class="form-label">Visibility</label>
                                <select class="form-select" id="edit_visibility" name="visibility">
                                    <option value="Public" <?= $edit_resource['visibility'] === 'Public' ? 'selected' : '' ?>>Public</option>
                                    <option value="Lawyers Only" <?= $edit_resource['visibility'] === 'Lawyers Only' ? 'selected' : '' ?>>Lawyers Only</option>
                                    <option value="Students Only" <?= $edit_resource['visibility'] === 'Students Only' ? 'selected' : '' ?>>Students Only</option>
                                    <option value="Private" <?= $edit_resource['visibility'] === 'Private' ? 'selected' : '' ?>>Private</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="edit_priority" class="form-label">Priority</label>
                                <select class="form-select" id="edit_priority" name="priority">
                                    <option value="Low" <?= $edit_resource['priority'] === 'Low' ? 'selected' : '' ?>>Low</option>
                                    <option value="Medium" <?= $edit_resource['priority'] === 'Medium' ? 'selected' : '' ?>>Medium</option>
                                    <option value="High" <?= $edit_resource['priority'] === 'High' ? 'selected' : '' ?>>High</option>
                                    <option value="Critical" <?= $edit_resource['priority'] === 'Critical' ? 'selected' : '' ?>>Critical</option>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <label for="edit_external_url" class="form-label">External URL (Optional)</label>
                                <input type="url" class="form-control" id="edit_external_url" name="external_url" value="<?= htmlspecialchars($edit_resource['external_url']) ?>">
                            </div>
                            
                            <div class="col-12">
                                <label for="edit_tags" class="form-label">Tags (comma-separated)</label>
                                <input type="text" class="form-control" id="edit_tags" name="tags" value="<?= htmlspecialchars($edit_resource['tags']) ?>">
                            </div>
                            
                            <div class="col-12">
                                <label for="edit_content" class="form-label">Content *</label>
                                <textarea class="form-control" id="edit_content" name="content" rows="8" required><?= htmlspecialchars($edit_resource['content']) ?></textarea>
                            </div>
                            
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="edit_is_featured" name="is_featured" <?= $edit_resource['is_featured'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="edit_is_featured">
                                        <i class="fas fa-star text-warning"></i> Mark as Featured
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active" <?= $edit_resource['is_active'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="edit_is_active">
                                        <i class="fas fa-eye text-success"></i> Active
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="admin_legal_resources.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Resource
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>