<?php
require 'config/database.php';
$pdo = getDBConnection();

try {
    // 1. Create product_batches table
    $sql = "CREATE TABLE IF NOT EXISTS product_batches (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT(10) UNSIGNED NOT NULL,
        batch_no VARCHAR(50) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        date_added DATE NOT NULL,
        expiration_date DATE NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        status ENUM('active', 'depleted', 'expired') DEFAULT 'active',
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "product_batches table created successfully.<br>\n";

    // 2. Migrate existing product stock into initial batches
    $checkBatches = $pdo->query("SELECT COUNT(*) FROM product_batches")->fetchColumn();
    
    if ($checkBatches == 0) {
        $products = $pdo->query("SELECT id, name, stock, date_added, expiration_date, created_at FROM products WHERE stock > 0")->fetchAll(PDO::FETCH_ASSOC);
        
        $insertCount = 0;
        $insertStmt = $pdo->prepare("INSERT INTO product_batches (product_id, batch_no, stock, date_added, expiration_date, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        
        foreach ($products as $p) {
            $batch_no = "B-INIT-" . $p['id'];
            $date_added = !empty($p['date_added']) ? $p['date_added'] : date('Y-m-d', strtotime($p['created_at']));
            $expiration_date = !empty($p['expiration_date']) && $p['expiration_date'] != '0000-00-00' ? $p['expiration_date'] : null;
            
            $insertStmt->execute([
                $p['id'],
                $batch_no,
                $p['stock'],
                $date_added,
                $expiration_date,
                $p['created_at']
            ]);
            $insertCount++;
        }
        echo "Migrated $insertCount initial batches from existing products.<br>\n";
    } else {
        echo "Batches already exist. Skipping migration.<br>\n";
    }

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "<br>\n";
}
?>
