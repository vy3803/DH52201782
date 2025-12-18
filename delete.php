<?php
require_once 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

try {
    $db = getDB();
    
    $sql = "SELECT id FROM products WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    
    if ($stmt->fetch()) {
        $sql = "DELETE FROM products WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        header('Location: index.php?deleted=1');
    } else {
        header('Location: index.php?error=notfound');
    }
    exit;
} catch (PDOException $e) {
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>

