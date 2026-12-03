<?php
// get_lawyer_details.php - AJAX endpoint for lawyer details
session_start();
require_once __DIR__ . "/classes/Database.php";

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied</div>';
    exit;
}

if (!isset($_GET['id'])) {
    echo '<div class="alert alert-danger">Lawyer ID not provided</div>';
    exit;
}

$db = new Database();
$conn = $db->getConnection();
$lawyer_id = intval($_GET['id']);

// Get lawyer details
$stmt = $conn->prepare("
    SELECT l.*, u.full_name, u.email, u.created_at as registration_date
    FROM lawyers l 
    JOIN users u ON l.id = u.id 
    WHERE l.id = ?
");
$stmt->bind_param("i", $lawyer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<div class="alert alert-danger">Lawyer not found</div>';
    exit;
}

$lawyer = $result->fetch_assoc();
$stmt->close();

// Format arrays
$primary_courts = !empty($lawyer['primary_courts']) ? explode(',', $lawyer['primary_courts']) : [];
$jurisdictions = !empty($lawyer['geographical_jurisdictions']) ? explode(',', $lawyer['geographical_jurisdictions']) : [];
?>

<div class="row">
    <!-- Left Column - Personal Information -->
    <div class="col-md-6">
        <div class="detail-section">
            <h6 class="text-primary mb-3"><i class="fas fa-user"></i> Personal Information</h6>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Full Name:</div>
                <div class="col-8 detail-value"><?= htmlspecialchars($lawyer['full_name']) ?></div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Email:</div>
                <div class="col-8 detail-value"><?= htmlspecialchars($lawyer['email']) ?></div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Phone:</div>
                <div class="col-8 detail-value"><?= htmlspecialchars($lawyer['phone'] ?? 'Not provided') ?></div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">NIC:</div>
                <div class="col-8 detail-value"><?= htmlspecialchars($lawyer['nic'] ?? 'Not provided') ?></div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Gender:</div>
                <div class="col-8 detail-value"><?= htmlspecialchars($lawyer['gender'] ?? 'Not provided') ?></div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Date of Birth:</div>
                <div class="col-8 detail-value">
                    <?= !empty($lawyer['dob']) ? date('M j, Y', strtotime($lawyer['dob'])) : 'Not provided' ?>
                </div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Registration:</div>
                <div class="col-8 detail-value">
                    <?= date('M j, Y g:i A', strtotime($lawyer['registration_date'])) ?>
                </div>
            </div>
        </div>
        
        <!-- Professional Information -->
        <div class="detail-section">
            <h6 class="text-primary mb-3"><i class="fas fa-gavel"></i> Professional Information</h6>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Bar Number:</div>
                <div class="col-8 detail-value"><?= htmlspecialchars($lawyer['bar_membership_no']) ?></div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Admission Year:</div>
                <div class="col-8 detail-value"><?= htmlspecialchars($lawyer['admission_year']) ?></div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Practice Type:</div>
                <div class="col-8 detail-value"><?= htmlspecialchars($lawyer['practice_type'] ?? 'Not specified') ?></div>
            </div>
            
            <div class="row mb-2">
                <div class="col-4 detail-label">Status:</div>
                <div class="col-8 detail-value">
                    <span class="badge bg-<?= $lawyer['approved'] === 'pending' ? 'warning' : ($lawyer['approved'] === 'approved' ? 'success' : 'danger') ?>">
                        <?= ucfirst($lawyer['approved']) ?>
                    </span>
                    <?php if ($lawyer['approved'] === 'rejected' && !empty($lawyer['rejection_reason'])): ?>
                        <br><small class="text-muted mt-1">
                            Reason: <?= htmlspecialchars($lawyer['rejection_reason']) ?>
                        </small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Right Column - Practice Areas & Documents -->
    <div class="col-md-6">
        <!-- Practice Areas -->
        <div class="detail-section">
            <h6 class="text-primary mb-3"><i class="fas fa-map-marker-alt"></i> Practice Areas</h6>
            
            <div class="mb-3">
                <div class="detail-label">Primary Courts:</div>
                <div class="detail-value">
                    <?php if (!empty($primary_courts)): ?>
                        <div class="badge-group">
                            <?php foreach ($primary_courts as $court): ?>
                                <span class="badge bg-info"><?= htmlspecialchars(trim($court)) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <span class="text-muted">Not specified</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mb-3">
                <div class="detail-label">Geographical Jurisdictions:</div>
                <div class="detail-value">
                    <?php if (!empty($jurisdictions)): ?>
                        <div class="badge-group">
                            <?php foreach ($jurisdictions as $jurisdiction): ?>
                                <span class="badge bg-secondary"><?= htmlspecialchars(trim($jurisdiction)) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <span class="text-muted">Not specified</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Documents -->
        <div class="detail-section">
            <h6 class="text-primary mb-3"><i class="fas fa-file-alt"></i> Documents</h6>
            
            <!-- Profile Image -->
            <div class="mb-3">
                <div class="detail-label">Profile Image:</div>
                <div class="detail-value">
                    <?php if (!empty($lawyer['profile_image']) && file_exists($lawyer['profile_image'])): ?>
                        <div class="document-preview text-center">
                            <img src="<?= htmlspecialchars($lawyer['profile_image']) ?>" 
                                 alt="Profile Image" 
                                 style="max-width: 150px; max-height: 150px; border-radius: 8px; border: 2px solid #dee2e6;">
                            <br><small class="mt-1 d-block">
                                <a href="<?= htmlspecialchars($lawyer['profile_image']) ?>" target="_blank" class="text-primary">
                                    <i class="fas fa-external-link-alt"></i> View Full Size
                                </a>
                            </small>
                        </div>
                    <?php else: ?>
                        <span class="text-muted">Not uploaded</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Bar ID Document -->
            <div class="mb-3">
                <div class="detail-label">Bar ID Document:</div>
                <div class="detail-value">
                    <?php if (!empty($lawyer['bar_id_scan']) && file_exists($lawyer['bar_id_scan'])): ?>
                        <?php
                        $file_extension = pathinfo($lawyer['bar_id_scan'], PATHINFO_EXTENSION);
                        $is_image = in_array(strtolower($file_extension), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                        ?>
                        
                        <div class="document-preview text-center">
                            <?php if ($is_image): ?>
                                <img src="<?= htmlspecialchars($lawyer['bar_id_scan']) ?>" 
                                     alt="Bar ID Document" 
                                     style="max-width: 200px; max-height: 150px; border-radius: 8px; border: 2px solid #dee2e6;">
                            <?php else: ?>
                                <div class="pdf-placeholder d-inline-block p-3 bg-light rounded border text-center">
                                    <i class="fas fa-file-pdf fa-2x text-danger mb-2"></i>
                                    <br><strong>PDF Document</strong>
                                    <br><small><?= strtoupper($file_extension) ?> File</small>
                                </div>
                            <?php endif; ?>
                            <br><small class="mt-1 d-block">
                                <a href="<?= htmlspecialchars($lawyer['bar_id_scan']) ?>" target="_blank" class="text-primary">
                                    <i class="fas fa-download"></i> 
                                    <?= $is_image ? 'View Full Size' : 'Download & View' ?>
                                </a>
                            </small>
                        </div>
                    <?php else: ?>
                        <span class="text-muted">Not uploaded</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <?php if ($lawyer['approved'] === 'pending'): ?>
            <div class="detail-section">
                <h6 class="text-primary mb-3"><i class="fas fa-cog"></i> Actions</h6>
                <div class="d-grid gap-2">
                    <form method="POST" action="admin_lawyers.php" class="d-inline">
                        <input type="hidden" name="lawyer_id" value="<?= $lawyer['id'] ?>">
                        <button type="submit" name="action" value="approve" class="btn btn-success w-100"
                                onclick="return confirm('Are you sure you want to approve this lawyer?')">
                            <i class="fas fa-check"></i> Approve Lawyer
                        </button>
                    </form>
                    
                    <button type="button" class="btn btn-danger w-100" 
                            onclick="showRejectForm(<?= $lawyer['id'] ?>, '<?= addslashes($lawyer['full_name']) ?>')">
                        <i class="fas fa-times"></i> Reject Application
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.detail-section {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
    border: 1px solid #e9ecef;
}

.detail-label {
    font-weight: 600;
    color: #6c757d;
    font-size: 0.9rem;
}

.detail-value {
    color: #495057;
    font-size: 0.9rem;
}

.badge-group {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
}

.badge-group .badge {
    font-size: 0.75rem;
}

.document-preview img:hover {
    transform: scale(1.05);
    transition: transform 0.3s ease;
}

.pdf-placeholder:hover {
    background: #e9ecef !important;
    transform: scale(1.02);
    transition: all 0.3s ease;
}
</style>

<script>
function showRejectForm(lawyerId, lawyerName) {
    // Close the current modal
    bootstrap.Modal.getInstance(document.getElementById('lawyerDetailsModal')).hide();
    
    // Set values and show rejection modal
    document.getElementById('reject_lawyer_id').value = lawyerId;
    document.getElementById('reject_lawyer_name').textContent = lawyerName;
    
    setTimeout(() => {
        const modal = new bootstrap.Modal(document.getElementById('rejectionModal'));
        modal.show();
    }, 300);
}
</script>