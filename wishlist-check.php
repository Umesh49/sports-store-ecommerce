<?php
require_once 'config.php';

header('Content-Type: application/json');

$product_id = intval($_GET['product_id'] ?? 0);
if ($product_id <= 0 || !isLoggedIn()) {
    echo json_encode(['in_wishlist' => false]);
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$result = $stmt->get_result();

echo json_encode(['in_wishlist' => $result->num_rows > 0]);