<?php
// api/api.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Include your database connection file
require_once 'db_connect.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'contacts':
        if ($method === 'GET') {
            $sql = "SELECT id, name, phone_number FROM contacts";
            $result = $conn->query($sql);
            $contacts = [];
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $contacts[] = $row;
                }
            }
            echo json_encode($contacts);
        } elseif ($method === 'POST') {
            if (isset($_FILES['csv-file'])) {
                $file = $_FILES['csv-file']['tmp_name'];
                $handle = fopen($file, 'r');
                $insert_count = 0;
                
                $stmt = $conn->prepare("INSERT IGNORE INTO contacts (name, phone_number) VALUES (?, ?)");
                
                fgetcsv($handle); // Skip header row
                
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $name = trim($data[0]);
                    $phone_number = trim($data[1]);
                    
                    if (!empty($name) && !empty($phone_number)) {
                        $stmt->bind_param("ss", $name, $phone_number);
                        if ($stmt->execute()) {
                            $insert_count++;
                        }
                    }
                }
                fclose($handle);
                $stmt->close();
                
                echo json_encode(['success' => true, 'message' => "Successfully added $insert_count contacts from CSV."]);

            } else {
                $data = json_decode(file_get_contents('php://input'), true);
                $name = $data['name'] ?? '';
                $phone_number = $data['phone_number'] ?? '';

                if (empty($name) || empty($phone_number)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Name and phone number are required.']);
                    break;
                }

                $stmt = $conn->prepare("INSERT INTO contacts (name, phone_number) VALUES (?, ?)");
                $stmt->bind_param("ss", $name, $phone_number);
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Contact added successfully.']);
                } else {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Error adding contact: ' . $stmt->error]);
                }
                $stmt->close();
            }
        } elseif ($method === 'DELETE') {
            $data = json_decode(file_get_contents('php://input'), true);
            $id = $data['id'] ?? null;
            if ($id === null) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Contact ID is required for deletion.']);
                break;
            }

            $stmt = $conn->prepare("DELETE FROM contacts WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Contact deleted successfully.']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Error deleting contact: ' . $stmt->error]);
            }
            $stmt->close();
        }
        break;

    case 'groups':
        if ($method === 'GET') {
            $sql = "SELECT id, group_name FROM contact_groups";
            $result = $conn->query($sql);
            $groups = [];
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $groups[] = $row;
                }
            }
            echo json_encode($groups);
        } elseif ($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $group_name = $data['group_name'] ?? '';
            
            if (empty($group_name)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Group name is required.']);
                break;
            }
            
            $stmt = $conn->prepare("INSERT INTO contact_groups (group_name) VALUES (?)");
            $stmt->bind_param("s", $group_name);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Group created successfully.']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Error creating group: ' . $stmt->error]);
            }
            $stmt->close();
        }
        break;

    case 'group_contacts':
        if ($method === 'GET') {
            $group_id = $_GET['group_id'] ?? null;
            if ($group_id === null) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Group ID is required.']);
                break;
            }
            $stmt = $conn->prepare("SELECT c.id, c.name, c.phone_number FROM contacts c JOIN group_contacts gc ON c.id = gc.contact_id WHERE gc.group_id = ?");
            $stmt->bind_param("i", $group_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $contacts = [];
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $contacts[] = $row;
                }
            }
            echo json_encode($contacts);
        } elseif ($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $group_id = $data['group_id'] ?? null;
            $contact_ids = $data['contact_ids'] ?? [];

            if (empty($group_id) || empty($contact_ids)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Group ID and contact IDs are required.']);
                break;
            }
            
            $success_count = 0;
            $stmt = $conn->prepare("INSERT IGNORE INTO group_contacts (group_id, contact_id) VALUES (?, ?)");
            foreach ($contact_ids as $contact_id) {
                $stmt->bind_param("ii", $group_id, $contact_id);
                if ($stmt->execute()) {
                    $success_count++;
                }
            }
            $stmt->close();
            echo json_encode(['success' => true, 'message' => "Added $success_count contacts to the group."]);
        }
        break;
        
    case 'send_sms':
        if ($method === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $phone_numbers = $data['phone_numbers'] ?? [];
            $message = $data['message'] ?? '';

            if (empty($phone_numbers) || empty($message)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Phone numbers and message are required.']);
                break;
            }

            $results = [];
            foreach ($phone_numbers as $number) {
                // Mock SMS sending logic
                $log_message = date('Y-m-d H:i:s') . " - SMS sent to: $number. Message: '$message'\n";
                file_put_contents('sms_log.txt', $log_message, FILE_APPEND);

                $results[] = ['phone_number' => $number, 'status' => 'sent'];
            }
            echo json_encode(['success' => true, 'message' => 'Bulk SMS process completed.', 'results' => $results]);
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Resource not found.']);
        break;
}

$conn->close();