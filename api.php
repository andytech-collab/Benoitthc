<?php
// api.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = 'localhost';
$dbname = 'thc';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

$method = $_SERVER['REQUEST_METHOD'];
$endpoint = isset($_GET['endpoint']) ? $_GET['endpoint'] : '';

function sendResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

function addLog($pdo, $userId, $userName, $userRole, $action, $details) {
    $stmt = $pdo->prepare("INSERT INTO system_logs (user_id, user_name, user_role, action, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $userName, $userRole, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
}

try {
    switch($endpoint) {
        // ========== AUTH ==========
        case 'login':
            if($method !== 'POST') sendResponse(['error' => 'Method not allowed'], 405);
            $input = json_decode(file_get_contents('php://input'), true);
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';
            
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND password = ?");
            $stmt->execute([$email, $password]);
            $user = $stmt->fetch();
            
            if($user) {
                addLog($pdo, $user['user_id'], $user['name'], $user['role'], 'LOGIN', "Connexion de " . $user['name']);
                sendResponse(['success' => true, 'user' => [
                    'id' => $user['user_id'],
                    'email' => $user['email'],
                    'name' => $user['name'],
                    'role' => $user['role']
                ]]);
            } else {
                sendResponse(['error' => 'Email ou mot de passe incorrect'], 401);
            }
            break;
            
        // ========== PATIENTS ==========
        case 'patients':
            if($method === 'GET') {
                $stmt = $pdo->query("SELECT * FROM patients ORDER BY created_at DESC");
                $patients = $stmt->fetchAll();
                foreach($patients as &$p) {
                    $p['id'] = $p['patient_id'];
                }
                sendResponse($patients);
            } elseif($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $patientId = 'p_' . time() . '_' . rand(1000, 9999);
                
                $stmt = $pdo->prepare("INSERT INTO patients (patient_id, nom, prenom, birth, sexe, menopause, telephone, has_assurance, assurance_name) 
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $patientId, $input['nom'], $input['prenom'], $input['birth'] ?? null,
                    $input['sexe'], $input['menopause'] ?? 'non', $input['telephone'] ?? '',
                    $input['hasAssurance'] ? 1 : 0, $input['assuranceName'] ?? null
                ]);
                
                if(isset($input['currentUser'])) {
                    addLog($pdo, $input['currentUser']['id'], $input['currentUser']['name'], $input['currentUser']['role'], 
                           'CREATE_PATIENT', "Création patient: {$input['nom']} {$input['prenom']}");
                }
                sendResponse(['success' => true, 'patient_id' => $patientId]);
            }
            break;
            
        // ========== EXAM TEMPLATES ==========
        case 'exam-templates':
            if($method === 'GET') {
                $stmt = $pdo->query("SELECT * FROM exam_templates ORDER BY name");
                $templates = $stmt->fetchAll();
                foreach($templates as &$t) {
                    $t['id'] = $t['exam_id'];
                    $stmt2 = $pdo->prepare("SELECT * FROM exam_parameters WHERE exam_id = ? ORDER BY sort_order");
                    $stmt2->execute([$t['exam_id']]);
                    $params = $stmt2->fetchAll();
                    foreach($params as &$p) {
                        $p['param'] = $p['param_name'];
                        $p['type'] = $p['param_type'];
                        $p['refMale'] = $p['ref_male'];
                        $p['refFemale'] = $p['ref_female'];
                        $p['refMenopause'] = $p['ref_menopause'];
                        $p['refQuali'] = $p['ref_quali'];
                    }
                    $t['parameters'] = $params;
                }
                sendResponse($templates);
            }
            break;
            
        // ========== PATIENT EXAMS ==========
        case 'patient-exams':
            if($method === 'GET') {
                $patientId = $_GET['patient_id'] ?? '';
                if($patientId) {
                    $stmt = $pdo->prepare("SELECT * FROM patient_exams WHERE patient_id = ? ORDER BY exam_date DESC");
                    $stmt->execute([$patientId]);
                } else {
                    $stmt = $pdo->query("SELECT * FROM patient_exams ORDER BY exam_date DESC LIMIT 100");
                }
                $exams = $stmt->fetchAll();
                foreach($exams as &$e) {
                    $e['id'] = $e['exam_record_id'];
                    $stmt2 = $pdo->prepare("SELECT * FROM exam_results WHERE exam_record_id = ?");
                    $stmt2->execute([$e['exam_record_id']]);
                    $results = $stmt2->fetchAll();
                    foreach($results as &$r) {
                        $r['paramName'] = $r['param_name'];
                        $r['type'] = $r['param_type'];
                        $r['reference'] = $r['reference'];
                        $r['normal'] = $r['is_normal'] == 1;
                    }
                    $e['results'] = $results;
                }
                sendResponse($exams);
            } elseif($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $recordId = 'rec_' . time() . '_' . rand(1000, 9999);
                
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO patient_exams 
                    (exam_record_id, invoice_number, patient_id, patient_nom, patient_prenom, patient_sexe, patient_menopause, 
                     exam_id, exam_name, exam_date, exam_datetime, remarks, global_status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $recordId, $input['invoiceNumber'], $input['patientId'], $input['patientNom'], $input['patientPrenom'],
                    $input['patientSexe'], $input['patientMenopause'] ?? 'non',
                    $input['examId'], $input['examName'], $input['date'], $input['dateTime'],
                    $input['remarks'] ?? '', $input['globalStatus']
                ]);
                
                foreach($input['results'] as $result) {
                    $stmt2 = $pdo->prepare("INSERT INTO exam_results 
                        (exam_record_id, param_name, param_type, value, reference, unit, is_normal) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt2->execute([
                        $recordId, $result['paramName'], $result['type'],
                        $result['value'], $result['reference'] ?? '', $result['unit'] ?? '',
                        $result['normal'] ? 1 : 0
                    ]);
                }
                $pdo->commit();
                
                if(isset($input['currentUser'])) {
                    addLog($pdo, $input['currentUser']['id'], $input['currentUser']['name'], $input['currentUser']['role'],
                           'CREATE_EXAM', "Examen: {$input['examName']} pour {$input['patientNom']} {$input['patientPrenom']} - Facture: {$input['invoiceNumber']}");
                }
                sendResponse(['success' => true, 'record_id' => $recordId]);
            }
            break;
            
        // ========== INVENTAIRE ==========
        case 'inventory':
            if($method === 'GET') {
                $stmt = $pdo->query("SELECT * FROM inventory ORDER BY name");
                $inv = $stmt->fetchAll();
                foreach($inv as &$i) {
                    $i['id'] = $i['product_id'];
                    $i['qty'] = $i['quantity'];
                }
                sendResponse($inv);
            } elseif($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $productId = 'prod_' . time() . '_' . rand(1000, 9999);
                $stmt = $pdo->prepare("INSERT INTO inventory (product_id, name, quantity, supplier, expiry) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$productId, $input['name'], $input['quantity'] ?? 0, $input['supplier'] ?? '', $input['expiry'] ?? null]);
                sendResponse(['success' => true]);
            } elseif($method === 'PUT') {
                $input = json_decode(file_get_contents('php://input'), true);
                if(isset($input['quantity'])) {
                    $stmt = $pdo->prepare("UPDATE inventory SET quantity = quantity + ? WHERE product_id = ?");
                    $stmt->execute([$input['quantity'], $input['product_id']]);
                }
                sendResponse(['success' => true]);
            } elseif($method === 'DELETE') {
                $id = $_GET['id'] ?? '';
                $stmt = $pdo->prepare("DELETE FROM inventory WHERE product_id = ?");
                $stmt->execute([$id]);
                sendResponse(['success' => true]);
            }
            break;
            
        // ========== SUPPLIERS ==========
        case 'suppliers':
            if($method === 'GET') {
                $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY name");
                $suppliers = $stmt->fetchAll();
                foreach($suppliers as &$s) {
                    $s['id'] = $s['supplier_id'];
                }
                sendResponse($suppliers);
            } elseif($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $supplierId = 'sup_' . time() . '_' . rand(1000, 9999);
                $stmt = $pdo->prepare("INSERT INTO suppliers (supplier_id, name, contact) VALUES (?, ?, ?)");
                $stmt->execute([$supplierId, $input['name'], $input['contact']]);
                sendResponse(['success' => true]);
            } elseif($method === 'DELETE') {
                $id = $_GET['id'] ?? '';
                $stmt = $pdo->prepare("DELETE FROM suppliers WHERE supplier_id = ?");
                $stmt->execute([$id]);
                sendResponse(['success' => true]);
            }
            break;
            
        // ========== DIRECTIONS ==========
        case 'directions':
            if($method === 'GET') {
                $stmt = $pdo->query("SELECT * FROM directions ORDER BY name");
                $directions = $stmt->fetchAll();
                foreach($directions as &$d) {
                    $d['id'] = $d['direction_id'];
                }
                sendResponse($directions);
            } elseif($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $directionId = 'dir_' . time() . '_' . rand(1000, 9999);
                $stmt = $pdo->prepare("INSERT INTO directions (direction_id, name, icon) VALUES (?, ?, ?)");
                $stmt->execute([$directionId, $input['name'], $input['icon'] ?? '📁']);
                sendResponse(['success' => true]);
            } elseif($method === 'PUT') {
                $input = json_decode(file_get_contents('php://input'), true);
                $stmt = $pdo->prepare("UPDATE directions SET name = ? WHERE direction_id = ?");
                $stmt->execute([$input['name'], $input['direction_id']]);
                sendResponse(['success' => true]);
            } elseif($method === 'DELETE') {
                $id = $_GET['id'] ?? '';
                $stmt = $pdo->prepare("DELETE FROM directions WHERE direction_id = ?");
                $stmt->execute([$id]);
                sendResponse(['success' => true]);
            }
            break;
            
        // ========== CONSULT FORMS ==========
        case 'consult-forms':
            if($method === 'GET') {
                $directionId = $_GET['direction_id'] ?? '';
                if($directionId) {
                    $stmt = $pdo->prepare("SELECT * FROM consult_forms WHERE direction_id = ?");
                    $stmt->execute([$directionId]);
                } else {
                    $stmt = $pdo->query("SELECT * FROM consult_forms");
                }
                $forms = $stmt->fetchAll();
                foreach($forms as &$f) {
                    $f['id'] = $f['form_id'];
                    $stmt2 = $pdo->prepare("SELECT * FROM consult_questions WHERE form_id = ? ORDER BY sort_order");
                    $stmt2->execute([$f['form_id']]);
                    $questions = $stmt2->fetchAll();
                    foreach($questions as &$q) {
                        $q['id'] = $q['question_id'];
                        $q['text'] = $q['question_text'];
                        $q['type'] = $q['question_type'];
                        $q['required'] = $q['is_required'] == 1;
                        if($q['options_json']) $q['options'] = json_decode($q['options_json'], true);
                    }
                    $f['questions'] = $questions;
                }
                sendResponse($forms);
            } elseif($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $formId = 'form_' . time() . '_' . rand(1000, 9999);
                
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO consult_forms (form_id, direction_id, name) VALUES (?, ?, ?)");
                $stmt->execute([$formId, $input['directionId'], $input['name']]);
                
                foreach($input['questions'] as $idx => $q) {
                    $questionId = 'q_' . time() . '_' . $idx;
                    $stmt2 = $pdo->prepare("INSERT INTO consult_questions 
                        (form_id, question_id, question_text, question_type, is_required, sort_order) 
                        VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt2->execute([$formId, $questionId, $q['text'], $q['type'], $q['required'] ? 1 : 0, $idx]);
                }
                $pdo->commit();
                sendResponse(['success' => true]);
            }
            break;
            
        // ========== CONSULTATIONS ==========
        case 'consultations':
            if($method === 'GET') {
                $patientId = $_GET['patient_id'] ?? '';
                $directionId = $_GET['direction_id'] ?? '';
                $date = $_GET['date'] ?? '';
                
                $sql = "SELECT * FROM consultations WHERE 1=1";
                $params = [];
                if($patientId) { $sql .= " AND patient_id = ?"; $params[] = $patientId; }
                if($directionId) { $sql .= " AND direction_id = ?"; $params[] = $directionId; }
                if($date) { $sql .= " AND consult_date = ?"; $params[] = $date; }
                $sql .= " ORDER BY consult_date DESC";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $consults = $stmt->fetchAll();
                foreach($consults as &$c) {
                    $c['id'] = $c['consult_id'];
                    $stmt2 = $pdo->prepare("SELECT * FROM consult_answers WHERE consult_id = ?");
                    $stmt2->execute([$c['consult_id']]);
                    $c['answers'] = $stmt2->fetchAll();
                }
                sendResponse($consults);
            } elseif($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $consultId = 'cons_' . time() . '_' . rand(1000, 9999);
                
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO consultations 
                    (consult_id, consult_date, direction_id, direction_name, patient_id, patient_nom, patient_prenom, 
                     patient_sexe, doctor_name, form_id, form_name, conclusion) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $consultId, $input['date'], $input['directionId'], $input['directionName'],
                    $input['patientId'], $input['patientNom'], $input['patientPrenom'],
                    $input['patientSexe'], $input['doctor'], $input['formId'], $input['formName'],
                    $input['conclusion'] ?? ''
                ]);
                
                foreach($input['answers'] as $ans) {
                    $stmt2 = $pdo->prepare("INSERT INTO consult_answers 
                        (consult_id, question_id, question_text, answer, answer_type, unit) 
                        VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt2->execute([
                        $consultId, $ans['questionId'], $ans['questionText'],
                        $ans['answer'], $ans['type'], $ans['unit'] ?? ''
                    ]);
                }
                $pdo->commit();
                
                if(isset($input['currentUser'])) {
                    addLog($pdo, $input['currentUser']['id'], $input['currentUser']['name'], $input['currentUser']['role'],
                           'CREATE_CONSULT', "Consultation: {$input['formName']} pour {$input['patientNom']} {$input['patientPrenom']}");
                }
                sendResponse(['success' => true, 'consult_id' => $consultId]);
            } elseif($method === 'DELETE') {
                $id = $_GET['id'] ?? '';
                $stmt = $pdo->prepare("DELETE FROM consultations WHERE consult_id = ?");
                $stmt->execute([$id]);
                sendResponse(['success' => true]);
            }
            break;
            
        // ========== USERS ==========
        case 'users':
            if($method === 'GET') {
                $stmt = $pdo->query("SELECT user_id, email, name, role FROM users ORDER BY name");
                $users = $stmt->fetchAll();
                foreach($users as &$u) {
                    $u['id'] = $u['user_id'];
                }
                sendResponse($users);
            } elseif($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $userId = 'u' . time() . '_' . rand(1000, 9999);
                $stmt = $pdo->prepare("INSERT INTO users (user_id, email, password, name, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $input['email'], $input['password'], $input['name'], $input['role']]);
                sendResponse(['success' => true]);
            } elseif($method === 'DELETE') {
                $id = $_GET['id'] ?? '';
                $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt->execute([$id]);
                sendResponse(['success' => true]);
            }
            break;
            
        // ========== STATS ==========
        case 'stats':
            if($method === 'GET') {
                $totalPatients = $pdo->query("SELECT COUNT(*) as total FROM patients")->fetch()['total'];
                $totalExams = $pdo->query("SELECT COUNT(*) as total FROM patient_exams")->fetch()['total'];
                $totalConsults = $pdo->query("SELECT COUNT(*) as total FROM consultations")->fetch()['total'];
                $totalDirections = $pdo->query("SELECT COUNT(*) as total FROM directions")->fetch()['total'];
                
                sendResponse([
                    'totalPatients' => $totalPatients,
                    'totalExams' => $totalExams,
                    'totalConsultations' => $totalConsults,
                    'totalDirections' => $totalDirections
                ]);
            }
            break;
            
        default:
            sendResponse(['error' => 'Endpoint not found'], 404);
    }
} catch(Exception $e) {
    sendResponse(['error' => $e->getMessage()], 500);
}
?>