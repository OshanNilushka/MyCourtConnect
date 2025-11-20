<?php
/**
 * Encrypted Document Viewer for Case PDFs
 * Allows lawyers to decrypt and view their case documents
 */
session_start();

// Check if user is logged in as lawyer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/EncryptedDocumentManager.php';

$lawyer_id = $_SESSION['user_id'];
$db = new Database();
$conn = $db->getConnection();
$documentManager = new EncryptedDocumentManager($conn);

$error = '';
$success = '';

// Handle document decryption and download
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['decrypt_document'])) {
    $document_id = intval($_POST['document_id']);
    $password = $_POST['document_password'];
    
    if (empty($password)) {
        $error = 'Please enter the document encryption password.';
    } else {
        try {
            // Verify document belongs to this lawyer
            $stmt = $conn->prepare("SELECT id, title, filename FROM encrypted_documents WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $document_id, $lawyer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $document = $result->fetch_assoc();
            $stmt->close();
            
            if (!$document) {
                $error = 'Document not found or access denied.';
            } else {
                // Decrypt and serve the document
                $result = $documentManager->retrieveDocument($document_id, $lawyer_id, 'lawyer', $password);
                
                if ($result['success']) {
                    $documentContent = $result['document']['content'];
                    
                    // Set headers for PDF download/view
                    header('Content-Type: application/pdf');
                    header('Content-Disposition: inline; filename="' . $document['filename'] . '"');
                    header('Content-Length: ' . strlen($documentContent));
                    header('Cache-Control: private, max-age=0, must-revalidate');
                    header('Pragma: public');
                    
                    echo $documentContent;
                    exit;
                } else {
                    $error = 'Failed to decrypt document: ' . $result['error'];
                }
            }
        } catch (Exception $e) {
            $error = 'Failed to decrypt document: ' . $e->getMessage();
        }
    }
}

// Get cases with encrypted documents for this lawyer
$cases_query = "SELECT c.id, c.case_no, c.plaintiff, c.defendant, c.description, 
                       c.evidence_document_id, c.document_document_id,
                       ed1.title as evidence_title, ed1.filename as evidence_filename,
                       ed2.title as document_title, ed2.filename as document_filename
                FROM case_tracker c
                LEFT JOIN encrypted_documents ed1 ON c.evidence_document_id = ed1.id
                LEFT JOIN encrypted_documents ed2 ON c.document_document_id = ed2.id
                WHERE c.lawyer_id = ? AND (c.evidence_document_id IS NOT NULL OR c.document_document_id IS NOT NULL)
                ORDER BY c.created_at DESC";

$stmt = $conn->prepare($cases_query);
$stmt->bind_param("i", $lawyer_id);
$stmt->execute();
$cases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encrypted Document Viewer - MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .document-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .document-card:hover {
            transform: translateY(-5px);
        }
        
        .document-header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 20px;
        }
        
        .document-body {
            padding: 20px;
        }
        
        .encrypt-icon {
            font-size: 1.5rem;
            color: #28a745;
        }
        
        .password-form {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 10px;
        }
        
        .btn-decrypt {
            background: linear-gradient(135deg, #28a745, #20c997);
            border: none;
            color: white;
            transition: all 0.3s ease;
        }
        
        .btn-decrypt:hover {
            background: linear-gradient(135deg, #20c997, #28a745);
            transform: translateY(-2px);
            color: white;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="lawyer_dashboard.php">
                <i class="bi bi-shield-lock"></i> MyCourtConnect
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="reports.php">
                    <i class="bi bi-arrow-left"></i> Back to Cases
                </a>
                <a class="nav-link" href="lawyer_dashboard.php">Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h2 class="text-white mb-4">
                    <i class="bi bi-file-earmark-pdf"></i> Encrypted Case Documents
                </h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($cases)): ?>
                    <div class="document-card">
                        <div class="document-body text-center py-5">
                            <i class="bi bi-file-earmark-x" style="font-size: 3rem; color: #6c757d;"></i>
                            <h4 class="mt-3 text-muted">No Encrypted Documents Found</h4>
                            <p class="text-muted">You don't have any cases with encrypted documents yet.</p>
                            <a href="reports.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Create Case with Documents
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($cases as $case): ?>
                        <div class="document-card">
                            <div class="document-header">
                                <h5 class="mb-1">
                                    <i class="bi bi-folder2-open"></i> Case #<?= htmlspecialchars($case['case_no']) ?>
                                </h5>
                                <p class="mb-0 text-light">
                                    <?= htmlspecialchars($case['plaintiff']) ?> vs <?= htmlspecialchars($case['defendant']) ?>
                                </p>
                            </div>
                            
                            <div class="document-body">
                                <p class="text-muted mb-3"><?= htmlspecialchars($case['description']) ?></p>
                                
                                <div class="row">
                                    <?php if ($case['evidence_document_id']): ?>
                                        <div class="col-md-6">
                                            <div class="password-form">
                                                <h6 class="text-success">
                                                    <i class="bi bi-shield-check encrypt-icon"></i> 
                                                    Evidence Document
                                                </h6>
                                                <p class="small text-muted mb-2">
                                                    <i class="bi bi-file-earmark-pdf"></i> 
                                                    <?= htmlspecialchars($case['evidence_filename'] ?? $case['evidence_title']) ?>
                                                </p>
                                                
                                                <form method="POST" class="d-flex gap-2">
                                                    <input type="hidden" name="document_id" value="<?= $case['evidence_document_id'] ?>">
                                                    <input type="password" name="document_password" 
                                                           class="form-control form-control-sm" 
                                                           placeholder="Enter decryption password"
                                                           required>
                                                    <button type="submit" name="decrypt_document" 
                                                            class="btn btn-decrypt btn-sm">
                                                        <i class="bi bi-unlock"></i> View
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($case['document_document_id']): ?>
                                        <div class="col-md-6">
                                            <div class="password-form">
                                                <h6 class="text-success">
                                                    <i class="bi bi-shield-check encrypt-icon"></i> 
                                                    Legal Document
                                                </h6>
                                                <p class="small text-muted mb-2">
                                                    <i class="bi bi-file-earmark-pdf"></i> 
                                                    <?= htmlspecialchars($case['document_filename'] ?? $case['document_title']) ?>
                                                </p>
                                                
                                                <form method="POST" class="d-flex gap-2">
                                                    <input type="hidden" name="document_id" value="<?= $case['document_document_id'] ?>">
                                                    <input type="password" name="document_password" 
                                                           class="form-control form-control-sm" 
                                                           placeholder="Enter decryption password"
                                                           required>
                                                    <button type="submit" name="decrypt_document" 
                                                            class="btn btn-decrypt btn-sm">
                                                        <i class="bi bi-unlock"></i> View
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Add loading state to decrypt buttons
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const button = this.querySelector('button[name="decrypt_document"]');
                if (button) {
                    button.innerHTML = '<i class="bi bi-hourglass-split"></i> Decrypting...';
                    button.disabled = true;
                }
            });
        });
    </script>
</body>
</html>