<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';
require_once '../includes/Auth.php';
require_once '../modules/Resident.php';
require_once '../modules/Clearance.php';
require_once '../modules/Project.php';
require_once '../modules/Incident.php';
require_once '../modules/Announcement.php';
require_once '../modules/Health.php';
require_once '../modules/Social.php';
require_once '../modules/Lupon.php';
require_once '../modules/Finance.php';

session_start();

$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path = str_replace('/barangay/api/router.php', '', $path);
if (empty($path)) $path = $_GET['path'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$database = new Database();
$db = $database->getConnection();

try {
    switch ($path) {
        case '/auth/login':
            if ($method === 'POST') {
                $auth = new Auth();
                $input = json_decode(file_get_contents('php://input'), true);
                
                if ($auth->login($input['username'], $input['password'])) {
                    echo json_encode(['success' => true, 'message' => 'Login successful']);
                } else {
                    http_response_code(401);
                    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
                }
            }
            break;
            
        case '/residents':
            $resident = new Resident($db);
            if ($method === 'GET') {
                $query = $_GET['query'] ?? '';
                if ($query) {
                    $results = $resident->search($query);
                } else {
                    $results = $resident->getAll();
                }
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $resident->create($input);
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/clearances':
            $clearance = new Clearance($db);
            if ($method === 'GET') {
                $results = $clearance->getAll();
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $tracking = $clearance->createRequest(
                    $input['resident_id'], 
                    $input['certificate_type_id'], 
                    $input['purpose']
                );
                echo json_encode(['success' => !!$tracking, 'tracking_no' => $tracking]);
            }
            break;
            
        case '/projects':
            $project = new Project($db);
            if ($method === 'GET') {
                $id = $_GET['id'] ?? null;
                if ($id) {
                    $results = $project->getById($id);
                } else {
                    $results = $project->getAll();
                }
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $input['barangay_id'] = '550e8400-e29b-41d4-a716-446655440000';
                $input['owner_user_id'] = $_SESSION['user_id'] ?? null;
                $result = $project->create($input);
                echo json_encode(['success' => $result]);
            } elseif ($method === 'PUT') {
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $project->update($input);
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/incidents':
            $incident = new Incident($db);
            if ($method === 'GET') {
                $id = $_GET['id'] ?? null;
                if ($id) {
                    $results = $incident->getById($id);
                } else {
                    $results = $incident->getAll();
                }
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $input['barangay_id'] = '550e8400-e29b-41d4-a716-446655440000';
                $input['created_by'] = $_SESSION['user_id'] ?? null;
                $result = $incident->create($input);
                echo json_encode(['success' => $result]);
            } elseif ($method === 'PUT') {
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $incident->update($input);
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/announcements':
            $announcement = new Announcement($db);
            if ($method === 'GET') {
                $results = $announcement->getAll();
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $input['barangay_id'] = '550e8400-e29b-41d4-a716-446655440000';
                $input['created_by'] = $_SESSION['user_id'] ?? null;
                $result = $announcement->create($input);
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/health':
            $health = new Health($db);
            if ($method === 'GET') {
                $resident_id = $_GET['resident_id'] ?? null;
                if ($resident_id) {
                    $profile = $health->getResidentHealth($resident_id);
                    $immunizations = $health->getImmunizations();
                    echo json_encode(['profile' => $profile, 'immunizations' => $immunizations]);
                } else {
                    $profiles = $health->getHealthProfiles();
                    $immunizations = $health->getImmunizations();
                    $stats = $health->getStats();
                    echo json_encode(['profiles' => $profiles, 'immunizations' => $immunizations, 'stats' => $stats]);
                }
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $health->addImmunization($input);
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/social':
            $social = new Social($db);
            if ($method === 'GET') {
                $type = $_GET['type'] ?? 'beneficiaries';
                if ($type === 'beneficiaries') {
                    $program = $_GET['program'] ?? null;
                    $results = $social->getBeneficiaries($program);
                } else {
                    $beneficiary_id = $_GET['beneficiary_id'] ?? null;
                    $results = $social->getAidReleases($beneficiary_id);
                }
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $type = $input['type'] ?? 'beneficiary';
                if ($type === 'beneficiary') {
                    $result = $social->enrollBeneficiary($input);
                } else {
                    $input['released_by'] = $_SESSION['user_id'] ?? null;
                    $result = $social->releaseAid($input);
                }
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/lupon':
            $lupon = new Lupon($db);
            if ($method === 'GET') {
                $type = $_GET['type'] ?? 'cases';
                if ($type === 'cases') {
                    $status = $_GET['status'] ?? null;
                    $results = $lupon->getCases($status);
                } else {
                    $case_id = $_GET['case_id'] ?? null;
                    $results = $lupon->getSessions($case_id);
                }
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $type = $input['type'] ?? 'case';
                if ($type === 'case') {
                    $case_no = $lupon->createCase($input);
                    echo json_encode(['success' => !!$case_no, 'case_no' => $case_no]);
                } else {
                    $result = $lupon->scheduleSession($input);
                    echo json_encode(['success' => $result]);
                }
            } elseif ($method === 'PUT') {
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $lupon->updateCase($input);
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/users':
            if ($method === 'GET') {
                $role = $_GET['role'] ?? null;
                $query = "SELECT u.id, u.username, u.email FROM users u";
                $params = [];
                if ($role) {
                    $query .= " JOIN user_roles ur ON u.id = ur.user_id 
                              JOIN roles r ON ur.role_id = r.id 
                              WHERE r.name = ? AND u.is_active = 1";
                    $params[] = $role;
                } else {
                    $query .= " WHERE u.is_active = 1";
                }
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($results);
            }
            break;
                $params = [];
                if ($role) {
                    $query .= " JOIN user_roles ur ON u.id = ur.user_id 
                              JOIN roles r ON ur.role_id = r.id 
                              WHERE r.name = ? AND u.is_active = 1";
                    $params[] = $role;
                } else {
                    $query .= " WHERE u.is_active = 1";
                }
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($results);
            }
            break;
            
        case '/clearances':
            $clearance = new Clearance($db);
            if ($method === 'GET') {
                $results = $clearance->getAll();
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $tracking = $clearance->createRequest(
                    $input['resident_id'], 
                    $input['certificate_type_id'], 
                    $input['purpose']
                );
                echo json_encode(['success' => !!$tracking, 'tracking_no' => $tracking]);
            } elseif ($method === 'PUT') {
                $input = json_decode(file_get_contents('php://input'), true);
                $user_id = $_SESSION['user_id'] ?? null;
                $result = $clearance->updateStatus($input['clearance_id'], $input['status'], $user_id);
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/finance':
            // Create finance tables if not exist
            $db->exec("CREATE TABLE IF NOT EXISTS budgets (
                id VARCHAR(36) PRIMARY KEY,
                project_id VARCHAR(36) NOT NULL,
                fiscal_year INT NOT NULL,
                source VARCHAR(100) NOT NULL,
                amount_allocated DECIMAL(15,2) NOT NULL,
                approved_by VARCHAR(36),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id)
            )");
            
            $db->exec("CREATE TABLE IF NOT EXISTS disbursements (
                id VARCHAR(36) PRIMARY KEY,
                project_id VARCHAR(36) NOT NULL,
                date DATE NOT NULL,
                payee VARCHAR(255) NOT NULL,
                amount DECIMAL(15,2) NOT NULL,
                mop VARCHAR(50) DEFAULT 'cash',
                dv_no VARCHAR(100),
                ors_no VARCHAR(100),
                particulars TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id)
            )");
            
            $finance = new Finance($db);
            $type = $_GET['type'] ?? 'disbursements';
            
            if ($method === 'GET') {
                if ($type === 'collections') {
                    $date_from = $_GET['date_from'] ?? null;
                    $date_to = $_GET['date_to'] ?? null;
                    $results = $finance->getCollections($date_from, $date_to);
                } elseif ($type === 'disbursements') {
                    $project_id = $_GET['project_id'] ?? null;
                    $results = $finance->getDisbursements($project_id);
                } elseif ($type === 'budget_summary') {
                    $fiscal_year = $_GET['fiscal_year'] ?? null;
                    $results = $finance->getBudgetSummary($fiscal_year);
                }
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                if ($type === 'disbursement') {
                    $input['approved_by'] = $_SESSION['user_id'] ?? null;
                    $result = $finance->createDisbursement($input);
                } elseif ($type === 'budget') {
                    $input['approved_by'] = $_SESSION['user_id'] ?? null;
                    $result = $finance->createBudget($input);
                }
                echo json_encode(['success' => $result]);
            }
            break;
            
        case '/mediators':
            // Create table if not exists
            $db->exec("CREATE TABLE IF NOT EXISTS lupon_mediators (
                id VARCHAR(36) PRIMARY KEY,
                full_name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                phone VARCHAR(20) NOT NULL,
                is_active BOOLEAN DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            
            // Update lupon_sessions table to use mediator_id
            try {
                $db->exec("ALTER TABLE lupon_sessions ADD COLUMN mediator_id VARCHAR(36)");
                $db->exec("ALTER TABLE lupon_sessions ADD FOREIGN KEY (mediator_id) REFERENCES lupon_mediators(id)");
            } catch (Exception $e) {
                // Column might already exist, ignore error
            }
            
            if ($method === 'GET') {
                $query = "SELECT id, full_name, email, phone, created_at FROM lupon_mediators 
                         WHERE is_active = 1 ORDER BY created_at DESC";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                
                // Generate UUID for new mediator
                $mediator_id = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                    mt_rand(0, 0xffff),
                    mt_rand(0, 0x0fff) | 0x4000,
                    mt_rand(0, 0x3fff) | 0x8000,
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
                );
                
                try {
                    // Insert mediator
                    $stmt = $db->prepare("INSERT INTO lupon_mediators (id, full_name, email, phone, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
                    $stmt->execute([$mediator_id, $input['full_name'], $input['email'], $input['phone']]);
                    
                    echo json_encode(['success' => true, 'mediator_id' => $mediator_id]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
            }
            break;
            
        case '/residents':
            $resident = new Resident($db);
            if ($method === 'GET') {
                $id = $_GET['id'] ?? null;
                $query = $_GET['query'] ?? '';
                if ($id) {
                    $results = $resident->getById($id);
                } elseif ($query) {
                    $results = $resident->search($query);
                } else {
                    $results = $resident->getAll();
                }
                echo json_encode($results);
            } elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $resident->create($input);
                echo json_encode(['success' => $result]);
            } elseif ($method === 'PUT') {
                $input = json_decode(file_get_contents('php://input'), true);
                $result = $resident->update($input);
                echo json_encode(['success' => $result]);
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>