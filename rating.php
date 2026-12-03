<?php
// filepath: classes/Rating.php
class Rating {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Add a new rating
    public function addRating($client_id, $lawyer_id, $rating, $review) {
        // Prevent duplicate rating from the same client
        $check = $this->conn->prepare("SELECT id FROM ratings WHERE client_id = ? AND lawyer_id = ?");
        $check->bind_param("ii", $client_id, $lawyer_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            return ["success" => false, "message" => "You have already rated this lawyer."];
        }
        $check->close();

        $stmt = $this->conn->prepare("INSERT INTO ratings (client_id, lawyer_id, rating, review) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $client_id, $lawyer_id, $rating, $review);

        if ($stmt->execute()) {
            return ["success" => true, "message" => "Thank you for your feedback!"];
        } else {
            return ["success" => false, "message" => "Error: " . $this->conn->error];
        }
    }

    // Get average rating for a lawyer
    public function getAverageRating($lawyer_id) {
        $stmt = $this->conn->prepare("SELECT AVG(rating) as avg_rating FROM ratings WHERE lawyer_id = ?");
        $stmt->bind_param("i", $lawyer_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['avg_rating'] ? round($result['avg_rating'], 1) : "No ratings yet";
    }
}
?>
