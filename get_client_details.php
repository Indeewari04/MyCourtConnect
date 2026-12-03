<?php
// get_client_details.php
session_start();
require_once __DIR__ . "/classes/Database.php";

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("HTTP/1.1 403 Forbidden");
    exit;
}

if (!isset($_GET['id'])) {
    header("HTTP/1.1 400 Bad Request");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$client_id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT c.*, u.full_name, u.email FROM clients c 
                       JOIN users u ON c.id = u.id AND u.role = 'client'
                       WHERE c.id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<div class="alert alert-danger">Client not found</div>';
    exit;
}

$client = $result->fetch_assoc();
$stmt->close();
?>

<div class="detail-grid">
    <div class="detail-row">
        <div class="detail-label">Full Name:</div>
        <div class="detail-value"><?= htmlspecialchars($client['full_name']) ?></div>
    </div>
    
    <div class="detail-row">
        <div class="detail-label">Email:</div>
        <div class="detail-value"><?= htmlspecialchars($client['email']) ?></div>
    </div>
    
    <div class="detail-row">
        <div class="detail-label">Phone:</div>
        <div class="detail-value"><?= htmlspecialchars($client['phone'] ?? 'Not provided') ?></div>
    </div>
    
    <div class="detail-row">
        <div class="detail-label">NIC Number:</div>
        <div class="detail-value"><?= htmlspecialchars($client['nic'] ?? 'Not provided') ?></div>
    </div>
    
    <div class="detail-row">
        <div class="detail-label">Date of Birth:</div>
        <div class="detail-value"><?= !empty($client['dob']) ? date('M j, Y', strtotime($client['dob'])) : 'Not provided' ?></div>
    </div>
    
    <div class="detail-row">
        <div class="detail-label">Gender:</div>
        <div class="detail-value"><?= htmlspecialchars($client['gender'] ?? 'Not provided') ?></div>
    </div>
    
    <div class="detail-row">
        <div class="detail-label">Address:</div>
        <div class="detail-value"><?= htmlspecialchars($client['address'] ?? 'Not provided') ?></div>
    </div>
    
    <div class="detail-row">
        <div class="detail-label">City:</div>
        <div class="detail-value"><?= htmlspecialchars($client['city'] ?? 'Not provided') ?></div>
    </div>
    
    <div class="detail-row">
        <div class="detail-label">Registration Date:</div>
        <div class="detail-value"><?= date('M j, Y g:i A', strtotime($client['created_at'])) ?></div>
    </div>
</div>

<style>
.detail-grid {
    display: grid;
    gap: 16px;
}
.detail-row {
    display: flex;
    border-bottom: 1px solid #edf2f7;
    padding-bottom: 16px;
}
.detail-label {
    font-weight: 600;
    color: #6c757d;
    min-width: 180px;
}
.detail-value {
    flex: 1;
    color: #2d3748;
}
@media (max-width: 768px) {
    .detail-row {
        flex-direction: column;
    }
    .detail-label {
        min-width: auto;
        margin-bottom: 8px;
    }
}
</style>