<?php
require_once '../config/database.php';
require_once '../models/Donor.php';

$database = new Database();
$db = $database->getConnection();
$donor = new Donor($db);

// Check for query parameters
if(isset($_GET['blood_type']) && isset($_GET['city'])) {
    // Both parameters provided
    header("Location: search.php?blood_type=" . urlencode($_GET['blood_type']) . "&city=" . urlencode($_GET['city']));
    exit();
} elseif(isset($_GET['blood_type'])) {
    // Search by blood type only
    header("Location: search.php?blood_type=" . urlencode($_GET['blood_type']));
    exit();
} elseif(isset($_GET['city'])) {
    // Search by city only
    header("Location: search.php?city=" . urlencode($_GET['city']));
    exit();
}

// No parameters - return all donors
$stmt = $donor->read();
$num = $stmt->rowCount();

if($num > 0) {
    $donors_arr = [];
    
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        extract($row);
        
        $donor_item = [
            "name" => $name,
            "blood_type" => $blood_type,
            "city" => $city,
            "phone" => $phone,
            "last_donation_date" => $last_donation_date
        ];
        
        array_push($donors_arr, $donor_item);
    }
    
    echo json_encode([
        "status" => "success",
        "data" => $donors_arr
    ]);
} else {
    echo json_encode([
        "status" => "success",
        "data" => []
    ]);
}
?>