<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireLogin();
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'order') {
    $user      = currentUser();
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty       = max(1,(int)($_POST['quantity'] ?? 1));
    $db        = getDB();

    // Fetch product
    $stmt = $db->prepare("SELECT * FROM products WHERE id=? AND status='active'");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) { echo json_encode(['success'=>false,'message'=>'This product is no longer available.']); exit; }
    if ($product['seller_id'] == $user['id']) { echo json_encode(['success'=>false,'message'=>'You cannot buy your own listing.']); exit; }
    if ($qty > $product['quantity']) { echo json_encode(['success'=>false,'message'=>'Not enough stock available.']); exit; }

    $total = round($product['price'] * $qty, 2);

    $db->beginTransaction();
    try {
        $ins = $db->prepare("INSERT INTO orders (buyer_id, product_id, quantity, total_price, status, payment_status) VALUES (?,?,?,?,'pending','unpaid')");
        $ins->execute([$user['id'], $productId, $qty, $total]);

        // Decrement stock; mark sold if quantity reaches zero
        $db->prepare(
            "UPDATE products SET quantity = quantity - ?,
             status = CASE WHEN quantity - ? <= 0 THEN 'sold' ELSE status END
             WHERE id = ?"
        )->execute([$qty, $qty, $productId]);

        $db->commit();
    } catch (\Exception $e) {
        $db->rollBack();
        echo json_encode(['success'=>false,'message'=>'Order could not be placed. Please try again.']);
        exit;
    }

    echo json_encode(['success'=>true,'message'=>'Order placed!','total'=>$total]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
