<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';
require_once 'modules/Health.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$health = new Health($db);

$healthProfiles = $health->getHealthProfiles();
$immunizations = $health->getImmunizations();
$stats = $health->getStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Services - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="index.php" class="hover:text-blue-200">
                    <i class="fas fa-home text-xl"></i>
                </a>
                <h1 class="text-xl font-bold">Health Services</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-8 px-4">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Health Profiles -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-semibold flex items-center">
                        <i class="fas fa-heartbeat text-red-500 mr-2"></i>
                        Health Profiles
                    </h2>
                </div>
                <div class="p-6">
                    <div class="mb-4">
                        <input type="text" id="healthSearch" placeholder="Search resident..." 
                               class="w-full px-3 py-2 border rounded-md" onkeyup="searchHealthProfiles()">
                    </div>
                    <div id="healthProfiles" class="space-y-3">
                        <?php foreach ($healthProfiles as $profile): ?>
                        <div class="p-3 border rounded-lg">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-medium"><?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?></h4>
                                    <p class="text-sm text-gray-600">Blood Type: <?= htmlspecialchars($profile['blood_type'] ?? 'N/A') ?></p>
                                    <p class="text-xs text-gray-500">Last Checkup: <?= $profile['last_checkup_at'] ? date('M d, Y', strtotime($profile['last_checkup_at'])) : 'Never' ?></p>
                                </div>
                                <div class="text-right">
                                    <button class="text-blue-600 hover:text-blue-800 text-sm">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($healthProfiles)): ?>
                        <p class="text-gray-500 text-center py-4">No health profiles found</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Immunization Records -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="p-6 border-b">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-semibold flex items-center">
                            <i class="fas fa-syringe text-green-500 mr-2"></i>
                            Immunization Records
                        </h2>
                        <button onclick="showImmunizationModal()" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded">
                            <i class="fas fa-plus mr-2"></i>Add Record
                        </button>
                    </div>
                </div>
                <div class="p-6">
                    <div id="immunizationRecords" class="space-y-3">
                        <?php foreach (array_slice($immunizations, 0, 10) as $record): ?>
                        <div class="p-3 border rounded-lg">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-medium"><?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?></h4>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($record['vaccine']) ?> - Dose <?= $record['dose_no'] ?></p>
                                    <p class="text-xs text-gray-500"><?= date('M d, Y', strtotime($record['date_administered'])) ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                        Completed
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($immunizations)): ?>
                        <p class="text-gray-500 text-center py-4">No immunization records found</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-8">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="totalProfiles"><?= $stats['profiles'] ?></h3>
                        <p class="text-gray-600">Health Profiles</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-full">
                        <i class="fas fa-syringe text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="totalImmunizations"><?= $stats['immunizations'] ?></h3>
                        <p class="text-gray-600">Immunizations</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-full">
                        <i class="fas fa-exclamation-triangle text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="pendingCheckups"><?= $stats['pending_checkups'] ?></h3>
                        <p class="text-gray-600">Pending Checkups</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-full">
                        <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold">95%</h3>
                        <p class="text-gray-600">Coverage Rate</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Immunization Modal -->
    <div id="immunizationModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-md max-h-screen overflow-y-auto">
            <h3 class="text-lg font-semibold mb-4">Add Immunization Record</h3>
            <form id="immunizationForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Resident</label>
                        <input type="text" id="residentSearch" placeholder="Search resident..." 
                               class="w-full px-3 py-2 border rounded" onkeyup="searchResident()">
                        <div id="residentResults" class="mt-2 max-h-32 overflow-y-auto border rounded hidden"></div>
                        <input type="hidden" name="resident_id" id="selectedResidentId" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Vaccine</label>
                        <select name="vaccine" required class="w-full px-3 py-2 border rounded">
                            <option value="">Select Vaccine</option>
                            <option value="BCG">BCG</option>
                            <option value="Hepatitis B">Hepatitis B</option>
                            <option value="DPT">DPT</option>
                            <option value="OPV">OPV</option>
                            <option value="MMR">MMR</option>
                            <option value="COVID-19">COVID-19</option>
                            <option value="Influenza">Influenza</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Dose Number</label>
                        <input type="number" name="dose_no" min="1" value="1" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Date Administered</label>
                        <input type="date" name="date_administered" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Provider</label>
                        <input type="text" name="provider" class="w-full px-3 py-2 border rounded" 
                               placeholder="Healthcare provider">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideImmunizationModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded">Save Record</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showImmunizationModal() {
            document.getElementById('immunizationModal').classList.remove('hidden');
            document.getElementById('immunizationModal').classList.add('flex');
        }
        
        function hideImmunizationModal() {
            document.getElementById('immunizationModal').classList.add('hidden');
            document.getElementById('immunizationModal').classList.remove('flex');
        }
        
        function searchResident() {
            const query = document.getElementById('residentSearch').value;
            const results = document.getElementById('residentResults');
            
            if (query.length > 2) {
                fetch(`api/router.php?path=/residents&query=${query}`)
                    .then(response => response.json())
                    .then(data => {
                        results.innerHTML = '';
                        results.classList.remove('hidden');
                        
                        if (data.length === 0) {
                            results.innerHTML = '<div class="p-2 text-gray-500 text-sm">No residents found</div>';
                            return;
                        }
                        
                        data.forEach(resident => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer border-b last:border-b-0';
                            div.innerHTML = `
                                <div class="font-medium">${resident.first_name} ${resident.last_name}</div>
                                <div class="text-sm text-gray-500">${resident.address || 'No address'}</div>
                            `;
                            div.onclick = () => selectResident(resident);
                            results.appendChild(div);
                        });
                    })
                    .catch(error => {
                        console.error('Error searching residents:', error);
                        results.innerHTML = '<div class="p-2 text-red-500 text-sm">Error searching residents</div>';
                    });
            } else {
                results.classList.add('hidden');
                results.innerHTML = '';
            }
        }
        
        function selectResident(resident) {
            document.getElementById('residentSearch').value = `${resident.first_name} ${resident.last_name}`;
            document.getElementById('selectedResidentId').value = resident.id;
            document.getElementById('residentResults').classList.add('hidden');
            document.getElementById('residentResults').innerHTML = '';
        }
        
        // Hide results when clicking outside
        document.addEventListener('click', function(e) {
            const searchInput = document.getElementById('residentSearch');
            const results = document.getElementById('residentResults');
            
            if (searchInput && results && !searchInput.contains(e.target) && !results.contains(e.target)) {
                results.classList.add('hidden');
            }
        });
        
        // Form submission
        document.getElementById('immunizationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            if (!data.resident_id) {
                alert('Please select a resident from the search results');
                return;
            }
            
            fetch('api/router.php?path=/health', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Immunization record added successfully!');
                    hideImmunizationModal();
                    this.reset();
                    document.getElementById('selectedResidentId').value = '';
                    loadImmunizationRecords();
                } else {
                    alert('Error adding immunization record: ' + (result.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Network error: ' + error.message);
            });
        });
        
        function loadImmunizationRecords() {
            fetch('api/router.php?path=/health')
                .then(response => response.json())
                .then(data => {
                    if (data.immunizations) {
                        const container = document.getElementById('immunizationRecords');
                        container.innerHTML = '';
                        
                        if (data.immunizations.length === 0) {
                            container.innerHTML = '<p class="text-gray-500 text-center py-4">No immunization records found</p>';
                            return;
                        }
                        
                        data.immunizations.slice(0, 10).forEach(record => {
                            const div = document.createElement('div');
                            div.className = 'p-3 border rounded-lg';
                            div.innerHTML = `
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-medium">${record.first_name} ${record.last_name}</h4>
                                        <p class="text-sm text-gray-600">${record.vaccine} - Dose ${record.dose_no}</p>
                                        <p class="text-xs text-gray-500">${new Date(record.date_administered).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'})}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                            Completed
                                        </span>
                                    </div>
                                </div>
                            `;
                            container.appendChild(div);
                        });
                        
                        document.getElementById('totalImmunizations').textContent = data.immunizations.length;
                    }
                })
                .catch(error => {
                    console.error('Error loading immunization records:', error);
                });
        }
        
        function searchHealthProfiles() {
            const query = document.getElementById('healthSearch').value.toLowerCase();
            const profiles = document.querySelectorAll('#healthProfiles > div');
            
            profiles.forEach(profile => {
                const name = profile.querySelector('h4').textContent.toLowerCase();
                const bloodType = profile.querySelector('p').textContent.toLowerCase();
                
                if (name.includes(query) || bloodType.includes(query)) {
                    profile.style.display = 'block';
                } else {
                    profile.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>