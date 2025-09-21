<?php
require_once '../includes/Auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    exit('Unauthorized');
}

$database = new Database();
$db = $database->getConnection();

$type = $_GET['type'] ?? '';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $type . '_export_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

switch ($type) {
    case 'residents':
        fputcsv($output, ['ID', 'First Name', 'Middle Name', 'Last Name', 'Suffix', 'Sex', 'Birthdate', 'Age', 'Civil Status', 'Education', 'Occupation', 'Mobile', 'Email', 'Address', 'QR Code', 'Status', 'Created At']);
        
        $stmt = $db->query("SELECT r.*, h.address_line FROM residents r LEFT JOIN households h ON r.household_id = h.id ORDER BY r.last_name, r.first_name");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $age = date_diff(date_create($row['birthdate']), date_create('today'))->y;
            fputcsv($output, [
                $row['id'], $row['first_name'], $row['middle_name'], $row['last_name'], 
                $row['suffix'], $row['sex'], $row['birthdate'], $age, $row['civil_status'],
                $row['education'], $row['occupation'], $row['mobile'], $row['email'],
                $row['address'] ?: $row['address_line'], $row['qr_code'], $row['status'], $row['created_at']
            ]);
        }
        break;
        
    case 'clearances':
        fputcsv($output, ['Tracking No', 'Resident Name', 'Certificate Type', 'Purpose', 'Status', 'Fee Amount', 'Requested At', 'Approved At', 'Released At']);
        
        $stmt = $db->query("SELECT cr.*, ct.name as certificate_name, ct.fee_amount, CONCAT(r.first_name, ' ', r.last_name) as resident_name 
                           FROM clearance_requests cr 
                           JOIN certificate_types ct ON cr.certificate_type_id = ct.id 
                           JOIN residents r ON cr.resident_id = r.id 
                           ORDER BY cr.requested_at DESC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['tracking_no'], $row['resident_name'], $row['certificate_name'],
                $row['purpose'], $row['status'], $row['fee_amount'], $row['requested_at'],
                $row['approved_at'], $row['released_at']
            ]);
        }
        break;
        
    case 'financial':
        fputcsv($output, ['Type', 'Date', 'Description', 'Amount', 'Reference', 'Project']);
        
        // Collections
        $stmt = $db->query("SELECT p.paid_at as date, 'Collection' as type, ct.name as description, p.amount, p.or_no as reference, '' as project
                           FROM payments p 
                           JOIN clearance_requests cr ON p.clearance_request_id = cr.id
                           JOIN certificate_types ct ON cr.certificate_type_id = ct.id
                           ORDER BY p.paid_at DESC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [$row['type'], $row['date'], $row['description'], $row['amount'], $row['reference'], $row['project']]);
        }
        
        // Disbursements
        $stmt = $db->query("SELECT d.date, 'Disbursement' as type, d.particulars as description, d.amount, d.dv_no as reference, p.title as project
                           FROM disbursements d 
                           LEFT JOIN projects p ON d.project_id = p.id
                           ORDER BY d.date DESC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [$row['type'], $row['date'], $row['description'], $row['amount'], $row['reference'], $row['project']]);
        }
        break;
        
    case 'health_social':
        fputcsv($output, ['Resident Name', 'Program Type', 'Blood Type', 'Allergies', 'Chronic Conditions', 'Last Checkup', 'PhilHealth No', 'Beneficiary Status']);
        
        $stmt = $db->query("SELECT CONCAT(r.first_name, ' ', r.last_name) as resident_name,
                           b.program, hp.blood_type, hp.allergies, hp.chronic_conditions, 
                           hp.last_checkup_at, hp.philhealth_no, b.status as beneficiary_status
                           FROM residents r
                           LEFT JOIN health_profiles hp ON r.id = hp.resident_id
                           LEFT JOIN beneficiaries b ON r.id = b.resident_id
                           ORDER BY r.last_name, r.first_name");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['resident_name'], $row['program'], $row['blood_type'], $row['allergies'],
                $row['chronic_conditions'], $row['last_checkup_at'], $row['philhealth_no'], $row['beneficiary_status']
            ]);
        }
        break;
        
    case 'lupon_cases':
        fputcsv($output, ['Case No', 'Complainant', 'Respondent', 'Status', 'Filed Date', 'Sessions', 'Outcome']);
        
        $stmt = $db->query("SELECT c.case_no, 
                           CONCAT(r1.first_name, ' ', r1.last_name) as complainant,
                           CONCAT(r2.first_name, ' ', r2.last_name) as respondent,
                           c.status, c.created_at,
                           COUNT(ls.id) as session_count,
                           GROUP_CONCAT(DISTINCT ls.outcome) as outcomes
                           FROM cases c
                           LEFT JOIN residents r1 ON c.complainant_resident_id = r1.id
                           LEFT JOIN residents r2 ON c.respondent_resident_id = r2.id
                           LEFT JOIN lupon_sessions ls ON c.id = ls.case_id
                           GROUP BY c.id
                           ORDER BY c.created_at DESC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['case_no'], $row['complainant'], $row['respondent'], $row['status'],
                $row['created_at'], $row['session_count'], $row['outcomes']
            ]);
        }
        break;
        
    default:
        fputcsv($output, ['Error', 'Invalid export type']);
        break;
}

fclose($output);
?>