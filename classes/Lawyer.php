<?php
// ==================================
// File: classes/Models/Lawyer.php
// ==================================
require_once "User.php";

class Lawyer extends User {
    private PDO $db;
    
    // Lawyer-specific properties
    public ?string $gender = null;
    public ?string $phone = null;
    public ?string $nic = null;
    public ?string $dob = null;
    public ?string $bar_membership_no = null;
    public ?string $bar_id_scan = null;
    public ?string $profile_image = null;
    public ?string $admission_year = null;
    public ?string $practice_type = null;
    public ?string $primary_courts = null;
    public ?string $geographical_jurisdictions = null;
    public ?int $approved = null;

    public function __construct(PDO $db, int $id = null) {
        $this->db = $db;
        if ($id !== null) {
            $this->loadById($id);
        }
    }

    /**
     * Load lawyer data from users table + lawyers table using inheritance pattern
     */
    public function loadById(int $id): bool {
        // Get user data from users table (base class data)
        $userStmt = $this->db->prepare('
            SELECT u.id, u.full_name, u.email, u.password, u.role, u.created_at 
            FROM users u 
            WHERE u.id = :id AND u.role = "lawyer"
        ');
        $userStmt->execute([':id' => $id]);
        $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$userData) {
            return false;
        }

        // Initialize parent User class with data from users table
        parent::__construct($userData['id'], $userData['full_name'], 'lawyer', $userData['email']);

        // Get lawyer-specific data from lawyers table
        $lawyerStmt = $this->db->prepare('SELECT * FROM lawyers WHERE id = :id');
        $lawyerStmt->execute([':id' => $id]);
        $lawyerData = $lawyerStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($lawyerData) {
            $this->mapLawyerData($lawyerData);
        }
        
        return true;
    }

    /**
     * Get complete lawyer profile with user data
     */
    public function getProfile(): array {
        if (!$this->id) return [];

        $stmt = $this->db->prepare('
            SELECT 
                u.id,
                u.full_name,
                u.email,
                u.role,
                u.created_at,
                l.gender,
                l.nic,
                l.dob,
                l.phone,
                l.bar_membership_no,
                l.bar_id_scan,
                l.profile_image,
                l.admission_year,
                l.practice_type,
                l.primary_courts,
                l.geographical_jurisdictions,
                l.approved
            FROM users u
            INNER JOIN lawyers l ON u.id = l.id
            WHERE u.id = :id AND u.role = "lawyer"
        ');
        
        $stmt->execute([':id' => $this->id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Create lawyer record - FIRST in users table, THEN copy all data to lawyers table (UPSERT method)
     */
    public function createLawyer(array $userData, array $lawyerData): bool {
        $this->db->beginTransaction();
        
        try {
            // STEP 1: Insert into users table first (base class)
            $userStmt = $this->db->prepare('
                INSERT INTO users (full_name, email, password, role) 
                VALUES (:full_name, :email, :password, "lawyer")
            ');
            $userStmt->execute([
                ':full_name' => $userData['full_name'],
                ':email' => $userData['email'],
                ':password' => $userData['password']
            ]);
            
            $userId = $this->db->lastInsertId();
            
            // STEP 2: Get the complete user record that was just inserted
            $userDataStmt = $this->db->prepare('SELECT * FROM users WHERE id = :id');
            $userDataStmt->execute([':id' => $userId]);
            $completeUserData = $userDataStmt->fetch(PDO::FETCH_ASSOC);
            
            // STEP 3: UPSERT into lawyers table with ALL user data + lawyer-specific data
            $lawyerStmt = $this->db->prepare('
                INSERT INTO lawyers (
                    id, full_name, email, password, role, created_at,
                    gender, nic, dob, phone, bar_membership_no, bar_id_scan, profile_image, 
                    admission_year, practice_type, primary_courts, geographical_jurisdictions, approved
                ) VALUES (
                    :id, :full_name, :email, :password, :role, :created_at,
                    :gender, :nic, :dob, :phone, :bar_membership_no, :bar_id_scan, :profile_image,
                    :admission_year, :practice_type, :primary_courts, :geographical_jurisdictions, :approved
                ) ON DUPLICATE KEY UPDATE
                    full_name = VALUES(full_name),
                    email = VALUES(email),
                    password = VALUES(password),
                    role = VALUES(role),
                    created_at = VALUES(created_at),
                    gender = VALUES(gender),
                    nic = VALUES(nic),
                    dob = VALUES(dob),
                    phone = VALUES(phone),
                    bar_membership_no = VALUES(bar_membership_no),
                    bar_id_scan = VALUES(bar_id_scan),
                    profile_image = VALUES(profile_image),
                    admission_year = VALUES(admission_year),
                    practice_type = VALUES(practice_type),
                    primary_courts = VALUES(primary_courts),
                    geographical_jurisdictions = VALUES(geographical_jurisdictions),
                    approved = VALUES(approved),
                    updated_at = NOW()
            ');
            
            $lawyerStmt->execute([
                ':id' => $userId,
                // Copy ALL user data to lawyers table
                ':full_name' => $completeUserData['full_name'],
                ':email' => $completeUserData['email'], 
                ':password' => $completeUserData['password'],
                ':role' => $completeUserData['role'],
                ':created_at' => $completeUserData['created_at'],
                // Lawyer-specific data
                ':gender' => $lawyerData['gender'] ?? null,
                ':nic' => $lawyerData['nic'] ?? null,
                ':dob' => $lawyerData['dob'] ?? null,
                ':phone' => $lawyerData['phone'] ?? null,
                ':bar_membership_no' => $lawyerData['bar_membership_no'] ?? null,
                ':bar_id_scan' => $lawyerData['bar_id_scan'] ?? null,
                ':profile_image' => $lawyerData['profile_image'] ?? null,
                ':admission_year' => $lawyerData['admission_year'] ?? null,
                ':practice_type' => $lawyerData['practice_type'] ?? null,
                ':primary_courts' => $lawyerData['primary_courts'] ?? null,
                ':geographical_jurisdictions' => $lawyerData['geographical_jurisdictions'] ?? null,
                ':approved' => $lawyerData['approved'] ?? 0
            ]);
            
            $this->db->commit();
            $this->loadById($userId);
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Lawyer creation error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Map lawyer-specific data from lawyers table
     */
    private function mapLawyerData(array $row): void {
        $this->gender = $row['gender'] ?? null;
        $this->phone = $row['phone'] ?? null;
        $this->nic = $row['nic'] ?? null;
        $this->dob = $row['dob'] ?? null;
        $this->bar_membership_no = $row['bar_membership_no'] ?? null;
        $this->bar_id_scan = $row['bar_id_scan'] ?? null;
        $this->profile_image = $row['profile_image'] ?? null;
        $this->admission_year = $row['admission_year'] ?? null;
        $this->practice_type = $row['practice_type'] ?? null;
        $this->primary_courts = $row['primary_courts'] ?? null;
        $this->geographical_jurisdictions = $row['geographical_jurisdictions'] ?? null;
        $this->approved = (int)($row['approved'] ?? 0);
    }

    /**
     * Get all approved lawyers
     */
    public function getAllApproved(): array {
        $stmt = $this->db->prepare('
            SELECT 
                u.id,
                u.full_name,
                u.email,
                l.phone,
                l.bar_membership_no,
                l.practice_type,
                l.primary_courts,
                l.profile_image
            FROM users u
            INNER JOIN lawyers l ON u.id = l.id
            WHERE u.role = "lawyer" AND l.approved = 1
            ORDER BY u.full_name
        ');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get lawyer cases
     */
    public function getCases(): array {
        if (!$this->id) return [];
        
        $sql = "SELECT * FROM cases WHERE lawyer_id = :lid ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':lid' => $this->id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update lawyer approval status
     */
    public function updateApprovalStatus(int $approved): bool {
        if (!$this->id) return false;
        
        $stmt = $this->db->prepare('UPDATE lawyers SET approved = :approved WHERE id = :id');
        return $stmt->execute([':approved' => $approved, ':id' => $this->id]);
    }

    /**
     * Update lawyer profile - FIRST update users table, THEN copy all data to lawyers table
     */
    public function updateProfile(array $data): bool {
        if (!$this->id) return false;

        $this->db->beginTransaction();
        
        try {
            // STEP 1: Update users table (base data)
            $userUpdateFields = [];
            $userParams = [':id' => $this->id];
            
            if (isset($data['full_name'])) {
                $userUpdateFields[] = 'full_name = :full_name';
                $userParams[':full_name'] = $data['full_name'];
            }
            if (isset($data['email'])) {
                $userUpdateFields[] = 'email = :email';
                $userParams[':email'] = $data['email'];
            }
            
            if (!empty($userUpdateFields)) {
                $userSql = 'UPDATE users SET ' . implode(', ', $userUpdateFields) . ' WHERE id = :id AND role = "lawyer"';
                $userStmt = $this->db->prepare($userSql);
                $userStmt->execute($userParams);
            }

            // STEP 2: Get ALL current user data to copy to lawyers table
            $currentUserStmt = $this->db->prepare('SELECT * FROM users WHERE id = :id');
            $currentUserStmt->execute([':id' => $this->id]);
            $currentUserData = $currentUserStmt->fetch(PDO::FETCH_ASSOC);

            // STEP 3: Update lawyers table with ALL user data + lawyer-specific data
            $lawyerUpdateFields = [];
            $lawyerParams = [':id' => $this->id];
            
            // Always duplicate ALL user data to lawyers table
            $lawyerUpdateFields[] = "full_name = :user_full_name";
            $lawyerUpdateFields[] = "email = :user_email"; 
            $lawyerUpdateFields[] = "password = :user_password";
            $lawyerUpdateFields[] = "role = :user_role";
            $lawyerUpdateFields[] = "created_at = :user_created_at";
            
            $lawyerParams[':user_full_name'] = $currentUserData['full_name'];
            $lawyerParams[':user_email'] = $currentUserData['email'];
            $lawyerParams[':user_password'] = $currentUserData['password'];
            $lawyerParams[':user_role'] = $currentUserData['role'];
            $lawyerParams[':user_created_at'] = $currentUserData['created_at'];
            
            // Update lawyer-specific data
            $lawyerColumns = ['gender', 'nic', 'dob', 'phone', 'bar_membership_no', 'bar_id_scan', 
                            'profile_image', 'admission_year', 'practice_type', 'primary_courts', 
                            'geographical_jurisdictions', 'approved'];
            
            foreach ($lawyerColumns as $column) {
                if (isset($data[$column])) {
                    $lawyerUpdateFields[] = "$column = :$column";
                    $lawyerParams[":$column"] = $data[$column];
                }
            }
            
            $lawyerSql = 'UPDATE lawyers SET ' . implode(', ', $lawyerUpdateFields) . ' WHERE id = :id';
            $lawyerStmt = $this->db->prepare($lawyerSql);
            $lawyerStmt->execute($lawyerParams);

            $this->db->commit();
            
            // Reload data to refresh object properties
            $this->loadById($this->id);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Sync user table data to lawyers table (copy user info to lawyer record)
     */
    public function syncUserDataToLawyerTable(): bool {
        if (!$this->id) return false;
        
        try {
            // Get current user data
            $userStmt = $this->db->prepare('SELECT full_name, email FROM users WHERE id = :id AND role = "lawyer"');
            $userStmt->execute([':id' => $this->id]);
            $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$userData) return false;
            
            // Update lawyers table with current user data
            $stmt = $this->db->prepare('
                UPDATE lawyers 
                SET updated_at = NOW()
                WHERE id = :id
            ');
            
            return $stmt->execute([':id' => $this->id]);
            
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Write specific user data to lawyers table columns
     */
    public function writeUserDataToColumns(array $columnMapping): bool {
        if (!$this->id) return false;
        
        $this->db->beginTransaction();
        
        try {
            // Get user data
            $userStmt = $this->db->prepare('SELECT * FROM users WHERE id = :id AND role = "lawyer"');
            $userStmt->execute([':id' => $this->id]);
            $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$userData) {
                $this->db->rollback();
                return false;
            }

            // Prepare update for lawyers table
            $updateFields = [];
            $params = [':id' => $this->id];
            
            // Map user table columns to lawyer table columns
            // Example: ['user_column' => 'lawyer_column']
            foreach ($columnMapping as $userColumn => $lawyerColumn) {
                if (isset($userData[$userColumn])) {
                    $updateFields[] = "$lawyerColumn = :$lawyerColumn";
                    $params[":$lawyerColumn"] = $userData[$userColumn];
                }
            }
            
            if (!empty($updateFields)) {
                $sql = 'UPDATE lawyers SET ' . implode(', ', $updateFields) . ' WHERE id = :id';
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
            }
            
            $this->db->commit();
            
            // Reload to refresh object
            $this->loadById($this->id);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }
}

// Placeholder for lawyer directory
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lawyer Directory - MyCourtConnect</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    .lawyer-section { background: #fff; border-radius: 18px; box-shadow: 0 4px 24px rgba(0,0,0,0.07); padding: 40px 30px; }
    .lawyer-icon { font-size: 2.5rem; color: #0d6efd; }
  </style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container py-5">
  <div class="lawyer-section mx-auto" style="max-width: 600px;">
    <h2 class="fw-bold mb-4 text-center"><i class="bi bi-person-badge lawyer-icon me-2"></i>Lawyer Directory</h2>
    <p class="text-center">Find and connect with registered lawyers. <br><span class="text-muted">(Feature coming soon)</span></p>
  </div>
</div>
<footer class="footer text-white text-center py-3 mt-5">
  <div class="container">
    &copy; 2025 MyCourtConnect | Uva Wellassa University of Sri Lanka
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>