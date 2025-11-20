<?php
// create_legal_resources_table.php
require_once __DIR__ . "/classes/Database.php";

$db = new Database();
$conn = $db->getConnection();

// Create legal_resources table
$sql = "CREATE TABLE IF NOT EXISTS legal_resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    content LONGTEXT NOT NULL,
    category ENUM('Legal Forms', 'Guides', 'Court Procedures', 'Rights Information', 'FAQs', 'Case Studies', 'Legal Templates', 'Other') NOT NULL DEFAULT 'Other',
    type ENUM('Document', 'Video', 'Audio', 'Link', 'PDF', 'Article') NOT NULL DEFAULT 'Article',
    file_path VARCHAR(500) NULL,
    external_url VARCHAR(500) NULL,
    author_id INT NOT NULL,
    visibility ENUM('Public', 'Lawyers Only', 'Students Only', 'Private') NOT NULL DEFAULT 'Public',
    priority ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
    tags TEXT,
    download_count INT DEFAULT 0,
    view_count INT DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_category (category),
    INDEX idx_type (type),
    INDEX idx_visibility (visibility),
    INDEX idx_is_active (is_active),
    INDEX idx_created_at (created_at),
    FULLTEXT KEY ft_search (title, description, content, tags)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql)) {
    echo "✅ Legal resources table created successfully!\n";
    
    // Insert sample resources
    $sample_resources = [
        [
            'title' => 'How to File a Small Claims Case',
            'description' => 'A comprehensive guide to filing small claims cases in court',
            'content' => 'This guide covers all the steps needed to file a small claims case, including required documents, filing fees, and court procedures.',
            'category' => 'Court Procedures',
            'type' => 'Article',
            'author_id' => 1,
            'visibility' => 'Public',
            'priority' => 'High',
            'tags' => 'small claims, court filing, legal procedures',
            'is_featured' => true
        ],
        [
            'title' => 'Tenant Rights and Responsibilities',
            'description' => 'Understanding your rights as a tenant',
            'content' => 'Learn about tenant rights, lease agreements, security deposits, and how to handle disputes with landlords.',
            'category' => 'Rights Information',
            'type' => 'Article',
            'author_id' => 1,
            'visibility' => 'Public',
            'priority' => 'High',
            'tags' => 'tenant rights, rental, housing law',
            'is_featured' => true
        ],
        [
            'title' => 'Basic Legal Forms Collection',
            'description' => 'Common legal forms for various purposes',
            'content' => 'A collection of basic legal forms including contracts, agreements, and court documents.',
            'category' => 'Legal Forms',
            'type' => 'Document',
            'author_id' => 1,
            'visibility' => 'Public',
            'priority' => 'Medium',
            'tags' => 'legal forms, contracts, documents'
        ],
        [
            'title' => 'Court Etiquette and Procedures',
            'description' => 'How to behave and what to expect in court',
            'content' => 'Learn proper court etiquette, what to wear, how to address the judge, and general court procedures.',
            'category' => 'Court Procedures',
            'type' => 'Article',
            'author_id' => 1,
            'visibility' => 'Public',
            'priority' => 'Medium',
            'tags' => 'court etiquette, procedures, behavior'
        ],
        [
            'title' => 'Legal Aid Resources',
            'description' => 'Finding free and low-cost legal help',
            'content' => 'Directory of legal aid organizations, pro bono services, and resources for those who cannot afford legal representation.',
            'category' => 'Other',
            'type' => 'Article',
            'author_id' => 1,
            'visibility' => 'Public',
            'priority' => 'Critical',
            'tags' => 'legal aid, pro bono, free legal help'
        ]
    ];
    
    $insert_sql = "INSERT INTO legal_resources (title, description, content, category, type, author_id, visibility, priority, tags, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    
    foreach ($sample_resources as $resource) {
        $stmt->bind_param("sssssisssi", 
            $resource['title'],
            $resource['description'],
            $resource['content'],
            $resource['category'],
            $resource['type'],
            $resource['author_id'],
            $resource['visibility'],
            $resource['priority'],
            $resource['tags'],
            $resource['is_featured']
        );
        
        if ($stmt->execute()) {
            echo "✅ Added sample resource: " . $resource['title'] . "\n";
        } else {
            echo "❌ Failed to add sample resource: " . $resource['title'] . "\n";
        }
    }
    
    $stmt->close();
    echo "\n🎉 Legal Help Center database setup completed!\n";
    
} else {
    echo "❌ Error creating legal resources table: " . $conn->error . "\n";
}

$conn->close();
?>