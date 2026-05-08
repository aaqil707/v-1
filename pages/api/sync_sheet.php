<?php
// Allow cross-origin if needed, and set JSON response
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// 1. Capture the JSON payload sent by the Google Apps Script
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['empid'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid payload or missing empid']);
    exit;
}

$empIdToMatch = (string)$data['empid'];
$profilesDir = __DIR__ . '/profiles/';
$updated = false;

// 2. Scan the profiles directory to find the matching recruiter
$files = glob($profilesDir . 'prof_*.json');
foreach ($files as $file) {
    $json = file_get_contents($file);
    $profile = json_decode($json, true);

    // 3. If the empId matches, update the profile with the live sheet data
    if (isset($profile['empId']) && (string)$profile['empId'] === $empIdToMatch) {
        
        // Match the lowercase keys coming from your specific Google Sheet headers
        if (isset($data['name'])) $profile['name'] = $data['name'];
        if (isset($data['designation'])) $profile['title'] = $data['designation'];
        
        if (isset($data['review'])) {
            $parsedReviews = json_decode($data['review'], true);
            $profile['reviews'] = json_last_error() === JSON_ERROR_NONE ? $parsedReviews : $data['review'];
        }

        // 4. Save the fresh data back to the file
        file_put_contents($file, json_encode($profile, JSON_PRETTY_PRINT));
        $updated = true;
        break; // Stop searching once we find the match
    }
}

// 5. Tell Google the sync was successful
if ($updated) {
    echo json_encode(['success' => true, 'message' => 'Profile updated instantly on server.']);
} else {
    echo json_encode(['success' => false, 'message' => 'No profile found for that empId.']);
}
