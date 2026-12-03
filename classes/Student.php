<?php
// filepath: c:\xampp\htdocs\MyCourtConnect\classes\Student.php

require_once "User.php";

class Student extends User {
    private PDO $db;
    
    // Student-specific properties
    public ?string $nic = null;
    public ?string $dob = null;
    public ?string $gender = null;
    public ?string $phone = null;
    public ?string $address = null;
    public ?string $city = null;
    public ?string $student_id = null;
    public ?string $university = null;
    public ?string $faculty = null;
    public ?string $year_of_study = null;
    public ?string $degree_program = null;
    public ?string $expected_graduation_year = null;
    public ?float $gpa = null;
    public ?string $student_id_card = null;
    public ?string $profile_image = null;
    public ?string $areas_of_interest = null;
    public ?string $academic_achievements = null;
    public ?string $verification_status = null;

    public function __construct(PDO $db, int $id = null) {
        $this->db = $db;
        if ($id !== null) {
            $this->loadById($id);
        }
    }

    /**
     * Load student data from users table + students table using inheritance pattern
     */
    public function loadById(int $id): bool {
        // Get user data from users table (base class data)
        $userStmt = $this->db->prepare('
            SELECT u.id, u.full_name, u.email, u.password, u.role, u.created_at 
            FROM users u 
            WHERE u.id = :id AND u.role = "student"
        ');
        $userStmt->execute([':id' => $id]);
        $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$userData) {
            return false;
        }

        // Initialize parent User class with data from users table
        parent::__construct($userData['id'], $userData['full_name'], 'student', $userData['email']);

        // Get student-specific data from students table
        $studentStmt = $this->db->prepare('SELECT * FROM students WHERE id = :id');
        $studentStmt->execute([':id' => $id]);
        $studentData = $studentStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($studentData) {
            $this->mapStudentData($studentData);
        }

        return true;
    }

    /**
     * Get student profile data as array
     */
    public function getProfile(): array {
        $profile = [
            'id' => $this->id,
            'full_name' => $this->fullName,
            'email' => $this->email,
            'role' => $this->role,
        ];

        // Add student-specific data if available
        if ($this->nic !== null) {
            $profile = array_merge($profile, [
                'nic' => $this->nic,
                'dob' => $this->dob,
                'gender' => $this->gender,
                'phone' => $this->phone,
                'address' => $this->address,
                'city' => $this->city,
                'student_id' => $this->student_id,
                'university' => $this->university,
                'faculty' => $this->faculty,
                'year_of_study' => $this->year_of_study,
                'degree_program' => $this->degree_program,
                'expected_graduation_year' => $this->expected_graduation_year,
                'gpa' => $this->gpa,
                'student_id_card' => $this->student_id_card,
                'profile_image' => $this->profile_image,
                'areas_of_interest' => $this->areas_of_interest,
                'academic_achievements' => $this->academic_achievements,
                'verification_status' => $this->verification_status
            ]);
        }

        return $profile;
    }

    /**
     * Create student record - FIRST in users table, THEN copy all data to students table (UPSERT method)
     */
    public function createStudent(array $userData, array $studentData): bool {
        $this->db->beginTransaction();
        
        try {
            // STEP 1: Insert into users table first (base class)
            $userStmt = $this->db->prepare('
                INSERT INTO users (full_name, email, password, role) 
                VALUES (:full_name, :email, :password, "student")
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
            
            // STEP 3: Copy ALL data to students table using UPSERT (INSERT ... ON DUPLICATE KEY UPDATE)
            $studentStmt = $this->db->prepare('
                INSERT INTO students (
                    id, nic, dob, gender, phone, address, city, student_id, university, 
                    faculty, year_of_study, degree_program, expected_graduation_year, 
                    gpa, student_id_card, profile_image, areas_of_interest, 
                    academic_achievements, verification_status
                ) VALUES (
                    :id, :nic, :dob, :gender, :phone, :address, :city, :student_id, 
                    :university, :faculty, :year_of_study, :degree_program, 
                    :expected_graduation_year, :gpa, :student_id_card, :profile_image, 
                    :areas_of_interest, :academic_achievements, :verification_status
                ) ON DUPLICATE KEY UPDATE
                    nic = VALUES(nic),
                    dob = VALUES(dob),
                    gender = VALUES(gender),
                    phone = VALUES(phone),
                    address = VALUES(address),
                    city = VALUES(city),
                    student_id = VALUES(student_id),
                    university = VALUES(university),
                    faculty = VALUES(faculty),
                    year_of_study = VALUES(year_of_study),
                    degree_program = VALUES(degree_program),
                    expected_graduation_year = VALUES(expected_graduation_year),
                    gpa = VALUES(gpa),
                    student_id_card = VALUES(student_id_card),
                    profile_image = VALUES(profile_image),
                    areas_of_interest = VALUES(areas_of_interest),
                    academic_achievements = VALUES(academic_achievements),
                    verification_status = VALUES(verification_status),
                    updated_at = NOW()
            ');
            
            $studentStmt->execute([
                ':id' => $userId,
                // Student-specific data
                ':nic' => $studentData['nic'] ?? null,
                ':dob' => $studentData['dob'] ?? null,
                ':gender' => $studentData['gender'] ?? null,
                ':phone' => $studentData['phone'] ?? null,
                ':address' => $studentData['address'] ?? null,
                ':city' => $studentData['city'] ?? null,
                ':student_id' => $studentData['student_id'] ?? null,
                ':university' => $studentData['university'] ?? null,
                ':faculty' => $studentData['faculty'] ?? 'Faculty of Law',
                ':year_of_study' => $studentData['year_of_study'] ?? null,
                ':degree_program' => $studentData['degree_program'] ?? 'LL.B (Hons)',
                ':expected_graduation_year' => $studentData['expected_graduation_year'] ?? null,
                ':gpa' => $studentData['gpa'] ?? null,
                ':student_id_card' => $studentData['student_id_card'] ?? null,
                ':profile_image' => $studentData['profile_image'] ?? null,
                ':areas_of_interest' => $studentData['areas_of_interest'] ?? null,
                ':academic_achievements' => $studentData['academic_achievements'] ?? null,
                ':verification_status' => 'pending'
            ]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Student creation error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update student profile
     */
    public function updateProfile(array $data): bool {
        $this->db->beginTransaction();
        
        try {
            // Update users table
            if (isset($data['full_name']) || isset($data['email'])) {
                $userFields = [];
                $userParams = [':id' => $this->id];
                
                if (isset($data['full_name'])) {
                    $userFields[] = 'full_name = :full_name';
                    $userParams[':full_name'] = $data['full_name'];
                }
                
                if (isset($data['email'])) {
                    $userFields[] = 'email = :email';
                    $userParams[':email'] = $data['email'];
                }
                
                if (!empty($userFields)) {
                    $userSql = 'UPDATE users SET ' . implode(', ', $userFields) . ' WHERE id = :id';
                    $userStmt = $this->db->prepare($userSql);
                    $userStmt->execute($userParams);
                }
            }
            
            // Update students table
            $studentFields = [];
            $studentParams = [':id' => $this->id];
            
            $allowedFields = [
                'nic', 'dob', 'gender', 'phone', 'address', 'city', 'student_id',
                'university', 'faculty', 'year_of_study', 'degree_program',
                'expected_graduation_year', 'gpa', 'student_id_card', 'profile_image',
                'areas_of_interest', 'academic_achievements'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $studentFields[] = "$field = :$field";
                    $studentParams[":$field"] = $data[$field];
                }
            }
            
            if (!empty($studentFields)) {
                $studentSql = 'UPDATE students SET ' . implode(', ', $studentFields) . ', updated_at = NOW() WHERE id = :id';
                $studentStmt = $this->db->prepare($studentSql);
                $studentStmt->execute($studentParams);
            }
            
            $this->db->commit();
            
            // Reload the object with updated data
            $this->loadById($this->id);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Student update error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all verified students
     */
    public static function getAllVerifiedStudents(PDO $db): array {
        $stmt = $db->prepare('
            SELECT s.*, u.full_name, u.email, u.created_at 
            FROM students s 
            JOIN users u ON s.id = u.id 
            WHERE s.verification_status = "verified" 
            ORDER BY u.full_name ASC
        ');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verify student
     */
    public static function verifyStudent(PDO $db, int $id): bool {
        try {
            $stmt = $db->prepare('UPDATE students SET verification_status = "verified", updated_at = NOW() WHERE id = :id');
            return $stmt->execute([':id' => $id]);
        } catch (Exception $e) {
            error_log("Student verification error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Map student data from database to object properties
     */
    private function mapStudentData(array $data): void {
        $this->nic = $data['nic'] ?? null;
        $this->dob = $data['dob'] ?? null;
        $this->gender = $data['gender'] ?? null;
        $this->phone = $data['phone'] ?? null;
        $this->address = $data['address'] ?? null;
        $this->city = $data['city'] ?? null;
        $this->student_id = $data['student_id'] ?? null;
        $this->university = $data['university'] ?? null;
        $this->faculty = $data['faculty'] ?? null;
        $this->year_of_study = $data['year_of_study'] ?? null;
        $this->degree_program = $data['degree_program'] ?? null;
        $this->expected_graduation_year = $data['expected_graduation_year'] ?? null;
        $this->gpa = $data['gpa'] ?? null;
        $this->student_id_card = $data['student_id_card'] ?? null;
        $this->profile_image = $data['profile_image'] ?? null;
        $this->areas_of_interest = $data['areas_of_interest'] ?? null;
        $this->academic_achievements = $data['academic_achievements'] ?? null;
        $this->verification_status = $data['verification_status'] ?? null;
    }
}
?>