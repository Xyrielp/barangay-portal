<?php
// Database setup script
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'barangay_db';

try {
    // Connect to MySQL server
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read and execute schema
    $schema = file_get_contents('database/schema.sql');
    $statements = explode(';', $schema);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    echo "✅ Database setup completed successfully!<br>";
    echo "📊 Database: $database created<br>";
    echo "🏠 Sample barangay data inserted<br>";
    echo "👤 Default admin user created (admin/admin123)<br>";
    echo "<br><a href='login.php'>🚀 Go to Login Page</a>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>