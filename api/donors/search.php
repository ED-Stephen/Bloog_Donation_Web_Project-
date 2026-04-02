<?php
require_once '../config/database.php';
require_once '../models/Donor.php';

$database = new Database();
$db = $database->getConnection();
$donor = new Donor($db);

$donors_arr = [];

// Check search parameters
if(isset($_GET['blood_type']) && isset($_GET['city'])) {
    // Search by both
    $stmt1 = $donor->searchByBloodType($_GET['blood_type']);
    $stmt2 = $donor->searchByCity($_GET['city']);
    
    // Intersection of results (PHP-side)
    $donors_by_blood = [];
    while($row = $stmt1->fetch(PDO::FETCH_ASSOC)) {
        $donors_by_blood[$row['id']] = $row;
    }
    
    while($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
        if(isset($donors_by_blood[$row['id']])) {
            $donors_arr[] = [
                "name" => $row['name'],
                "blood_type" => $row['blood_type'],
                "city" => $row['city'],
                "phone" => $row['phone'],
                "last_donation_date" => $row['last_donation_date']
            ];
        }
    }
} elseif(isset($_GET['blood_type'])) {
    $stmt = $donor->searchByBloodType($_GET['blood_type']);
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $donors_arr[] = [
            "name" => $row['name'],
            "blood_type" => $row['blood_type'],
            "city" => $row['city'],
            "phone" => $row['phone'],
            "last_donation_date" => $row['last_donation_date']
        ];
    }
} elseif(isset($_GET['city'])) {
    $stmt = $donor->searchByCity($_GET['city']);
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $donors_arr[] = [
            "name" => $row['name'],
            "blood_type" => $row['blood_type'],
            "city" => $row['city'],
            "phone" => $row['phone'],
            "last_donation_date" => $row['last_donation_date']
        ];
    }
} else {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "No search parameters provided"
    ]);
    exit();
}

echo json_encode([
    "status" => "success",
    "data" => $donors_arr
]);
?>