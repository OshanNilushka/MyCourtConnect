<?php
// legal_help_center.php
session_start();
require_once __DIR__ . "/classes/Database.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$user_role = $_SESSION['role'];

// Get search and filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// Handle resource view count increment
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $resource_id = intval($_GET['view']);
    $stmt = $conn->prepare("UPDATE legal_resources SET view_count = view_count + 1 WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $resource_id);
    $stmt->execute();
    $stmt->close();
}

// Build where conditions based on user role and visibility
$where_conditions = ["is_active = 1"];
$params = [];
$param_types = '';

// Visibility filtering based on user role
if ($user_role === 'client') {
    $where_conditions[] = "visibility IN ('Public')";
} elseif ($user_role === 'lawyer') {
    $where_conditions[] = "visibility IN ('Public', 'Lawyers Only')";
} elseif ($user_role === 'student') {
    $where_conditions[] = "visibility IN ('Public', 'Students Only')";
} else {
    // Admin can see all
    $where_conditions[] = "visibility IN ('Public', 'Lawyers Only', 'Students Only', 'Private')";
}

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR description LIKE ? OR tags LIKE ? OR content LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'ssss';
}

if (!empty($category_filter)) {
    $where_conditions[] = "category = ?";
    $params[] = $category_filter;
    $param_types .= 's';
}

if (!empty($type_filter)) {
    $where_conditions[] = "type = ?";
    $params[] = $type_filter;
    $param_types .= 's';
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get resources
$sql = "SELECT lr.*, u.full_name as author_name 
        FROM legal_resources lr 
        LEFT JOIN users u ON lr.author_id = u.id 
        $where_clause 
        ORDER BY lr.is_featured DESC, lr.priority DESC, lr.created_at DESC";

$stmt = $conn->prepare($sql);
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

// Get categories for filter
$categories = $conn->query("SELECT DISTINCT category FROM legal_resources WHERE is_active = 1 ORDER BY category")->fetch_all(MYSQLI_ASSOC);
$types = $conn->query("SELECT DISTINCT type FROM legal_resources WHERE is_active = 1 ORDER BY type")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Legal Help Center | MyCourtConnect</title>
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
        }

        .header {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            padding: 60px 0;
            text-align: center;
            box-shadow: var(--box-shadow);
        }

        .header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            text-decoration: none;
            transition: var(--transition);
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            transform: translateY(-2px);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .search-section {
            background: var(--dark-card);
            margin: -30px auto 40px;
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid var(--dark-border);
            position: relative;
            z-index: 2;
        }

        .content {
            padding: 40px 0;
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

        .btn-outline-primary {
            border: 1px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        /* Resource Cards */
        .resource-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 24px;
            margin-top: 30px;
        }

        .resource-card {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
            padding: 24px;
            transition: var(--transition);
            cursor: pointer;
            box-shadow: var(--box-shadow);
        }

        .resource-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
            border-color: var(--primary);
        }

        .resource-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .resource-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .resource-meta {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .resource-description {
            color: var(--text-secondary);
            margin-bottom: 16px;
            line-height: 1.5;
        }

        .resource-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 16px;
            border-top: 1px solid var(--dark-border);
        }

        .resource-stats {
            display: flex;
            gap: 16px;
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        /* Badges */
        .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge-primary { background: var(--primary); color: white; }
        .badge-success { background: var(--success); color: white; }
        .badge-info { background: var(--info); color: white; }
        .badge-warning { background: var(--warning); color: white; }
        .badge-danger { background: var(--danger); color: white; }

        .featured-badge {
            background: linear-gradient(45deg, gold, #ffd700);
            color: black;
            font-weight: 600;
            animation: shine 2s infinite;
        }

        @keyframes shine {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        /* Priority badges */
        .priority-critical { background: var(--danger); }
        .priority-high { background: var(--warning); }
        .priority-medium { background: var(--info); }
        .priority-low { background: var(--success); }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--text-secondary);
            margin-bottom: 20px;
        }

        .empty-state h4 {
            color: var(--text-primary);
            margin-bottom: 12px;
        }

        .empty-state p {
            color: var(--text-secondary);
        }

        /* Modal styling */
        .modal-content {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
        }

        .modal-header {
            border-bottom: 1px solid var(--dark-border);
        }

        .modal-body {
            max-height: 70vh;
            overflow-y: auto;
        }

        .modal-footer {
            border-top: 1px solid var(--dark-border);
        }

        .btn-close {
            filter: invert(1);
        }

        /* Resource content styling */
        .resource-full-content {
            line-height: 1.8;
            color: var(--text-primary);
        }

        .resource-full-content h1, .resource-full-content h2, .resource-full-content h3 {
            color: var(--primary-light);
            margin-top: 24px;
            margin-bottom: 12px;
        }

        .resource-full-content p {
            margin-bottom: 16px;
        }

        .resource-full-content ul, .resource-full-content ol {
            margin-bottom: 16px;
            padding-left: 24px;
        }

        .resource-full-content li {
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header position-relative">
        <a href="<?= $user_role ?>_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="container">
            <h1><i class="fas fa-book-open"></i> Legal Help Center</h1>
            <p>Find comprehensive legal resources, guides, and information to help you navigate the legal system</p>
        </div>
    </div>

    <div class="container">
        <!-- Search and Filter Section -->
        <div class="search-section">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search resources, guides, or topics..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= htmlspecialchars($category['category']) ?>" <?= $category_filter === $category['category'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['category']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= htmlspecialchars($type['type']) ?>" <?= $type_filter === $type['type'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type['type']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <a href="legal_help_center.php" class="btn btn-outline-primary w-100">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </form>
        </div>

        <!-- Content -->
        <div class="content">
            <?php if (empty($resources)): ?>
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h4>No Resources Found</h4>
                    <p>Try adjusting your search criteria or browse different categories.</p>
                    <a href="legal_help_center.php" class="btn btn-primary mt-3">
                        <i class="fas fa-refresh"></i> View All Resources
                    </a>
                </div>
            <?php else: ?>
                <div class="mb-3">
                    <h5><i class="fas fa-list"></i> Found <?= count($resources) ?> resource<?= count($resources) !== 1 ? 's' : '' ?></h5>
                </div>

                <div class="resource-grid">
                    <?php foreach ($resources as $resource): ?>
                        <div class="resource-card" data-bs-toggle="modal" data-bs-target="#resourceModal<?= $resource['id'] ?>">
                            <div class="resource-header">
                                <div class="flex-grow-1">
                                    <h6 class="resource-title"><?= htmlspecialchars($resource['title']) ?></h6>
                                    <div class="resource-meta">
                                        <span class="badge badge-primary"><?= htmlspecialchars($resource['category']) ?></span>
                                        <span class="badge badge-info"><?= htmlspecialchars($resource['type']) ?></span>
                                        <span class="badge priority-<?= strtolower($resource['priority']) ?>">
                                            <?= htmlspecialchars($resource['priority']) ?>
                                        </span>
                                        <?php if ($resource['is_featured']): ?>
                                            <span class="badge featured-badge">
                                                <i class="fas fa-star"></i> Featured
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="resource-description">
                                <?= htmlspecialchars($resource['description']) ?>
                            </div>
                            
                            <div class="resource-footer">
                                <div class="resource-stats">
                                    <span><i class="fas fa-eye"></i> <?= number_format($resource['view_count']) ?></span>
                                    <span><i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($resource['created_at'])) ?></span>
                                </div>
                                <div>
                                    <span class="btn btn-sm btn-primary">
                                        <i class="fas fa-arrow-right"></i> View
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Resource Modal -->
                        <div class="modal fade" id="resourceModal<?= $resource['id'] ?>" tabindex="-1" aria-labelledby="resourceModalLabel<?= $resource['id'] ?>" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="resourceModalLabel<?= $resource['id'] ?>">
                                            <?= htmlspecialchars($resource['title']) ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="resource-meta mb-3">
                                            <span class="badge badge-primary"><?= htmlspecialchars($resource['category']) ?></span>
                                            <span class="badge badge-info"><?= htmlspecialchars($resource['type']) ?></span>
                                            <span class="badge priority-<?= strtolower($resource['priority']) ?>">
                                                <?= htmlspecialchars($resource['priority']) ?>
                                            </span>
                                            <?php if ($resource['is_featured']): ?>
                                                <span class="badge featured-badge">
                                                    <i class="fas fa-star"></i> Featured
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if (!empty($resource['description'])): ?>
                                            <div class="alert alert-info">
                                                <strong>Description:</strong> <?= htmlspecialchars($resource['description']) ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="resource-full-content">
                                            <?= nl2br(htmlspecialchars($resource['content'])) ?>
                                        </div>
                                        
                                        <?php if (!empty($resource['external_url'])): ?>
                                            <div class="mt-3">
                                                <a href="<?= htmlspecialchars($resource['external_url']) ?>" target="_blank" class="btn btn-primary">
                                                    <i class="fas fa-external-link-alt"></i> Visit External Link
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($resource['tags'])): ?>
                                            <div class="mt-3">
                                                <small class="text-secondary">
                                                    <strong>Tags:</strong> <?= htmlspecialchars($resource['tags']) ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="modal-footer">
                                        <div class="me-auto">
                                            <small class="text-secondary">
                                                <i class="fas fa-user"></i> By <?= htmlspecialchars($resource['author_name']) ?> |
                                                <i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($resource['created_at'])) ?> |
                                                <i class="fas fa-eye"></i> <?= number_format($resource['view_count']) ?> views
                                            </small>
                                        </div>
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <a href="register.php" class="btn btn-primary">Find a Lawyer</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Track resource views when modal is opened
        document.addEventListener('DOMContentLoaded', function() {
            const modals = document.querySelectorAll('[id^="resourceModal"]');
            modals.forEach(modal => {
                modal.addEventListener('shown.bs.modal', function() {
                    const resourceId = this.id.replace('resourceModal', '');
                    // Track view
                    fetch(`legal_help_center.php?view=${resourceId}`, { method: 'GET' });
                });
            });
        });
    </script>
</body>
</html>