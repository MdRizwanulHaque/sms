<?php
// api/contacts.php

header('Content-Type: application/json');

include 'db_connect.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // ... (existing code for GET) ...
        break;

    case 'POST':
        // Handle single contact addition via JSON
        if ($_SERVER['CONTENT_TYPE'] === 'application/json') {
            $data = json_decode(file_get_contents('php://input'), true);
            $name = $data['name'];
            $phone_number = $data['phone_number'];
            $stmt = $conn->prepare("INSERT INTO contacts (name, phone_number) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $phone_number);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Contact added successfully.']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Error adding contact: ' . $stmt->error]);
            }
            $stmt->close();

        // Handle bulk CSV file upload
        } elseif (isset($_FILES['csv_file'])) {
            $file = $_FILES['csv_file']['tmp_name'];
            $handle = fopen($file, 'r');
            $insert_count = 0;
            
            // Prepare statement for insertion
            $stmt = $conn->prepare("INSERT INTO contacts (name, phone_number) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $phone_number);

            // Skip the header row if it exists
            fgetcsv($handle);

            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Assuming CSV format: name,phone_number
                $name = trim($data[0]);
                $phone_number = trim($data[1]);

                // Check for valid data before inserting
                if (!empty($name) && !empty($phone_number)) {
                    // Try to execute the prepared statement
                    if ($stmt->execute()) {
                        $insert_count++;
                    }
                }
            }
            fclose($handle);
            $stmt->close();
            
            echo json_encode(['success' => true, 'message' => "Successfully added $insert_count contacts from CSV."]);

        } else {
            http_response_code(400); // Bad Request
            echo json_encode(['success' => false, 'message' => 'Invalid POST request.']);
        }
        break;

    case 'DELETE':
        // ... (existing code for DELETE) ...
        break;

    default:
        // ... (existing code for default) ...
        break;
}

$conn->close();
?>