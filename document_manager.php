<?php
/**
 * Document Management System - Upload, View, and Manage Encrypted PDF Documents
 */
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mycourtconnect";
$port = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

require_once __DIR__ . '/classes/EncryptedDocumentManager.php';
$documentManager = new EncryptedDocumentManager($conn);

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Handle document upload
    if (isset($_POST['action']) && $_POST['action'] === 'upload') {
        if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Please select a valid PDF file.';
            $messageType = 'danger';
        } elseif (!isset($_POST['password']) || empty($_POST['password'])) {
            $message = 'Please enter your password for encryption.';
            $messageType = 'danger';
        } else {
            $fileContent = file_get_contents($_FILES['document']['tmp_name']);
            $filename = $_FILES['document']['name'];
            
            $options = [
                'title' => $_POST['title'] ?? pathinfo($filename, PATHINFO_FILENAME),
                'description' => $_POST['description'] ?? '',
                'category' => $_POST['category'] ?? 'general',
                'tags' => $_POST['tags'] ?? ''
            ];
            
            $result = $documentManager->storeDocument($user_id, $user_role, $filename, $fileContent, $_POST['password'], $options);
            
            if ($result['success']) {
                $message = $result['message'];
                $messageType = 'success';
            } else {
                $message = 'Upload failed: ' . $result['error'];
                $messageType = 'danger';
            }
        }
    }
    
    // Handle document deletion
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $documentId = (int)$_POST['document_id'];
        if ($documentManager->deleteDocument($documentId, $user_id, $user_role)) {
            $message = 'Document deleted successfully.';
            $messageType = 'success';
        } else {
            $message = 'Failed to delete document.';
            $messageType = 'danger';
        }
    }
    
    // Handle metadata update
    if (isset($_POST['action']) && $_POST['action'] === 'update_metadata') {
        $documentId = (int)$_POST['document_id'];
        $updates = [
            'title' => $_POST['title'],
            'description' => $_POST['description'],
            'category' => $_POST['category'],
            'tags' => $_POST['tags']
        ];
        
        if ($documentManager->updateDocumentMetadata($documentId, $user_id, $user_role, $updates)) {
            $message = 'Document updated successfully.';
            $messageType = 'success';
        } else {
            $message = 'Failed to update document.';
            $messageType = 'danger';
        }
    }
}

// Handle document download
if (isset($_GET['action']) && $_GET['action'] === 'download' && isset($_GET['id']) && isset($_GET['password'])) {
    $documentId = (int)$_GET['id'];
    $password = $_GET['password'];
    
    $result = $documentManager->retrieveDocument($documentId, $user_id, $user_role, $password);
    
    if ($result['success']) {
        $document = $result['document'];
        
        // Set headers for PDF download
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $document['filename'] . '"');
        header('Content-Length: ' . strlen($document['content']));
        header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        
        echo $document['content'];
        exit;
    } else {
        $message = 'Download failed: ' . $result['error'];
        $messageType = 'danger';
    }
}

// Get user's documents
$documents = $documentManager->getUserDocuments($user_id, $user_role, [
    'search' => $_GET['search'] ?? null,
    'category' => $_GET['category'] ?? null
]);

// Get unique categories for filter
$categories = ['general', 'legal', 'contract', 'case', 'personal', 'evidence'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Management - MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --dark-color: #1a252f;
            --light-color: #ecf0f1;
        }
        
        body {
            background-color: var(--light-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--dark-color));
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--secondary-color), #5dade2);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--secondary-color), #5dade2);
            border: none;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-color), #58d68d);
            border: none;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger-color), #ec7063);
            border: none;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color), #f7dc6f);
            border: none;
            color: #2c3e50;
        }
        
        .document-item {
            transition: transform 0.2s ease;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .document-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .file-icon {
            font-size: 2rem;
            color: var(--danger-color);
        }
        
        .upload-area {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            background-color: #fafafa;
            transition: border-color 0.3s ease;
        }
        
        .upload-area:hover {
            border-color: var(--secondary-color);
        }
        
        .password-group {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="#"><i class="fas fa-gavel me-2"></i>MyCourtConnect</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="<?= $user_role ?>_dashboard.php">
                <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
            </a>
            <span class="nav-link">Welcome, <?= htmlspecialchars($user_name) ?></span>
        </div>
    </div>
</nav>

<div class="container mt-4">
    
    <!-- Messages -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
            <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> me-2"></i>
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Upload Section -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-cloud-upload-alt me-2"></i>Upload Encrypted Document</h5>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <input type="hidden" name="action" value="upload">
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="upload-area mb-3">
                            <i class="fas fa-file-pdf fa-3x text-danger mb-3"></i>
                            <h6>Select PDF Document</h6>
                            <input type="file" class="form-control" name="document" accept=".pdf" required>
                            <small class="text-muted">Only PDF files are allowed</small>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" placeholder="Document title">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category">
                                <option value="general">General</option>
                                <option value="legal">Legal</option>
                                <option value="contract">Contract</option>
                                <option value="case">Case Document</option>
                                <option value="personal">Personal</option>
                                <option value="evidence">Evidence</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="2" placeholder="Brief description"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Tags</label>
                            <input type="text" class="form-control" name="tags" placeholder="comma, separated, tags">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3 password-group">
                            <label class="form-label">
                                <i class="fas fa-lock me-1"></i>Encryption Password
                            </label>
                            <input type="password" class="form-control" name="password" id="uploadPassword" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('uploadPassword')">
                                <i class="fas fa-eye"></i>
                            </button>
                            <small class="text-muted">Use a strong password. You'll need this to decrypt the document later.</small>
                        </div>
                    </div>
                    
                    <div class="col-md-6 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-shield-alt me-2"></i>Encrypt & Upload
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Documents List -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-folder-open me-2"></i>My Documents</h5>
            <div class="d-flex gap-2">
                <!-- Search -->
                <form method="GET" class="d-flex">
                    <input type="text" class="form-control me-2" name="search" placeholder="Search documents..." 
                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" style="width: 200px;">
                    <select class="form-select me-2" name="category" style="width: 150px;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat ?>" <?= ($_GET['category'] ?? '') === $cat ? 'selected' : '' ?>>
                                <?= ucfirst($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($documents)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No documents found</h5>
                    <p class="text-muted">Upload your first encrypted document above.</p>
                </div>
            <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                    <div class="document-item">
                        <div class="row align-items-center">
                            <div class="col-md-1 text-center">
                                <i class="fas fa-file-pdf file-icon"></i>
                            </div>
                            <div class="col-md-4">
                                <h6 class="mb-1"><?= htmlspecialchars($doc['title']) ?></h6>
                                <small class="text-muted"><?= htmlspecialchars($doc['filename']) ?></small><br>
                                <small class="text-muted">
                                    <i class="fas fa-tag me-1"></i><?= ucfirst($doc['category']) ?>
                                    <?php if ($doc['tags']): ?>
                                        | <?= htmlspecialchars($doc['tags']) ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div class="col-md-3">
                                <?php if ($doc['description']): ?>
                                    <small class="text-muted"><?= htmlspecialchars(substr($doc['description'], 0, 100)) ?><?= strlen($doc['description']) > 100 ? '...' : '' ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-2">
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i><?= date('M j, Y', strtotime($doc['created_at'])) ?><br>
                                    <i class="fas fa-weight me-1"></i><?= formatBytes($doc['file_size']) ?>
                                </small>
                            </div>
                            <div class="col-md-2 text-end">
                                <button class="btn btn-sm btn-success me-1" onclick="downloadDocument(<?= $doc['id'] ?>, '<?= htmlspecialchars($doc['filename']) ?>')">
                                    <i class="fas fa-download"></i>
                                </button>
                                <button class="btn btn-sm btn-warning me-1" onclick="editDocument(<?= $doc['id'] ?>)" data-bs-toggle="modal" data-bs-target="#editModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteDocument(<?= $doc['id'] ?>, '<?= htmlspecialchars($doc['title']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Download Password Modal -->
<div class="modal fade" id="downloadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-key me-2"></i>Enter Password to Download</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="downloadForm">
                    <div class="mb-3">
                        <label class="form-label">Document: <span id="downloadDocName"></span></label>
                    </div>
                    <div class="mb-3 password-group">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" id="downloadPassword" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('downloadPassword')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <input type="hidden" id="downloadDocId">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="performDownload()">
                    <i class="fas fa-download me-2"></i>Download
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Document Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_metadata">
                    <input type="hidden" name="document_id" id="editDocId">
                    
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" id="editTitle" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select class="form-select" name="category" id="editCategory">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat ?>"><?= ucfirst($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="editDescription" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Tags</label>
                        <input type="text" class="form-control" name="tags" id="editTags" placeholder="comma, separated, tags">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete "<span id="deleteDocName"></span>"?</p>
                <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="document_id" id="deleteDocId">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="performDelete()">
                    <i class="fas fa-trash me-2"></i>Delete Document
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Format file size
function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = input.nextElementSibling.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Download document
function downloadDocument(docId, filename) {
    document.getElementById('downloadDocId').value = docId;
    document.getElementById('downloadDocName').textContent = filename;
    document.getElementById('downloadPassword').value = '';
    new bootstrap.Modal(document.getElementById('downloadModal')).show();
}

function performDownload() {
    const docId = document.getElementById('downloadDocId').value;
    const password = document.getElementById('downloadPassword').value;
    
    if (!password) {
        alert('Please enter the password');
        return;
    }
    
    // Create download link
    const url = `document_manager.php?action=download&id=${docId}&password=${encodeURIComponent(password)}`;
    window.location.href = url;
    
    // Close modal
    bootstrap.Modal.getInstance(document.getElementById('downloadModal')).hide();
}

// Edit document
function editDocument(docId) {
    // Find document data from the current page
    const documents = <?= json_encode($documents) ?>;
    const doc = documents.find(d => d.id == docId);
    
    if (doc) {
        document.getElementById('editDocId').value = doc.id;
        document.getElementById('editTitle').value = doc.title;
        document.getElementById('editCategory').value = doc.category;
        document.getElementById('editDescription').value = doc.description || '';
        document.getElementById('editTags').value = doc.tags || '';
    }
}

// Delete document
function deleteDocument(docId, title) {
    document.getElementById('deleteDocId').value = docId;
    document.getElementById('deleteDocName').textContent = title;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function performDelete() {
    document.getElementById('deleteForm').submit();
}

// Form validation
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    const password = document.getElementById('uploadPassword').value;
    if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long for security.');
    }
});
</script>

</body>
</html>

<?php
// Helper function to format file sizes
function formatBytes($size, $precision = 2) {
    $base = log($size, 1024);
    $suffixes = array('B', 'KB', 'MB', 'GB', 'TB');
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
}

$conn->close();
?>