<?php
require_once 'includes/Auth.php';
$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Portal - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <nav class="bg-blue-600 text-white p-4 shadow-lg">
        <div class="container mx-auto flex flex-col sm:flex-row justify-between items-center">
            <div class="flex items-center space-x-2 sm:space-x-4 mb-2 sm:mb-0">
                <i class="fas fa-home text-xl sm:text-2xl"></i>
                <h1 class="text-lg sm:text-xl font-bold">Barangay Portal</h1>
            </div>
            <div class="flex flex-col sm:flex-row items-center space-y-2 sm:space-y-0 sm:space-x-4 text-sm sm:text-base">
                <span class="hidden sm:inline">Welcome, <?= htmlspecialchars($user['username']) ?></span>
                <span class="bg-blue-800 px-2 py-1 rounded text-xs sm:text-sm"><?= htmlspecialchars($user['role'] ?? 'User') ?></span>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded transition text-sm">
                    <i class="fas fa-sign-out-alt mr-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto mt-4 sm:mt-8 px-2 sm:px-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-6">
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-users text-2xl sm:text-3xl text-blue-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold">Residents</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Manage resident records</p>
                    </div>
                </div>
                <a href="residents.php" class="block w-full text-center bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded transition text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-certificate text-2xl sm:text-3xl text-green-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold">Clearances</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Process certificates</p>
                    </div>
                </div>
                <a href="clearances.php" class="block w-full text-center bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded transition text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-project-diagram text-2xl sm:text-3xl text-purple-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold">Projects</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Track barangay projects</p>
                    </div>
                </div>
                <a href="projects.php" class="block w-full text-center bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded transition text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-exclamation-triangle text-2xl sm:text-3xl text-red-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold">Incidents</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Manage incident reports</p>
                    </div>
                </div>
                <a href="incidents.php" class="block w-full text-center bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded transition text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-bullhorn text-2xl sm:text-3xl text-yellow-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold">Announcements</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Public announcements</p>
                    </div>
                </div>
                <a href="announcements.php" class="block w-full text-center bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded transition text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-heartbeat text-2xl sm:text-3xl text-red-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold">Health Services</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Health profiles & immunization</p>
                    </div>
                </div>
                <a href="health.php" class="block w-full text-center bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded transition text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-hand-holding-heart text-2xl sm:text-3xl text-pink-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold">Social Services</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Beneficiaries & aid programs</p>
                    </div>
                </div>
                <a href="social.php" class="block w-full text-center bg-pink-500 hover:bg-pink-600 text-white px-4 py-2 rounded transition text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition border-2 border-teal-200">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-balance-scale text-2xl sm:text-3xl text-teal-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold text-teal-700">Lupon Cases</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Mediation & dispute resolution</p>
                    </div>
                </div>
                <a href="lupon.php" class="block w-full text-center bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded transition font-semibold text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View Cases
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition border-2 border-orange-200">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-coins text-2xl sm:text-3xl text-orange-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold text-orange-700">Finance</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Budget & disbursements</p>
                    </div>
                </div>
                <a href="finance.php" class="block w-full text-center bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded transition font-semibold text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View Finance
                </a>
            </div>
            
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md hover:shadow-lg transition">
                <div class="flex flex-col sm:flex-row items-center mb-4">
                    <i class="fas fa-chart-bar text-2xl sm:text-3xl text-indigo-500 mb-2 sm:mb-0 sm:mr-4"></i>
                    <div class="text-center sm:text-left">
                        <h3 class="text-base sm:text-lg font-semibold">Reports</h3>
                        <p class="text-gray-600 text-xs sm:text-sm">Analytics & reports</p>
                    </div>
                </div>
                <a href="reports.php" class="block w-full text-center bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-2 rounded transition text-sm">
                    <i class="fas fa-arrow-right mr-1"></i>View
                </a>
            </div>
        </div>
        
        <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-xl font-semibold mb-4">Quick Stats</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                <div class="text-center p-4 bg-blue-50 rounded">
                    <div class="text-2xl font-bold text-blue-600" id="total-residents">-</div>
                    <div class="text-sm text-gray-600">Residents</div>
                </div>
                <div class="text-center p-4 bg-green-50 rounded">
                    <div class="text-2xl font-bold text-green-600" id="pending-clearances">-</div>
                    <div class="text-sm text-gray-600">Pending Clearances</div>
                </div>
                <div class="text-center p-4 bg-purple-50 rounded">
                    <div class="text-2xl font-bold text-purple-600" id="active-projects">-</div>
                    <div class="text-sm text-gray-600">Active Projects</div>
                </div>
                <div class="text-center p-4 bg-red-50 rounded">
                    <div class="text-2xl font-bold text-red-600" id="open-incidents">-</div>
                    <div class="text-sm text-gray-600">Open Incidents</div>
                </div>
                <div class="text-center p-4 bg-pink-50 rounded">
                    <div class="text-2xl font-bold text-pink-600" id="beneficiaries">-</div>
                    <div class="text-sm text-gray-600">Beneficiaries</div>
                </div>
                <div class="text-center p-4 bg-teal-50 rounded">
                    <div class="text-2xl font-bold text-teal-600" id="pending-cases">-</div>
                    <div class="text-sm text-gray-600">Pending Cases</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Load comprehensive dashboard stats
        Promise.all([
            fetch('api/router.php?path=/residents'),
            fetch('api/router.php?path=/clearances'),
            fetch('api/router.php?path=/projects'),
            fetch('api/router.php?path=/incidents'),
            fetch('api/router.php?path=/social&type=beneficiaries'),
            fetch('api/router.php?path=/lupon&type=cases')
        ])
        .then(responses => Promise.all(responses.map(r => r.json())))
        .then(([residents, clearances, projects, incidents, beneficiaries, cases]) => {
            document.getElementById('total-residents').textContent = residents.length;
            
            const pendingClearances = clearances.filter(c => c.status === 'pending').length;
            document.getElementById('pending-clearances').textContent = pendingClearances;
            
            const activeProjects = projects.filter(p => p.status === 'ongoing').length;
            document.getElementById('active-projects').textContent = activeProjects;
            
            const openIncidents = incidents.filter(i => i.status === 'open').length;
            document.getElementById('open-incidents').textContent = openIncidents;
            
            document.getElementById('beneficiaries').textContent = beneficiaries.length;
            
            const pendingCases = cases.filter(c => c.status === 'filed' || c.status === 'scheduled').length;
            document.getElementById('pending-cases').textContent = pendingCases;
        })
        .catch(error => {
            console.error('Error loading stats:', error);
            // Set default values on error
            document.getElementById('total-residents').textContent = '0';
            document.getElementById('pending-clearances').textContent = '0';
            document.getElementById('active-projects').textContent = '0';
            document.getElementById('open-incidents').textContent = '0';
            document.getElementById('beneficiaries').textContent = '0';
            document.getElementById('pending-cases').textContent = '0';
        });
    </script>
</body>
</html>