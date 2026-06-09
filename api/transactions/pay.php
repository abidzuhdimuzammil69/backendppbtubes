<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['bill_split_id']) && !isset($data['bill_id'])) {
    echo json_encode(['success' => false, 'message' => 'Bill split ID or Bill ID required']);
    exit;
}

$pdo->beginTransaction();

try {
    $billSplitId = null;
    $amount = null;
    $billTitle = null;
    $toUserId = null;
    
    // If paying specific bill split
    if (isset($data['bill_split_id'])) {
        $billSplitId = $data['bill_split_id'];
        
        // Get bill split details
        $stmt = $pdo->prepare("
            SELECT 
                bs.id, 
                bs.bill_id, 
                bs.amount, 
                bs.status,
                b.title,
                b.created_by as to_user_id
            FROM bill_splits bs
            JOIN bills b ON bs.bill_id = b.id
            WHERE bs.id = ? AND bs.user_id = ? AND bs.status = 'pending'
        ");
        $stmt->execute([$billSplitId, $userId]);
        $billSplit = $stmt->fetch();
        
        if (!$billSplit) {
            throw new Exception('Bill split not found or already paid');
        }
        
        $amount = $billSplit['amount'];
        $billTitle = $billSplit['title'];
        $toUserId = $billSplit['to_user_id'];
        
        // Update status to paid
        $stmt = $pdo->prepare("
            UPDATE bill_splits 
            SET status = 'paid', 
                paid_at = NOW(), 
                confirmed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$billSplitId]);
        
    } 
    // If paying entire bill (all pending splits for current user)
    else if (isset($data['bill_id'])) {
        $billId = $data['bill_id'];
        
        // Get all pending splits for this user on this bill
        $stmt = $pdo->prepare("
            SELECT 
                bs.id, 
                bs.amount,
                b.title,
                b.created_by as to_user_id
            FROM bill_splits bs
            JOIN bills b ON bs.bill_id = b.id
            WHERE bs.bill_id = ? AND bs.user_id = ? AND bs.status = 'pending'
        ");
        $stmt->execute([$billId, $userId]);
        $pendingSplits = $stmt->fetchAll();
        
        if (empty($pendingSplits)) {
            throw new Exception('No pending payments found for this bill');
        }
        
        // Update all pending splits to paid
        $stmt = $pdo->prepare("
            UPDATE bill_splits 
            SET status = 'paid', 
                paid_at = NOW(), 
                confirmed_at = NOW() 
            WHERE bill_id = ? AND user_id = ? AND status = 'pending'
        ");
        $stmt->execute([$billId, $userId]);
        
        // Calculate total amount
        $amount = array_sum(array_column($pendingSplits, 'amount'));
        $billTitle = $pendingSplits[0]['title'];
        $toUserId = $pendingSplits[0]['to_user_id'];
        $billSplitId = $pendingSplits[0]['id'];
    }
    
    // Handle file upload (payment proof)
    $proofPath = null;
    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == 0) {
        $uploadDir = '../../uploads/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $extension = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
        $filename = 'payment_' . time() . '_' . $userId . '.' . $extension;
        $proofPath = 'uploads/' . $filename;
        
        move_uploaded_file($_FILES['payment_proof']['tmp_name'], $uploadDir . $filename);
    }
    
    // Create transaction record (optional table if needed)
    // Insert into a payment_history table if exists
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, message) 
        VALUES (?, CONCAT('Pembayaran untuk \"', ?, '\" sebesar Rp', FORMAT(?, 0), ' telah dilakukan. Menunggu konfirmasi dari penerima.'))
    ");
    $stmt->execute([$userId, $billTitle, $amount]);
    
    // Notify the recipient (bill creator)
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, message) 
        VALUES (?, CONCAT('Pembayaran dari \"', (SELECT name FROM users WHERE id = ?), '\" untuk tagihan \"', ?, '\" sebesar Rp', FORMAT(?, 0), ' menunggu konfirmasi Anda'))
    ");
    $stmt->execute([$toUserId, $userId, $billTitle, $amount]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment successful',
        'data' => [
            'bill_split_id' => $billSplitId,
            'amount' => $amount,
            'bill_title' => $billTitle,
            'payment_proof' => $proofPath,
            'paid_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>