<?php
require_once '../config/database.php';
require_once '../models/Donor.php';

$database = new Database();
$db = $database->getConnection();
$donor = new Donor($db);

$stmt = $donor->getEmergencyDonors();
$num = $stmt->rowCount();

$donors_arr = [];

if($num > 0) {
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
}

echo json_encode([
    "status" => "success",
    "data" => $donors_arr,
    "message" => "Emergency donors (available for immediate donation)"
]);
?>