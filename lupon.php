<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';
require_once 'modules/Lupon.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$lupon = new Lupon($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupon Cases - Barangay Portal</title>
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
                <h1 class="text-xl font-bold">Lupong Tagapamayapa</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-8 px-4">
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-gavel text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="totalCases">0</h3>
                        <p class="text-gray-600">Total Cases</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-full">
                        <i class="fas fa-clock text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="pendingCases">0</h3>
                        <p class="text-gray-600">Pending Cases</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-full">
                        <i class="fas fa-handshake text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="settledCases">0</h3>
                        <p class="text-gray-600">Settled Cases</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-full">
                        <i class="fas fa-percentage text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="settlementRate">0%</h3>
                        <p class="text-gray-600">Settlement Rate</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Lupon Cases Table -->
            <div class="lg:col-span-2 bg-white rounded-lg shadow-md">
                <div class="p-6 border-b">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-semibold">Lupon Cases</h2>
                        <button onclick="showCaseModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                            <i class="fas fa-plus mr-2"></i>New Case
                        </button>
                    </div>
                    <div class="mt-4">
                        <select id="statusFilter" class="px-3 py-2 border rounded-md" onchange="filterCases()">
                            <option value="">All Cases</option>
                            <option value="filed">Filed</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="settled">Settled</option>
                            <option value="referred">Referred</option>
                            <option value="dismissed">Dismissed</option>
                        </select>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Case No</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Complainant</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Respondent</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="casesTable" class="divide-y divide-gray-200">
                            <!-- Cases will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Mediators Table -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="p-6 border-b">
                    <div class="flex justify-between items-center">
                        <h2 class="text-lg font-semibold">Lupon Mediators</h2>
                        <button onclick="showMediatorModal()" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-sm">
                            <i class="fas fa-user-plus mr-1"></i>Add
                        </button>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                            </tr>
                        </thead>
                        <tbody id="mediatorsTable" class="divide-y divide-gray-200">
                            <!-- Mediators will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- New Case Modal -->
    <div id="caseModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg max-h-screen overflow-y-auto">
            <h3 class="text-lg font-semibold mb-4">Create New Case</h3>
            <form id="caseForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Related Incident (Optional)</label>
                        <select name="incident_id" class="w-full px-3 py-2 border rounded" id="incidentSelect">
                            <option value="">Select Incident</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Complainant</label>
                        <input type="text" id="complainantSearch" placeholder="Search complainant..." 
                               class="w-full px-3 py-2 border rounded" onkeyup="searchComplainant()">
                        <div id="complainantResults" class="mt-2 max-h-32 overflow-y-auto border rounded hidden"></div>
                        <input type="hidden" name="complainant_resident_id" id="selectedComplainantId" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Respondent</label>
                        <input type="text" id="respondentSearch" placeholder="Search respondent..." 
                               class="w-full px-3 py-2 border rounded" onkeyup="searchRespondent()">
                        <div id="respondentResults" class="mt-2 max-h-32 overflow-y-auto border rounded hidden"></div>
                        <input type="hidden" name="respondent_resident_id" id="selectedRespondentId" required>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideCaseModal()" class="px-4 py-2 text-gray-600 border rounded hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded font-medium">
                        <i class="fas fa-plus mr-2"></i>Create Case
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Schedule Session Modal -->
    <div id="sessionModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-md max-h-screen overflow-y-auto">
            <h3 class="text-lg font-semibold mb-4">Schedule Mediation Session</h3>
            <form id="sessionForm">
                <input type="hidden" name="case_id" id="sessionCaseId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Schedule Date & Time</label>
                        <input type="datetime-local" name="schedule_at" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Venue</label>
                        <input type="text" name="venue" required class="w-full px-3 py-2 border rounded" 
                               placeholder="Mediation venue">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Mediator</label>
                        <select name="mediator_id" class="w-full px-3 py-2 border rounded" id="mediatorSelect">
                            <option value="">Select Mediator</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideSessionModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Schedule</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Case Details Modal -->
    <div id="caseDetailsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-2xl max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Case Details</h3>
                <button onclick="hideCaseDetailsModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="caseDetailsContent">
                <!-- Case details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Register Mediator Modal -->
    <div id="mediatorModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-md max-h-screen overflow-y-auto">
            <h3 class="text-lg font-semibold mb-4">Register New Mediator</h3>
            <form id="mediatorForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Full Name</label>
                        <input type="text" name="full_name" required class="w-full px-3 py-2 border rounded" 
                               placeholder="Enter full name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Email</label>
                        <input type="email" name="email" required class="w-full px-3 py-2 border rounded" 
                               placeholder="Enter email address">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Phone Number</label>
                        <input type="tel" name="phone" required class="w-full px-3 py-2 border rounded" 
                               placeholder="Enter phone number">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideMediatorModal()" class="px-4 py-2 text-gray-600 border rounded hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded font-medium">
                        <i class="fas fa-user-plus mr-2"></i>Register Mediator
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Case Modal -->
    <div id="editCaseModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Edit Case</h3>
                <button onclick="hideEditCaseModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="editCaseForm">
                <input type="hidden" name="case_id" id="editCaseId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select name="status" id="editCaseStatus" class="w-full px-3 py-2 border rounded">
                            <option value="filed">Filed</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="settled">Settled</option>
                            <option value="referred">Referred</option>
                            <option value="dismissed">Dismissed</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Complainant</label>
                        <input type="text" id="editComplainantSearch" placeholder="Search complainant..." 
                               class="w-full px-3 py-2 border rounded" onkeyup="searchEditComplainant()">
                        <div id="editComplainantResults" class="mt-2 max-h-32 overflow-y-auto border rounded hidden"></div>
                        <input type="hidden" name="complainant_resident_id" id="editSelectedComplainantId">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Respondent</label>
                        <input type="text" id="editRespondentSearch" placeholder="Search respondent..." 
                               class="w-full px-3 py-2 border rounded" onkeyup="searchEditRespondent()">
                        <div id="editRespondentResults" class="mt-2 max-h-32 overflow-y-auto border rounded hidden"></div>
                        <input type="hidden" name="respondent_resident_id" id="editSelectedRespondentId">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Notes</label>
                        <textarea name="notes" id="editCaseNotes" rows="3" 
                                  class="w-full px-3 py-2 border rounded" 
                                  placeholder="Case notes or updates..."></textarea>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideEditCaseModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Update Case</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showCaseModal() {
            loadIncidents();
            document.getElementById('caseModal').classList.remove('hidden');
            document.getElementById('caseModal').classList.add('flex');
        }
        
        function showMediatorModal() {
            document.getElementById('mediatorModal').classList.remove('hidden');
            document.getElementById('mediatorModal').classList.add('flex');
        }
        
        function hideMediatorModal() {
            document.getElementById('mediatorModal').classList.add('hidden');
            document.getElementById('mediatorModal').classList.remove('flex');
            document.getElementById('mediatorForm').reset();
        }
        
        function hideCaseModal() {
            document.getElementById('caseModal').classList.add('hidden');
            document.getElementById('caseModal').classList.remove('flex');
            document.getElementById('caseForm').reset();
            document.getElementById('selectedComplainantId').value = '';
            document.getElementById('selectedRespondentId').value = '';
            document.getElementById('complainantResults').classList.add('hidden');
            document.getElementById('respondentResults').classList.add('hidden');
        }
        
        function showSessionModal(caseId) {
            document.getElementById('sessionCaseId').value = caseId;
            loadMediators();
            document.getElementById('sessionModal').classList.remove('hidden');
            document.getElementById('sessionModal').classList.add('flex');
        }
        
        function hideSessionModal() {
            document.getElementById('sessionModal').classList.add('hidden');
            document.getElementById('sessionModal').classList.remove('flex');
            document.getElementById('sessionForm').reset();
        }
        
        function filterCases() {
            const status = document.getElementById('statusFilter').value;
            loadCases(status);
        }
        
        function loadCases(status = null) {
            let url = 'api/router.php?path=/lupon&type=cases';
            if (status) url += '&status=' + status;
            
            const tbody = document.getElementById('casesTable');
            tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">Loading cases...</td></tr>';
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    tbody.innerHTML = '';
                    
                    if (!data || data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">No cases found</td></tr>';
                        updateCaseStats([]);
                        return;
                    }
                    
                    data.forEach(case_ => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td class="px-4 py-3 font-mono text-sm">${case_.case_no}</td>
                            <td class="px-4 py-3 text-sm">${case_.complainant_name || 'N/A'}</td>
                            <td class="px-4 py-3 text-sm">${case_.respondent_name || 'N/A'}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    ${case_.status === 'settled' ? 'bg-green-100 text-green-800' : 
                                      case_.status === 'filed' ? 'bg-yellow-100 text-yellow-800' : 
                                      'bg-gray-100 text-gray-800'}">
                                    ${case_.status.charAt(0).toUpperCase() + case_.status.slice(1)}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <button onclick="viewCase('${case_.id}')" 
                                        class="text-green-600 hover:text-green-800 mr-1" 
                                        title="View">
                                    <i class="fas fa-eye text-xs"></i>
                                </button>
                                <button onclick="editCase('${case_.id}')" 
                                        class="text-blue-600 hover:text-blue-800 mr-1" 
                                        title="Edit">
                                    <i class="fas fa-edit text-xs"></i>
                                </button>
                                <button onclick="showSessionModal('${case_.id}')" 
                                        class="text-purple-600 hover:text-purple-800" 
                                        title="Schedule">
                                    <i class="fas fa-calendar-plus text-xs"></i>
                                </button>
                            </td>
                        `;
                        tbody.appendChild(tr);
                    });
                    
                    updateCaseStats(data);
                })
                .catch(error => {
                    console.error('Error loading cases:', error);
                    tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-4 text-center text-red-500">Error loading cases</td></tr>';
                    updateCaseStats([]);
                });
        }
        
        function loadIncidents() {
            fetch('api/router.php?path=/incidents')
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('incidentSelect');
                    select.innerHTML = '<option value="">Select Incident</option>';
                    
                    if (!data || data.length === 0) {
                        const option = document.createElement('option');
                        option.value = '';
                        option.textContent = 'No incidents available';
                        option.disabled = true;
                        select.appendChild(option);
                        return;
                    }
                    
                    data.forEach(incident => {
                        const option = document.createElement('option');
                        option.value = incident.id;
                        option.textContent = `${incident.type} - ${incident.location_text}`;
                        select.appendChild(option);
                    });
                })
                .catch(error => {
                    console.error('Error loading incidents:', error);
                    const select = document.getElementById('incidentSelect');
                    select.innerHTML = '<option value="" disabled>Error loading incidents</option>';
                });
        }
        
        function loadMediators() {
            const select = document.getElementById('mediatorSelect');
            select.innerHTML = '<option value="">Select Mediator</option>';
            
            fetch('api/router.php?path=/mediators')
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        data.forEach(mediator => {
                            const option = document.createElement('option');
                            option.value = mediator.id;
                            option.textContent = mediator.full_name;
                            select.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading mediators:', error);
                });
        }
        
        function updateCaseStats(cases) {
            const total = cases.length;
            const pending = cases.filter(c => c.status === 'filed' || c.status === 'scheduled').length;
            const settled = cases.filter(c => c.status === 'settled').length;
            const settlementRate = total > 0 ? Math.round((settled / total) * 100) : 0;
            
            document.getElementById('totalCases').textContent = total;
            document.getElementById('pendingCases').textContent = pending;
            document.getElementById('settledCases').textContent = settled;
            document.getElementById('settlementRate').textContent = settlementRate + '%';
        }
        
        function viewCase(caseId) {
            // Load case details
            fetch(`api/router.php?path=/lupon&type=cases`)
                .then(response => response.json())
                .then(data => {
                    const caseData = data.find(c => c.id === caseId);
                    if (caseData) {
                        displayCaseDetails(caseData);
                        showCaseDetailsModal();
                    }
                });
        }
        
        function displayCaseDetails(caseData) {
            const content = document.getElementById('caseDetailsContent');
            content.innerHTML = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Case Number</label>
                            <p class="mt-1 text-sm text-gray-900 font-mono">${caseData.case_no}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <span class="mt-1 px-2 py-1 text-xs rounded-full 
                                ${caseData.status === 'settled' ? 'bg-green-100 text-green-800' : 
                                  caseData.status === 'filed' ? 'bg-yellow-100 text-yellow-800' : 
                                  'bg-gray-100 text-gray-800'}">
                                ${caseData.status.charAt(0).toUpperCase() + caseData.status.slice(1)}
                            </span>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Complainant</label>
                            <p class="mt-1 text-sm text-gray-900">${caseData.complainant_name || 'N/A'}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Respondent</label>
                            <p class="mt-1 text-sm text-gray-900">${caseData.respondent_name || 'N/A'}</p>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Related Incident</label>
                        <p class="mt-1 text-sm text-gray-900">${caseData.incident_type || 'Direct Case'}</p>
                        ${caseData.incident_description ? `<p class="mt-1 text-sm text-gray-600">${caseData.incident_description}</p>` : ''}
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date Filed</label>
                        <p class="mt-1 text-sm text-gray-900">${new Date(caseData.created_at).toLocaleDateString()}</p>
                    </div>
                    
                    <div class="border-t pt-4">
                        <div class="flex justify-between items-center mb-3">
                            <h4 class="font-medium">Mediation Sessions</h4>
                            <button onclick="showSessionModal('${caseData.id}')" class="bg-blue-500 text-white px-3 py-1 rounded text-sm">
                                <i class="fas fa-plus mr-1"></i>Schedule Session
                            </button>
                        </div>
                        <div id="caseSessions-${caseData.id}" class="space-y-2">
                            <p class="text-sm text-gray-500">Loading sessions...</p>
                        </div>
                    </div>
                </div>
            `;
            
            // Load sessions for this case
            loadCaseSessions(caseData.id);
        }
        
        function loadCaseSessions(caseId) {
            fetch(`api/router.php?path=/lupon&type=sessions&case_id=${caseId}`)
                .then(response => response.json())
                .then(sessions => {
                    const container = document.getElementById(`caseSessions-${caseId}`);
                    if (!container) return;
                    
                    if (!sessions || sessions.length === 0) {
                        container.innerHTML = '<p class="text-sm text-gray-500">No sessions scheduled yet.</p>';
                        return;
                    }
                    
                    container.innerHTML = '';
                    sessions.forEach(session => {
                        const div = document.createElement('div');
                        div.className = 'p-3 border rounded-lg';
                        div.innerHTML = `
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="font-medium">${new Date(session.schedule_at).toLocaleString()}</p>
                                    <p class="text-sm text-gray-600">Venue: ${session.venue || 'TBD'}</p>
                                    <p class="text-sm text-gray-600">Mediator: ${session.mediator_name || 'TBD'}</p>
                                    ${session.outcome ? `<p class="text-sm font-medium text-${session.outcome === 'settled' ? 'green' : 'red'}-600">Outcome: ${session.outcome}</p>` : ''}
                                </div>
                                ${session.outcome ? `<span class="px-2 py-1 text-xs rounded-full bg-${session.outcome === 'settled' ? 'green' : 'red'}-100 text-${session.outcome === 'settled' ? 'green' : 'red'}-800">${session.outcome}</span>` : '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">Scheduled</span>'}
                            </div>
                            ${session.notes ? `<p class="mt-2 text-sm text-gray-700">${session.notes}</p>` : ''}
                        `;
                        container.appendChild(div);
                    });
                })
                .catch(error => {
                    console.error('Error loading sessions:', error);
                    const container = document.getElementById(`caseSessions-${caseId}`);
                    if (container) {
                        container.innerHTML = '<p class="text-sm text-red-500">Error loading sessions</p>';
                    }
                });
        }
        
        function showCaseDetailsModal() {
            document.getElementById('caseDetailsModal').classList.remove('hidden');
            document.getElementById('caseDetailsModal').classList.add('flex');
        }
        
        function hideCaseDetailsModal() {
            document.getElementById('caseDetailsModal').classList.add('hidden');
            document.getElementById('caseDetailsModal').classList.remove('flex');
        }
        
        function editCase(caseId) {
            // Load case data for editing
            fetch(`api/router.php?path=/lupon&type=cases`)
                .then(response => response.json())
                .then(data => {
                    const caseData = data.find(c => c.id === caseId);
                    if (caseData) {
                        populateEditForm(caseData);
                        showEditCaseModal();
                    }
                });
        }
        
        function populateEditForm(caseData) {
            document.getElementById('editCaseId').value = caseData.id;
            document.getElementById('editCaseStatus').value = caseData.status;
            document.getElementById('editComplainantSearch').value = caseData.complainant_name || '';
            document.getElementById('editSelectedComplainantId').value = caseData.complainant_resident_id || '';
            document.getElementById('editRespondentSearch').value = caseData.respondent_name || '';
            document.getElementById('editSelectedRespondentId').value = caseData.respondent_resident_id || '';
            document.getElementById('editCaseNotes').value = caseData.notes || '';
        }
        
        function showEditCaseModal() {
            document.getElementById('editCaseModal').classList.remove('hidden');
            document.getElementById('editCaseModal').classList.add('flex');
        }
        
        function hideEditCaseModal() {
            document.getElementById('editCaseModal').classList.add('hidden');
            document.getElementById('editCaseModal').classList.remove('flex');
            document.getElementById('editComplainantResults').classList.add('hidden');
            document.getElementById('editRespondentResults').classList.add('hidden');
        }
        
        function searchComplainant() {
            const query = document.getElementById('complainantSearch').value;
            const results = document.getElementById('complainantResults');
            
            if (query.length > 2) {
                fetch(`api/router.php?path=/residents&query=${query}`)
                    .then(response => response.json())
                    .then(data => {
                        results.innerHTML = '';
                        results.classList.remove('hidden');
                        
                        data.forEach(resident => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer border-b last:border-b-0';
                            div.innerHTML = `
                                <div class="font-medium">${resident.first_name} ${resident.last_name}</div>
                                <div class="text-sm text-gray-500">${resident.address || 'No address'}</div>
                            `;
                            div.onclick = () => selectComplainant(resident);
                            results.appendChild(div);
                        });
                    });
            } else {
                results.classList.add('hidden');
            }
        }
        
        function selectComplainant(resident) {
            document.getElementById('complainantSearch').value = `${resident.first_name} ${resident.last_name}`;
            document.getElementById('selectedComplainantId').value = resident.id;
            document.getElementById('complainantResults').classList.add('hidden');
        }
        
        function searchRespondent() {
            const query = document.getElementById('respondentSearch').value;
            const results = document.getElementById('respondentResults');
            
            if (query.length > 2) {
                fetch(`api/router.php?path=/residents&query=${query}`)
                    .then(response => response.json())
                    .then(data => {
                        results.innerHTML = '';
                        results.classList.remove('hidden');
                        
                        data.forEach(resident => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer border-b last:border-b-0';
                            div.innerHTML = `
                                <div class="font-medium">${resident.first_name} ${resident.last_name}</div>
                                <div class="text-sm text-gray-500">${resident.address || 'No address'}</div>
                            `;
                            div.onclick = () => selectRespondent(resident);
                            results.appendChild(div);
                        });
                    });
            } else {
                results.classList.add('hidden');
            }
        }
        
        function selectRespondent(resident) {
            document.getElementById('respondentSearch').value = `${resident.first_name} ${resident.last_name}`;
            document.getElementById('selectedRespondentId').value = resident.id;
            document.getElementById('respondentResults').classList.add('hidden');
        }
        
        function searchEditComplainant() {
            const query = document.getElementById('editComplainantSearch').value;
            const results = document.getElementById('editComplainantResults');
            
            if (query.length > 2) {
                fetch(`api/router.php?path=/residents&query=${query}`)
                    .then(response => response.json())
                    .then(data => {
                        results.innerHTML = '';
                        results.classList.remove('hidden');
                        
                        data.forEach(resident => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer border-b last:border-b-0';
                            div.innerHTML = `
                                <div class="font-medium">${resident.first_name} ${resident.last_name}</div>
                                <div class="text-sm text-gray-500">${resident.address || 'No address'}</div>
                            `;
                            div.onclick = () => selectEditComplainant(resident);
                            results.appendChild(div);
                        });
                    });
            } else {
                results.classList.add('hidden');
            }
        }
        
        function selectEditComplainant(resident) {
            document.getElementById('editComplainantSearch').value = `${resident.first_name} ${resident.last_name}`;
            document.getElementById('editSelectedComplainantId').value = resident.id;
            document.getElementById('editComplainantResults').classList.add('hidden');
        }
        
        function searchEditRespondent() {
            const query = document.getElementById('editRespondentSearch').value;
            const results = document.getElementById('editRespondentResults');
            
            if (query.length > 2) {
                fetch(`api/router.php?path=/residents&query=${query}`)
                    .then(response => response.json())
                    .then(data => {
                        results.innerHTML = '';
                        results.classList.remove('hidden');
                        
                        data.forEach(resident => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer border-b last:border-b-0';
                            div.innerHTML = `
                                <div class="font-medium">${resident.first_name} ${resident.last_name}</div>
                                <div class="text-sm text-gray-500">${resident.address || 'No address'}</div>
                            `;
                            div.onclick = () => selectEditRespondent(resident);
                            results.appendChild(div);
                        });
                    });
            } else {
                results.classList.add('hidden');
            }
        }
        
        function selectEditRespondent(resident) {
            document.getElementById('editRespondentSearch').value = `${resident.first_name} ${resident.last_name}`;
            document.getElementById('editSelectedRespondentId').value = resident.id;
            document.getElementById('editRespondentResults').classList.add('hidden');
        }
        
        // Hide search results when clicking outside
        document.addEventListener('click', function(e) {
            const searchInputs = ['complainantSearch', 'respondentSearch', 'editComplainantSearch', 'editRespondentSearch'];
            const resultDivs = ['complainantResults', 'respondentResults', 'editComplainantResults', 'editRespondentResults'];
            
            searchInputs.forEach((inputId, index) => {
                const input = document.getElementById(inputId);
                const results = document.getElementById(resultDivs[index]);
                
                if (input && results && !input.contains(e.target) && !results.contains(e.target)) {
                    results.classList.add('hidden');
                }
            });
        });
        
        // Form submissions
        document.getElementById('caseForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            if (!data.complainant_resident_id || !data.respondent_resident_id) {
                alert('Please select both complainant and respondent from the search results');
                return;
            }
            
            fetch('api/router.php?path=/lupon', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({...data, type: 'case'})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Case created successfully! Case No: ' + result.case_no);
                    hideCaseModal();
                    loadCases();
                    this.reset();
                    document.getElementById('selectedComplainantId').value = '';
                    document.getElementById('selectedRespondentId').value = '';
                } else {
                    alert('Error creating case: ' + (result.message || 'Unknown error'));
                }
            });
        });
        
        document.getElementById('editCaseForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/lupon', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({...data, type: 'case'})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Case updated successfully!');
                    hideEditCaseModal();
                    loadCases();
                } else {
                    alert('Error updating case: ' + (result.message || 'Unknown error'));
                }
            });
        });
        
        document.getElementById('sessionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            if (!data.case_id || !data.schedule_at || !data.venue) {
                alert('Please fill in all required fields');
                return;
            }
            
            fetch('api/router.php?path=/lupon', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({...data, type: 'session'})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Session scheduled successfully!');
                    hideSessionModal();
                    loadCaseSessions(data.case_id);
                } else {
                    alert('Error scheduling session: ' + (result.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error scheduling session');
            });
        });
        
        document.getElementById('mediatorForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/mediators', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Mediator registered successfully!');
                    hideMediatorModal();
                    loadMediatorsList(); // Refresh mediator list
                } else {
                    alert('Error registering mediator: ' + (result.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error registering mediator');
            });
        });
        
        function loadMediatorsList() {
            const tbody = document.getElementById('mediatorsTable');
            tbody.innerHTML = '<tr><td colspan="2" class="px-4 py-3 text-center text-gray-500 text-sm">Loading...</td></tr>';
            
            fetch('api/router.php?path=/mediators')
                .then(response => response.json())
                .then(data => {
                    tbody.innerHTML = '';
                    
                    if (!data || data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="2" class="px-4 py-3 text-center text-gray-500 text-sm">No mediators found</td></tr>';
                        return;
                    }
                    
                    data.forEach(mediator => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td class="px-4 py-3 text-sm">${mediator.full_name}</td>
                            <td class="px-4 py-3 text-sm">${mediator.phone}</td>
                        `;
                        tbody.appendChild(tr);
                    });
                })
                .catch(error => {
                    console.error('Error loading mediators:', error);
                    tbody.innerHTML = '<tr><td colspan="2" class="px-4 py-3 text-center text-red-500 text-sm">Error loading mediators</td></tr>';
                });
        }
        
        // Load cases and mediators on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadCases();
            loadMediatorsList();
        });
    </script>
</body>
</html>