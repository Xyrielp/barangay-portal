<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';
require_once 'modules/Social.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$social = new Social($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Services - Barangay Portal</title>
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
                <h1 class="text-xl font-bold">Social Services</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-8 px-4">
        <!-- Program Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-user-friends text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="seniorCount">0</h3>
                        <p class="text-gray-600">Senior Citizens</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-full">
                        <i class="fas fa-wheelchair text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="pwdCount">0</h3>
                        <p class="text-gray-600">PWD</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-full">
                        <i class="fas fa-female text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="soloParentCount">0</h3>
                        <p class="text-gray-600">Solo Parents</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-full">
                        <i class="fas fa-hand-holding-heart text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="fourPsCount">0</h3>
                        <p class="text-gray-600">4Ps Beneficiaries</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Beneficiaries -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="p-6 border-b">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-semibold">Program Beneficiaries</h2>
                        <button onclick="showBeneficiaryModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                            <i class="fas fa-plus mr-2"></i>Enroll Beneficiary
                        </button>
                    </div>
                    <div class="mt-4">
                        <select id="programFilter" class="px-3 py-2 border rounded-md" onchange="filterBeneficiaries()">
                            <option value="">All Programs</option>
                            <option value="Senior">Senior Citizens</option>
                            <option value="PWD">PWD</option>
                            <option value="SoloParent">Solo Parents</option>
                            <option value="4Ps">4Ps</option>
                        </select>
                    </div>
                </div>
                <div class="p-6">
                    <div id="beneficiariesList" class="space-y-3">
                        <!-- Beneficiaries will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Aid Releases -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="p-6 border-b">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-semibold">Aid Releases</h2>
                        <button onclick="showAidModal()" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded">
                            <i class="fas fa-plus mr-2"></i>Release Aid
                        </button>
                    </div>
                </div>
                <div class="p-6">
                    <div id="aidReleasesList" class="space-y-3">
                        <!-- Aid releases will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Enroll Beneficiary Modal -->
    <div id="beneficiaryModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-md max-h-screen overflow-y-auto">
            <h3 class="text-lg font-semibold mb-4">Enroll Beneficiary</h3>
            <form id="beneficiaryForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Resident</label>
                        <input type="text" id="beneficiaryResidentSearch" placeholder="Search resident..." 
                               class="w-full px-3 py-2 border rounded" onkeyup="searchBeneficiaryResident()">
                        <div id="beneficiaryResidentResults" class="mt-2 max-h-32 overflow-y-auto border rounded hidden"></div>
                        <input type="hidden" name="resident_id" id="selectedBeneficiaryId" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Program</label>
                        <select name="program" required class="w-full px-3 py-2 border rounded">
                            <option value="">Select Program</option>
                            <option value="Senior">Senior Citizens</option>
                            <option value="PWD">PWD</option>
                            <option value="SoloParent">Solo Parent</option>
                            <option value="4Ps">4Ps</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">ID Number</label>
                        <input type="text" name="id_no" class="w-full px-3 py-2 border rounded" 
                               placeholder="Program ID number">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideBeneficiaryModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Enroll</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Release Aid Modal -->
    <div id="aidModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-md max-h-screen overflow-y-auto">
            <h3 class="text-lg font-semibold mb-4">Release Aid</h3>
            <form id="aidForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Beneficiary</label>
                        <select name="beneficiary_id" required class="w-full px-3 py-2 border rounded" id="beneficiarySelect">
                            <option value="">Select Beneficiary</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Date</label>
                        <input type="date" name="date" required class="w-full px-3 py-2 border rounded" id="aidDate">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Amount</label>
                        <input type="number" name="amount" step="0.01" class="w-full px-3 py-2 border rounded" 
                               placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Purpose</label>
                        <textarea name="purpose" rows="3" class="w-full px-3 py-2 border rounded" 
                                  placeholder="Purpose of aid release..."></textarea>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideAidModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded">Release Aid</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showBeneficiaryModal() {
            document.getElementById('beneficiaryModal').classList.remove('hidden');
            document.getElementById('beneficiaryModal').classList.add('flex');
        }
        
        function hideBeneficiaryModal() {
            document.getElementById('beneficiaryModal').classList.add('hidden');
            document.getElementById('beneficiaryModal').classList.remove('flex');
        }
        
        function showAidModal() {
            loadBeneficiariesForAid();
            document.getElementById('aidDate').value = new Date().toISOString().split('T')[0];
            document.getElementById('aidModal').classList.remove('hidden');
            document.getElementById('aidModal').classList.add('flex');
        }
        
        function hideAidModal() {
            document.getElementById('aidModal').classList.add('hidden');
            document.getElementById('aidModal').classList.remove('flex');
        }
        
        function filterBeneficiaries() {
            const program = document.getElementById('programFilter').value;
            loadBeneficiaries(program);
        }
        
        function loadBeneficiaries(program = null) {
            let url = 'api/router.php?path=/social&type=beneficiaries';
            if (program) url += '&program=' + program;
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('beneficiariesList');
                    list.innerHTML = '';
                    
                    if (!data || data.length === 0) {
                        list.innerHTML = '<p class="text-gray-500 text-center py-4">No beneficiaries found</p>';
                        updateProgramCounts([]);
                        return;
                    }
                    
                    data.forEach(beneficiary => {
                        const div = document.createElement('div');
                        div.className = 'p-3 border rounded-lg';
                        div.innerHTML = `
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-medium">${beneficiary.resident_name || 'Unknown'}</h4>
                                    <p class="text-sm text-gray-600">${beneficiary.program || 'N/A'} - ${beneficiary.id_no || 'N/A'}</p>
                                    <p class="text-xs text-gray-500">${beneficiary.address_line || 'No address'}</p>
                                </div>
                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                    ${beneficiary.status || 'active'}
                                </span>
                            </div>
                        `;
                        list.appendChild(div);
                    });
                    updateProgramCounts(data);
                })
                .catch(error => {
                    console.error('Error loading beneficiaries:', error);
                    document.getElementById('beneficiariesList').innerHTML = '<p class="text-red-500 text-center py-4">Error loading beneficiaries</p>';
                    updateProgramCounts([]);
                });
        }
        
        function loadBeneficiariesForAid() {
            fetch('api/router.php?path=/social&type=beneficiaries')
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('beneficiarySelect');
                    select.innerHTML = '<option value="">Select Beneficiary</option>';
                    
                    if (!data || data.length === 0) {
                        const option = document.createElement('option');
                        option.value = '';
                        option.textContent = 'No beneficiaries available';
                        option.disabled = true;
                        select.appendChild(option);
                        return;
                    }
                    
                    data.forEach(beneficiary => {
                        const option = document.createElement('option');
                        option.value = beneficiary.id;
                        option.textContent = `${beneficiary.resident_name || 'Unknown'} (${beneficiary.program || 'N/A'})`;
                        select.appendChild(option);
                    });
                })
                .catch(error => {
                    console.error('Error loading beneficiaries for aid:', error);
                    const select = document.getElementById('beneficiarySelect');
                    select.innerHTML = '<option value="" disabled>Error loading beneficiaries</option>';
                });
        }
        
        function updateProgramCounts(beneficiaries) {
            const counts = {
                Senior: 0,
                PWD: 0,
                SoloParent: 0,
                '4Ps': 0
            };
            
            beneficiaries.forEach(b => {
                if (counts.hasOwnProperty(b.program)) {
                    counts[b.program]++;
                }
            });
            
            document.getElementById('seniorCount').textContent = counts.Senior;
            document.getElementById('pwdCount').textContent = counts.PWD;
            document.getElementById('soloParentCount').textContent = counts.SoloParent;
            document.getElementById('fourPsCount').textContent = counts['4Ps'];
        }
        
        function searchBeneficiaryResident() {
            const query = document.getElementById('beneficiaryResidentSearch').value;
            const results = document.getElementById('beneficiaryResidentResults');
            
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
                            div.onclick = () => selectBeneficiaryResident(resident);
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
        
        function selectBeneficiaryResident(resident) {
            document.getElementById('beneficiaryResidentSearch').value = `${resident.first_name} ${resident.last_name}`;
            document.getElementById('selectedBeneficiaryId').value = resident.id;
            document.getElementById('beneficiaryResidentResults').classList.add('hidden');
            document.getElementById('beneficiaryResidentResults').innerHTML = '';
        }
        
        // Hide results when clicking outside
        document.addEventListener('click', function(e) {
            const searchInput = document.getElementById('beneficiaryResidentSearch');
            const results = document.getElementById('beneficiaryResidentResults');
            
            if (searchInput && results && !searchInput.contains(e.target) && !results.contains(e.target)) {
                results.classList.add('hidden');
            }
        });
        
        // Form submissions
        document.getElementById('beneficiaryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            if (!data.resident_id) {
                alert('Please select a resident from the search results');
                return;
            }
            
            fetch('api/router.php?path=/social', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({...data, type: 'beneficiary'})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Beneficiary enrolled successfully!');
                    hideBeneficiaryModal();
                    loadBeneficiaries();
                    this.reset();
                    document.getElementById('selectedBeneficiaryId').value = '';
                } else {
                    alert('Error enrolling beneficiary: ' + (result.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Network error: ' + error.message);
            });
        });
        
        document.getElementById('aidForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/social', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({...data, type: 'aid_release'})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Aid released successfully!');
                    hideAidModal();
                    this.reset();
                    loadAidReleases();
                } else {
                    alert('Error releasing aid: ' + (result.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Network error: ' + error.message);
            });
        });
        
        // Load initial data
        loadBeneficiaries();
        
        function loadAidReleases() {
            fetch('api/router.php?path=/social&type=aid_releases')
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('aidReleasesList');
                    list.innerHTML = '';
                    
                    if (!data || data.length === 0) {
                        list.innerHTML = '<p class="text-gray-500 text-center py-4">No aid releases found</p>';
                        return;
                    }
                    
                    data.forEach(aid => {
                        const div = document.createElement('div');
                        div.className = 'p-3 border rounded-lg';
                        div.innerHTML = `
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-medium">${aid.resident_name || 'Unknown'}</h4>
                                    <p class="text-sm text-gray-600">${aid.program || 'N/A'} - ₱${parseFloat(aid.amount || 0).toFixed(2)}</p>
                                    <p class="text-xs text-gray-500">${aid.purpose || 'No purpose specified'}</p>
                                </div>
                                <span class="text-xs text-gray-500">${new Date(aid.date).toLocaleDateString()}</span>
                            </div>
                        `;
                        list.appendChild(div);
                    });
                })
                .catch(error => {
                    console.error('Error loading aid releases:', error);
                    document.getElementById('aidReleasesList').innerHTML = '<p class="text-red-500 text-center py-4">Error loading aid releases</p>';
                });
        }
        
        // Load aid releases on page load
        loadAidReleases();
    </script>
</body>
</html>