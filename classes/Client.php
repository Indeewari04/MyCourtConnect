<?php
// filepath: c:\xampp\htdocs\MyCourtConnect\classes\Client.php

require_once "User.php";

class Client extends User {
    private PDO $db;
    
    // Client-specific properties
    public ?string $nic = null;
    public ?string $dob = null;
    public ?string $gender = null;
    public ?string $phone = null;
    public ?string $address = null;
    public ?string $city = null;

    public function __construct(PDO $db, int $id = null) {
        $this->db = $db;
        if ($id !== null) {
            $this->loadById($id);
        }
    }

    /**
     * Load client data from users table + clients table using inheritance pattern
     */
    public function loadById(int $id): bool {
        // Get user data from users table (base class data)
        $userStmt = $this->db->prepare('
            SELECT u.id, u.full_name, u.email, u.password, u.role, u.created_at 
            FROM users u 
            WHERE u.id = :id AND u.role = "client"
        ');
        $userStmt->execute([':id' => $id]);
        $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$userData) {
            return false;
        }

        // Initialize parent User class with data from users table
        parent::__construct($userData['id'], $userData['full_name'], 'client', $userData['email']);

        // Get client-specific data from clients table
        $clientStmt = $this->db->prepare('SELECT * FROM clients WHERE id = :id');
        $clientStmt->execute([':id' => $id]);
        $clientData = $clientStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($clientData) {
            $this->mapClientData($clientData);
        }
        
        return true;
    }

    /**
     * Get complete client profile with user data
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
                c.nic,
                c.dob,
                c.gender,
                c.phone,
                c.address,
                c.city
            FROM users u
            INNER JOIN clients c ON u.id = c.id
            WHERE u.id = :id AND u.role = "client"
        ');
        
        $stmt->execute([':id' => $this->id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Create client record - FIRST in users table, THEN duplicate ALL user data + client data to clients table
     */
    public function createClient(array $userData, array $clientData): bool {
        $this->db->beginTransaction();
        
        try {
            // STEP 1: Insert into users table first (authoritative source)
            $userStmt = $this->db->prepare('
                INSERT INTO users (full_name, email, password, role) 
                VALUES (:full_name, :email, :password, "client")
            ');
            $userStmt->execute([
                ':full_name' => $userData['full_name'],
                ':email' => $userData['email'],
                ':password' => $userData['password']
            ]);
            
            $userId = $this->db->lastInsertId();
            
            // STEP 2: Get the complete user record that was just created
            $userDataStmt = $this->db->prepare('SELECT * FROM users WHERE id = :id');
            $userDataStmt->execute([':id' => $userId]);
            $completeUserData = $userDataStmt->fetch(PDO::FETCH_ASSOC);
            
            // STEP 3: DUPLICATE ALL user data + client-specific data into clients table
            $clientStmt = $this->db->prepare('
                INSERT INTO clients (
                    id, full_name, email, password, role, created_at,
                    nic, dob, gender, phone, address, city
                ) VALUES (
                    :id, :full_name, :email, :password, :role, :created_at,
                    :nic, :dob, :gender, :phone, :address, :city
                ) ON DUPLICATE KEY UPDATE
                    full_name = VALUES(full_name),
                    email = VALUES(email),
                    password = VALUES(password),
                    role = VALUES(role),
                    nic = VALUES(nic),
                    dob = VALUES(dob),
                    gender = VALUES(gender),
                    phone = VALUES(phone),
                    address = VALUES(address),
                    city = VALUES(city),
                    updated_at = NOW()
            ');
            
            $clientStmt->execute([
                ':id' => $userId,
                // DUPLICATE ALL user table data
                ':full_name' => $completeUserData['full_name'],
                ':email' => $completeUserData['email'],
                ':password' => $completeUserData['password'],
                ':role' => $completeUserData['role'],
                ':created_at' => $completeUserData['created_at'],
                // Add client-specific data
                ':nic' => $clientData['nic'] ?? null,
                ':dob' => $clientData['dob'] ?? null,
                ':gender' => $clientData['gender'] ?? null,
                ':phone' => $clientData['phone'] ?? null,
                ':address' => $clientData['address'] ?? null,
                ':city' => $clientData['city'] ?? null
            ]);
            
            $this->db->commit();
            $this->loadById($userId);
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Client creation with complete duplication error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update client profile in both tables
     */
    public function updateProfile(array $data): array {
        // Basic validation
        if (empty($data['full_name']) || empty($data['email'])) {
            return ['success' => false, 'message' => 'Full name and email are required.'];
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format.'];
        }
        if (!in_array($data['gender'], ['Male', 'Female', 'Other'], true)) {
            return ['success' => false, 'message' => 'Invalid gender selected.'];
        }

        $this->db->beginTransaction();
        
        try {
            // Update users table (base class data)
            $userStmt = $this->db->prepare('
                UPDATE users 
                SET full_name = :full_name, email = :email 
                WHERE id = :id AND role = "client"
            ');
            $userStmt->execute([
                ':full_name' => $data['full_name'],
                ':email' => $data['email'],
                ':id' => $this->id
            ]);

            // Update clients table (child class data)
            $clientStmt = $this->db->prepare('
                UPDATE clients 
                SET phone = :phone, city = :city, address = :address, gender = :gender 
                WHERE id = :id
            ');
            $clientStmt->execute([
                ':phone' => $data['phone'] ?? null,
                ':city' => $data['city'] ?? null,
                ':address' => $data['address'] ?? null,
                ':gender' => $data['gender'] ?? null,
                ':id' => $this->id
            ]);

            $this->db->commit();
            return ['success' => true, 'message' => 'Profile updated successfully.'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Failed to update profile: ' . $e->getMessage()];
        }
    }

    /**
     * Map client-specific data from clients table
     */
    private function mapClientData(array $row): void {
        $this->nic = $row['nic'] ?? null;
        $this->dob = $row['dob'] ?? null;
        $this->gender = $row['gender'] ?? null;
        $this->phone = $row['phone'] ?? null;
        $this->address = $row['address'] ?? null;
        $this->city = $row['city'] ?? null;
    }

    /**
     * Book an appointment with a lawyer
     */
    public function bookAppointment(int $lawyerId, string $date, string $time): bool {
        if (!$this->id) return false;
        
        $stmt = $this->db->prepare("INSERT INTO appointments (client_id, lawyer_id, date, time, status) VALUES (:client_id, :lawyer_id, :date, :time, 'Pending')");
        return $stmt->execute([
            ':client_id' => $this->id,
            ':lawyer_id' => $lawyerId,
            ':date' => $date,
            ':time' => $time
        ]);
    }

    /**
     * Cancel an appointment
     */
    public function cancelAppointment(int $appointmentId): bool {
        if (!$this->id) return false;
        
        $stmt = $this->db->prepare("DELETE FROM appointments WHERE appointment_id = :appointment_id AND client_id = :client_id");
        return $stmt->execute([
            ':appointment_id' => $appointmentId,
            ':client_id' => $this->id
        ]);
    }

    /**
     * Get all appointments for this client with lawyer information from users table
     */
    public function getAppointments(): array {
        if (!$this->id) return [];
        
        $sql = "SELECT a.appointment_id, a.date, a.time, a.status, u.full_name AS lawyer_name
                FROM appointments a
                INNER JOIN users u ON a.lawyer_id = u.id AND u.role = 'lawyer'
                WHERE a.client_id = :client_id
                ORDER BY a.date DESC, a.time DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $this->id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sync user table data to clients table (copy user info to client record)
     */
    public function syncUserDataToClientTable(): bool {
        if (!$this->id) return false;
        
        try {
            // Get current user data
            $userStmt = $this->db->prepare('SELECT full_name, email FROM users WHERE id = :id AND role = "client"');
            $userStmt->execute([':id' => $this->id]);
            $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$userData) return false;
            
            // Update clients table with timestamp
            $stmt = $this->db->prepare('
                UPDATE clients 
                SET updated_at = NOW()
                WHERE id = :id
            ');
            
            return $stmt->execute([':id' => $this->id]);
            
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Write specific user data to clients table columns
     */
    public function writeUserDataToColumns(array $columnMapping): bool {
        if (!$this->id) return false;
        
        $this->db->beginTransaction();
        
        try {
            // Get user data
            $userStmt = $this->db->prepare('SELECT * FROM users WHERE id = :id AND role = "client"');
            $userStmt->execute([':id' => $this->id]);
            $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$userData) {
                $this->db->rollback();
                return false;
            }

            // Prepare update for clients table
            $updateFields = [];
            $params = [':id' => $this->id];
            
            // Map user table columns to client table columns
            // Example: ['user_column' => 'client_column']
            foreach ($columnMapping as $userColumn => $clientColumn) {
                if (isset($userData[$userColumn])) {
                    $updateFields[] = "$clientColumn = :$clientColumn";
                    $params[":$clientColumn"] = $userData[$userColumn];
                }
            }
            
            if (!empty($updateFields)) {
                $sql = 'UPDATE clients SET ' . implode(', ', $updateFields) . ' WHERE id = :id';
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

    /**
     * Update client profile - FIRST update users table, THEN copy all data to clients table
     */
    public function updateProfileEnhanced(array $data): array {
        // Basic validation
        if (empty($data['full_name']) || empty($data['email'])) {
            return ['success' => false, 'message' => 'Full name and email are required.'];
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format.'];
        }
        if (isset($data['gender']) && !in_array($data['gender'], ['Male', 'Female', 'Other'], true)) {
            return ['success' => false, 'message' => 'Invalid gender selected.'];
        }

        $this->db->beginTransaction();
        
        try {
            // STEP 1: Update users table (base data)
            $userUpdateFields = [];
            $userParams = [':id' => $this->id];
            
            $userColumns = ['full_name', 'email'];
            foreach ($userColumns as $column) {
                if (isset($data[$column])) {
                    $userUpdateFields[] = "$column = :$column";
                    $userParams[":$column"] = $data[$column];
                }
            }
            
            if (!empty($userUpdateFields)) {
                $userSql = 'UPDATE users SET ' . implode(', ', $userUpdateFields) . ' WHERE id = :id AND role = "client"';
                $userStmt = $this->db->prepare($userSql);
                $userStmt->execute($userParams);
            }

            // STEP 2: Get ALL current user data to copy to clients table
            $currentUserStmt = $this->db->prepare('SELECT * FROM users WHERE id = :id');
            $currentUserStmt->execute([':id' => $this->id]);
            $currentUserData = $currentUserStmt->fetch(PDO::FETCH_ASSOC);

            // STEP 3: Update clients table with ALL user data + client-specific data
            $clientUpdateFields = [];
            $clientParams = [':id' => $this->id];
            
            // Always duplicate ALL user data to clients table
            $clientUpdateFields[] = "full_name = :user_full_name";
            $clientUpdateFields[] = "email = :user_email";
            $clientUpdateFields[] = "password = :user_password";
            $clientUpdateFields[] = "role = :user_role";
            $clientUpdateFields[] = "created_at = :user_created_at";
            
            $clientParams[':user_full_name'] = $currentUserData['full_name'];
            $clientParams[':user_email'] = $currentUserData['email'];
            $clientParams[':user_password'] = $currentUserData['password'];
            $clientParams[':user_role'] = $currentUserData['role'];
            $clientParams[':user_created_at'] = $currentUserData['created_at'];
            
            // Update client-specific data
            $clientColumns = ['nic', 'dob', 'gender', 'phone', 'address', 'city'];
            foreach ($clientColumns as $column) {
                if (isset($data[$column])) {
                    $clientUpdateFields[] = "$column = :$column";
                    $clientParams[":$column"] = $data[$column];
                }
            }
            
            $clientSql = 'UPDATE clients SET ' . implode(', ', $clientUpdateFields) . ' WHERE id = :id';
            $clientStmt = $this->db->prepare($clientSql);
            $clientStmt->execute($clientParams);

            $this->db->commit();
            
            // Reload data to refresh object properties
            $this->loadById($this->id);
            
            return ['success' => true, 'message' => 'Profile updated with complete user data duplication.'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Failed to update profile: ' . $e->getMessage()];
        }
    }
}