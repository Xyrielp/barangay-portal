<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get comprehensive statistics
$stats = [];

// Total residents
$stmt = $db->query("SELECT COUNT(*) as total FROM residents WHERE status = 'active'");
$stats['residents'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Households
$stmt = $db->query("SELECT COUNT(*) as total FROM households");
$stats['households'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Clearances
$stmt = $db->query("SELECT COUNT(*) as total FROM clearance_requests WHERE status = 'pending'");
$stats['pending_clearances'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM clearance_requests WHERE status = 'approved'");
$stats['approved_clearances'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Projects
$stmt = $db->query("SELECT COUNT(*) as total FROM projects WHERE status = 'ongoing'");
$stats['active_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM projects WHERE status = 'completed'");
$stats['completed_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Incidents
$stmt = $db->query("SELECT COUNT(*) as total FROM incidents WHERE status = 'open'");
$stats['open_incidents'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Health & Social
$stmt = $db->query("SELECT COUNT(*) as total FROM health_profiles");
$stats['health_profiles'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM beneficiaries WHERE status = 'active'");
$stats['beneficiaries'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM immunizations WHERE date_administered >= DATE_SUB(NOW(), INTERVAL 1 YEAR)");
$stats['recent_immunizations'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Lupon Cases
$stmt = $db->query("SELECT COUNT(*) as total FROM cases WHERE status IN ('filed', 'scheduled')");
$stats['pending_cases'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$stmt = $db->query("SELECT COUNT(*) as total FROM cases WHERE status = 'settled'");
$stats['settled_cases'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Finance
$stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE MONTH(paid_at) = MONTH(NOW()) AND YEAR(paid_at) = YEAR(NOW())");
$stats['monthly_collections'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Demographics
$stmt = $db->query("SELECT 
    SUM(CASE WHEN sex = 'Male' THEN 1 ELSE 0 END) as male_count,
    SUM(CASE WHEN sex = 'Female' THEN 1 ELSE 0 END) as female_count,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) <= 18 THEN 1 ELSE 0 END) as minors,
    SUM(CASE WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) >= 60 THEN 1 ELSE 0 END) as seniors
    FROM residents WHERE status = 'active'");
$demographics = $stmt->fetch(PDO::FETCH_ASSOC);

// Monthly clearance requests
$stmt = $db->query("SELECT DATE_FORMAT(requested_at, '%Y-%m') as month, COUNT(*) as count 
                    FROM clearance_requests 
                    WHERE requested_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    GROUP BY month ORDER BY month");
$monthly_clearances = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="index.php" class="hover:text-blue-200">
                    <i class="fas fa-home text-xl"></i>
                </a>
                <h1 class="text-xl font-bold">Reports & Analytics</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-4 sm:mt-8 px-2 sm:px-4">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-4 sm:mb-8">
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-2 sm:p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-users text-blue-600 text-lg sm:text-xl"></i>
                    </div>
                    <div class="ml-3 sm:ml-4">
                        <h3 class="text-lg sm:text-2xl font-bold"><?= number_format($stats['residents']) ?></h3>
                        <p class="text-gray-600 text-sm sm:text-base">Total Residents</p>
                        <p class="text-xs text-gray-500"><?= number_format($stats['households']) ?> Households</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-full">
                        <i class="fas fa-certificate text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold"><?= number_format($stats['pending_clearances']) ?></h3>
                        <p class="text-gray-600">Pending Clearances</p>
                        <p class="text-xs text-gray-500"><?= number_format($stats['approved_clearances']) ?> Approved</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-full">
                        <i class="fas fa-project-diagram text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold"><?= number_format($stats['active_projects']) ?></h3>
                        <p class="text-gray-600">Active Projects</p>
                        <p class="text-xs text-gray-500"><?= number_format($stats['completed_projects']) ?> Completed</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 rounded-full">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold"><?= number_format($stats['open_incidents']) ?></h3>
                        <p class="text-gray-600">Open Incidents</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-4 sm:mb-8">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-pink-100 rounded-full">
                        <i class="fas fa-heartbeat text-pink-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold"><?= number_format($stats['health_profiles']) ?></h3>
                        <p class="text-gray-600">Health Profiles</p>
                        <p class="text-xs text-gray-500"><?= number_format($stats['recent_immunizations']) ?> Recent Vaccines</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-full">
                        <i class="fas fa-hand-holding-heart text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold"><?= number_format($stats['beneficiaries']) ?></h3>
                        <p class="text-gray-600">Beneficiaries</p>
                        <p class="text-xs text-gray-500">Social Programs</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-teal-100 rounded-full">
                        <i class="fas fa-balance-scale text-teal-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold"><?= number_format($stats['pending_cases']) ?></h3>
                        <p class="text-gray-600">Pending Cases</p>
                        <p class="text-xs text-gray-500"><?= number_format($stats['settled_cases']) ?> Settled</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-orange-100 rounded-full">
                        <i class="fas fa-coins text-orange-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold">₱<?= number_format($stats['monthly_collections'], 2) ?></h3>
                        <p class="text-gray-600">Monthly Collections</p>
                        <p class="text-xs text-gray-500">This Month</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Demographics -->
        <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md mb-4 sm:mb-8">
            <h3 class="text-base sm:text-lg font-semibold mb-4">Population Demographics</h3>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="text-center p-4 bg-blue-50 rounded">
                    <div class="text-2xl font-bold text-blue-600"><?= number_format($demographics['male_count']) ?></div>
                    <div class="text-sm text-gray-600">Male</div>
                </div>
                <div class="text-center p-4 bg-pink-50 rounded">
                    <div class="text-2xl font-bold text-pink-600"><?= number_format($demographics['female_count']) ?></div>
                    <div class="text-sm text-gray-600">Female</div>
                </div>
                <div class="text-center p-4 bg-green-50 rounded">
                    <div class="text-2xl font-bold text-green-600"><?= number_format($demographics['minors']) ?></div>
                    <div class="text-sm text-gray-600">Minors (0-18)</div>
                </div>
                <div class="text-center p-4 bg-purple-50 rounded">
                    <div class="text-2xl font-bold text-purple-600"><?= number_format($demographics['seniors']) ?></div>
                    <div class="text-sm text-gray-600">Seniors (60+)</div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-6">
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md">
                <h3 class="text-base sm:text-lg font-semibold mb-4">Monthly Clearance Requests</h3>
                <canvas id="clearanceChart" width="400" height="200"></canvas>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md">
                <h3 class="text-base sm:text-lg font-semibold mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <button onclick="exportResidents()" class="w-full text-left p-3 border rounded hover:bg-blue-50 transition">
                        <i class="fas fa-users mr-2 sm:mr-3 text-blue-600"></i>Export Residents Database
                        <p class="text-xs text-gray-500 ml-5 sm:ml-6 hidden sm:block">Complete resident records with demographics</p>
                    </button>
                    <button onclick="exportClearances()" class="w-full text-left p-3 border rounded hover:bg-green-50 transition">
                        <i class="fas fa-certificate mr-3 text-green-600"></i>Export Clearance Reports
                        <p class="text-xs text-gray-500 ml-6">All clearance requests and approvals</p>
                    </button>
                    <button onclick="exportFinancial()" class="w-full text-left p-3 border rounded hover:bg-orange-50 transition">
                        <i class="fas fa-coins mr-3 text-orange-600"></i>Export Financial Summary
                        <p class="text-xs text-gray-500 ml-6">Collections, disbursements, and budgets</p>
                    </button>
                    <button onclick="exportHealthSocial()" class="w-full text-left p-3 border rounded hover:bg-pink-50 transition">
                        <i class="fas fa-heartbeat mr-3 text-pink-600"></i>Export Health & Social Data
                        <p class="text-xs text-gray-500 ml-6">Health profiles and beneficiary records</p>
                    </button>
                    <button onclick="exportLuponCases()" class="w-full text-left p-3 border rounded hover:bg-teal-50 transition">
                        <i class="fas fa-balance-scale mr-3 text-teal-600"></i>Export Lupon Case Reports
                        <p class="text-xs text-gray-500 ml-6">Mediation cases and settlement records</p>
                    </button>
                    <button onclick="generateMonthlyReport()" class="w-full text-left p-3 border rounded hover:bg-purple-50 transition">
                        <i class="fas fa-file-pdf mr-3 text-purple-600"></i>Generate Monthly Report
                        <p class="text-xs text-gray-500 ml-6">Comprehensive monthly summary PDF</p>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Monthly Clearance Chart
        const ctx = document.getElementById('clearanceChart').getContext('2d');
        const clearanceData = <?= json_encode($monthly_clearances) ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: clearanceData.map(d => d.month),
                datasets: [{
                    label: 'Clearance Requests',
                    data: clearanceData.map(d => d.count),
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        function exportResidents() {
            window.open('api/export.php?type=residents', '_blank');
        }
        
        function exportClearances() {
            window.open('api/export.php?type=clearances', '_blank');
        }
        
        function exportFinancial() {
            window.open('api/export.php?type=financial', '_blank');
        }
        
        function exportHealthSocial() {
            window.open('api/export.php?type=health_social', '_blank');
        }
        
        function exportLuponCases() {
            window.open('api/export.php?type=lupon_cases', '_blank');
        }
        
        function generateMonthlyReport() {
            const month = new Date().toISOString().slice(0, 7); // YYYY-MM format
            window.open(`api/export.php?type=monthly_report&month=${month}`, '_blank');
        }
    </script>
</body>
</html>