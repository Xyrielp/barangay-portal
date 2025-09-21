<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';
require_once 'modules/Incident.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$incident = new Incident($db);

$incidents = $incident->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incidents - Barangay Portal</title>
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
                <h1 class="text-xl font-bold">Incident Management</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-8 px-4">
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-semibold">Incident Reports</h2>
                    <button onclick="showIncidentModal()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded">
                        <i class="fas fa-plus mr-2"></i>Report Incident
                    </button>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date/Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reporter</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($incidents as $i): ?>
                        <tr>
                            <td class="px-6 py-4"><?= date('M d, Y H:i', strtotime($i['date_time'])) ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">
                                    <?= htmlspecialchars($i['type']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4"><?= htmlspecialchars($i['location_text']) ?></td>
                            <td class="px-6 py-4">
                                <?= $i['first_name'] ? htmlspecialchars($i['first_name'] . ' ' . $i['last_name']) : 'Anonymous' ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?= $i['status'] === 'open' ? 'bg-yellow-100 text-yellow-800' : 
                                        ($i['status'] === 'closed' ? 'bg-green-100 text-green-800' : 
                                         'bg-blue-100 text-blue-800') ?>">
                                    <?= ucfirst($i['status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <button onclick="viewIncident('<?= $i['id'] ?>')" 
                                        class="text-green-600 hover:text-green-800 mr-2" 
                                        title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="editIncident('<?= $i['id'] ?>')" 
                                        class="text-blue-600 hover:text-blue-800" 
                                        title="Edit Incident">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- View Incident Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-2xl max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Incident Details</h3>
                <button onclick="hideViewModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="incidentDetailsContent">
                <!-- Incident details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Edit Incident Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Edit Incident</h3>
                <button onclick="hideEditModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="editIncidentForm">
                <input type="hidden" name="incident_id" id="editIncidentId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Incident Type</label>
                        <select name="type" id="editType" required class="w-full px-3 py-2 border rounded" onchange="toggleEditCustomType()">
                            <option value="Crime">Crime</option>
                            <option value="Dispute">Dispute</option>
                            <option value="Accident">Accident</option>
                            <option value="Disaster">Disaster</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div id="editCustomTypeDiv" class="hidden">
                        <label class="block text-sm font-medium mb-1">Specify Incident Type</label>
                        <input type="text" name="custom_type" id="editCustomType" class="w-full px-3 py-2 border rounded" placeholder="Please specify the incident type...">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select name="status" id="editStatus" class="w-full px-3 py-2 border rounded">
                            <option value="open">Open</option>
                            <option value="investigating">Investigating</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Date & Time</label>
                        <input type="datetime-local" name="date_time" id="editDateTime" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Location</label>
                        <input type="text" name="location_text" id="editLocation" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Description</label>
                        <textarea name="description" id="editDescription" rows="4" required class="w-full px-3 py-2 border rounded"></textarea>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideEditModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Update Incident</button>
                </div>
            </form>
        </div>
    </div>

    <!-- New Incident Modal -->
    <div id="incidentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Report New Incident</h3>
                <button onclick="hideIncidentModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="incidentForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Incident Type</label>
                        <select name="type" id="incidentType" required class="w-full px-3 py-2 border rounded" onchange="toggleCustomType()">
                            <option value="">Select Type</option>
                            <option value="Crime">Crime</option>
                            <option value="Dispute">Dispute</option>
                            <option value="Accident">Accident</option>
                            <option value="Disaster">Disaster</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div id="customTypeDiv" class="hidden">
                        <label class="block text-sm font-medium mb-1">Specify Incident Type</label>
                        <input type="text" name="custom_type" id="customType" class="w-full px-3 py-2 border rounded" placeholder="Please specify the incident type...">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Date & Time</label>
                        <input type="datetime-local" name="date_time" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Location</label>
                        <input type="text" name="location_text" required class="w-full px-3 py-2 border rounded" 
                               placeholder="Incident location...">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Description</label>
                        <textarea name="description" rows="4" required class="w-full px-3 py-2 border rounded" 
                                  placeholder="Detailed description of the incident..."></textarea>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideIncidentModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-red-500 text-white rounded">Report Incident</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showIncidentModal() {
            document.getElementById('incidentModal').classList.remove('hidden');
            document.getElementById('incidentModal').classList.add('flex');
        }
        
        function hideIncidentModal() {
            document.getElementById('incidentModal').classList.add('hidden');
            document.getElementById('incidentModal').classList.remove('flex');
            // Reset custom type field
            document.getElementById('customTypeDiv').classList.add('hidden');
            document.getElementById('customType').value = '';
        }
        
        function toggleCustomType() {
            const typeSelect = document.getElementById('incidentType');
            const customDiv = document.getElementById('customTypeDiv');
            const customInput = document.getElementById('customType');
            
            if (typeSelect.value === 'Other') {
                customDiv.classList.remove('hidden');
                customInput.required = true;
            } else {
                customDiv.classList.add('hidden');
                customInput.required = false;
                customInput.value = '';
            }
        }
        
        function toggleEditCustomType() {
            const typeSelect = document.getElementById('editType');
            const customDiv = document.getElementById('editCustomTypeDiv');
            const customInput = document.getElementById('editCustomType');
            
            if (typeSelect.value === 'Other') {
                customDiv.classList.remove('hidden');
                customInput.required = true;
            } else {
                customDiv.classList.add('hidden');
                customInput.required = false;
                customInput.value = '';
            }
        }
        
        function viewIncident(incidentId) {
            fetch(`api/router.php?path=/incidents&id=${incidentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        displayIncidentDetails(data[0]);
                        showViewModal();
                    }
                });
        }
        
        function displayIncidentDetails(incident) {
            const content = document.getElementById('incidentDetailsContent');
            content.innerHTML = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Incident Type</label>
                            <span class="mt-1 px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">
                                ${incident.type}
                            </span>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <span class="mt-1 px-2 py-1 text-xs rounded-full 
                                ${incident.status === 'open' ? 'bg-yellow-100 text-yellow-800' : 
                                  incident.status === 'closed' ? 'bg-green-100 text-green-800' : 
                                  'bg-blue-100 text-blue-800'}">
                                ${incident.status.charAt(0).toUpperCase() + incident.status.slice(1)}
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date & Time</label>
                            <p class="mt-1 text-sm text-gray-900">${new Date(incident.date_time).toLocaleString()}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Reporter</label>
                            <p class="mt-1 text-sm text-gray-900">${incident.first_name ? incident.first_name + ' ' + incident.last_name : 'Anonymous'}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Location</label>
                        <p class="mt-1 text-sm text-gray-900">${incident.location_text}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description</label>
                        <p class="mt-1 text-sm text-gray-900">${incident.description}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Reported On</label>
                        <p class="mt-1 text-sm text-gray-900">${new Date(incident.created_at).toLocaleDateString()}</p>
                    </div>
                </div>
            `;
        }
        
        function showViewModal() {
            document.getElementById('viewModal').classList.remove('hidden');
            document.getElementById('viewModal').classList.add('flex');
        }
        
        function hideViewModal() {
            document.getElementById('viewModal').classList.add('hidden');
            document.getElementById('viewModal').classList.remove('flex');
        }
        
        function editIncident(incidentId) {
            fetch(`api/router.php?path=/incidents&id=${incidentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        populateEditForm(data[0]);
                        showEditModal();
                    }
                });
        }
        
        function populateEditForm(incident) {
            document.getElementById('editIncidentId').value = incident.id;
            document.getElementById('editType').value = incident.type;
            document.getElementById('editStatus').value = incident.status;
            document.getElementById('editDateTime').value = incident.date_time.slice(0, 16);
            document.getElementById('editLocation').value = incident.location_text;
            document.getElementById('editDescription').value = incident.description;
        }
        
        function showEditModal() {
            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
        }
        
        function hideEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }
        
        // Form submissions
        document.getElementById('incidentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/incidents', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Incident reported successfully!');
                    hideIncidentModal();
                    location.reload();
                } else {
                    alert('Error reporting incident');
                }
            });
        });
        
        document.getElementById('editIncidentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/incidents', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Incident updated successfully!');
                    hideEditModal();
                    location.reload();
                } else {
                    alert('Error updating incident');
                }
            });
        });
    </script>
</body>
</html>