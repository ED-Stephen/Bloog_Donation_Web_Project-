<?php
class Donor {
    private $conn;
    private $table_name = "donors";

    public $id;
    public $name;
    public $blood_type;
    public $city;
    public $phone;
    public $last_donation_date;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create donor
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET name=:name, blood_type=:blood_type, city=:city, 
                    phone=:phone, last_donation_date=:last_donation_date";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->blood_type = htmlspecialchars(strip_tags($this->blood_type));
        $this->city = htmlspecialchars(strip_tags($this->city));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->last_donation_date = htmlspecialchars(strip_tags($this->last_donation_date));

        // Bind values
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":blood_type", $this->blood_type);
        $stmt->bindParam(":city", $this->city);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":last_donation_date", $this->last_donation_date);

        if($stmt->execute()) {
            // Get the last inserted ID
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Read all donors
    public function read() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read single donor
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        return $stmt;
    }

    // Search by blood type
    public function searchByBloodType($blood_type) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE blood_type = ? ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $blood_type);
        $stmt->execute();
        return $stmt;
    }

    // Search by city
    public function searchByCity($city) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE city LIKE ? ORDER BY name ASC";
        $city = "%{$city}%";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $city);
        $stmt->execute();
        return $stmt;
    }

    // Get emergency donors (available for immediate donation)
    public function getEmergencyDonors() {
        $three_months_ago = date('Y-m-d', strtotime('-3 months'));
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE last_donation_date <= ? OR last_donation_date IS NULL 
                 ORDER BY last_donation_date ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $three_months_ago);
        $stmt->execute();
        return $stmt;
    }

    // Delete donor
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Update donor
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET name=:name, blood_type=:blood_type, city=:city, 
                    phone=:phone, last_donation_date=:last_donation_date
                WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->blood_type = htmlspecialchars(strip_tags($this->blood_type));
        $this->city = htmlspecialchars(strip_tags($this->city));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->last_donation_date = htmlspecialchars(strip_tags($this->last_donation_date));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":blood_type", $this->blood_type);
        $stmt->bindParam(":city", $this->city);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":last_donation_date", $this->last_donation_date);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>