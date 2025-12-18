<?php
require_once 'config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE " . DB_NAME);

    $sql = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10, 2) NOT NULL,
        quantity INT NOT NULL DEFAULT 0,
        category VARCHAR(100),
        image VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch();
    
    if ($result['count'] == 0) {
        $sampleData = [
            ['HẠ THU', 'Chất liệu cotton thoáng mát. Phom dáng A-line nhẹ nhàng. Màu be trung tính dễ phối.', 370000, 10, 'Dresses', 'hinh0.0.png'],
            ['HOA GIÔNG', 'Họa tiết hoa nổi bật. Chất vải mềm rũ. Thiết kế tay phồng nữ tính.', 430000, 15, 'Dresses', 'hinh0.1.png'],
            ['VƯỜN XUÂN', 'Tông xanh pastel. Dáng midi thanh lịch. Dễ chăm sóc, ít nhăn.', 250000, 20, 'Dresses', 'hinh0.2.png'],
            ['TRÀ CHIỀU', 'Thiết kế cổ vuông. Dáng ôm tôn dáng. Phù hợp tiệc tối.', 520000, 12, 'Dresses', 'hinh1.0.png'],
            ['GIAO MÙA', 'Layer nhẹ nhàng. Tông màu trung tính. Phù hợp thời tiết mát.', 380000, 18, 'Dresses', 'hinh1.1.png'],
            ['NGỌC KHIẾT', 'Màu trắng tinh tế. Phom suông thoải mái. Dễ phối phụ kiện.', 220000, 25, 'Dresses', 'hinh1.2.png']
        ];

        $insertSql = "INSERT INTO products (name, description, price, quantity, category, image) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($insertSql);

        foreach ($sampleData as $data) {
            $stmt->execute($data);
        }
    }

    echo "Database initialized successfully!<br>";
    echo "Database: " . DB_NAME . "<br>";
    echo "Table 'products' created/verified.<br>";
    echo "<a href='index.php'>Go to Product List</a>";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

