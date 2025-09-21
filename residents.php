<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';
require_once 'modules/Resident.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$resident = new Resident($db);

$residents = $resident->getAll();

// Get the first barangay ID for new residents, create one if none exists
$stmt = $db->query("SELECT id FROM barangays LIMIT 1");
$barangay = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$barangay) {
    // Create a default barangay if none exists
    $stmt = $db->prepare("INSERT INTO barangays (id, name, city_municipality, province, region) VALUES (?, 'Default Barangay', 'Default City', 'Default Province', 'NCR')");
    $barangay_id = '550e8400-e29b-41d4-a716-446655440000';
    $stmt->execute([$barangay_id]);
} else {
    $barangay_id = $barangay['id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Residents - Barangay Portal</title>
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
                <h1 class="text-xl font-bold">Residents Management</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-8 px-4">
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-semibold">Resident Records</h2>
                    <button onclick="showAddModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                        <i class="fas fa-plus mr-2"></i>Add Resident
                    </button>
                </div>
                <div class="mt-4">
                    <input type="text" id="searchInput" placeholder="Search residents..." 
                           class="w-full px-3 py-2 border rounded-md" onkeyup="searchResidents()">
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Age</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sex</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Address</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mobile</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="residentsTable" class="divide-y divide-gray-200">
                        <?php foreach ($residents as $r): ?>
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-medium"><?= htmlspecialchars($r['first_name'] . ' ' . ($r['middle_name'] ? $r['middle_name'] . ' ' : '') . $r['last_name'] . ($r['suffix'] ? ' ' . $r['suffix'] : '')) ?></div>
                                <div class="text-sm text-gray-500"><?= htmlspecialchars($r['qr_code']) ?></div>
                            </td>
                            <td class="px-6 py-4"><?= date_diff(date_create($r['birthdate']), date_create('today'))->y ?></td>
                            <td class="px-6 py-4"><?= htmlspecialchars($r['sex']) ?></td>
                            <td class="px-6 py-4"><?= htmlspecialchars($r['address'] ?? $r['address_line'] ?? 'N/A') ?></td>
                            <td class="px-6 py-4"><?= htmlspecialchars($r['mobile'] ?? 'N/A') ?></td>
                            <td class="px-6 py-4">
                                <button onclick="viewResident('<?= $r['id'] ?>')" 
                                        class="text-green-600 hover:text-green-800 mr-2" 
                                        title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="editResident('<?= $r['id'] ?>')" 
                                        class="text-blue-600 hover:text-blue-800" 
                                        title="Edit Resident">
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

    <!-- View Resident Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white p-6 rounded-lg w-full max-w-2xl max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Resident Details</h3>
                <button onclick="hideViewModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="residentDetailsContent">
                <!-- Resident details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Edit Resident Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white p-6 rounded-lg w-full max-w-2xl max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Edit Resident</h3>
                <button onclick="hideEditModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="editResidentForm">
                <input type="hidden" name="resident_id" id="editResidentId">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">First Name *</label>
                        <input type="text" name="first_name" id="editFirstName" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Middle Name</label>
                        <input type="text" name="middle_name" id="editMiddleName" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Last Name *</label>
                        <input type="text" name="last_name" id="editLastName" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Suffix</label>
                        <input type="text" name="suffix" id="editSuffix" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Sex *</label>
                        <select name="sex" id="editSex" required class="w-full px-3 py-2 border rounded">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Birthdate *</label>
                        <input type="date" name="birthdate" id="editBirthdate" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Civil Status</label>
                        <select name="civil_status" id="editCivilStatus" class="w-full px-3 py-2 border rounded">
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Widowed">Widowed</option>
                            <option value="Separated">Separated</option>
                            <option value="Divorced">Divorced</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Mobile Number</label>
                        <input type="tel" name="mobile" id="editMobile" class="w-full px-3 py-2 border rounded">
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium mb-1">Address</label>
                    <textarea name="address" id="editAddress" rows="2" class="w-full px-3 py-2 border rounded"></textarea>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideEditModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Update Resident</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Resident Modal -->
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-2 sm:p-4">
        <div class="bg-white p-4 sm:p-6 rounded-lg w-full max-w-sm sm:max-w-2xl max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Add New Resident</h3>
                <button onclick="hideAddModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="addResidentForm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">First Name *</label>
                        <input type="text" name="first_name" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Middle Name</label>
                        <input type="text" name="middle_name" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Last Name *</label>
                        <input type="text" name="last_name" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Suffix</label>
                        <input type="text" name="suffix" placeholder="Jr., Sr., III, etc." class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Sex *</label>
                        <select name="sex" required class="w-full px-3 py-2 border rounded">
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Birthdate *</label>
                        <input type="date" name="birthdate" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Civil Status</label>
                        <select name="civil_status" class="w-full px-3 py-2 border rounded">
                            <option value="">Select</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Widowed">Widowed</option>
                            <option value="Separated">Separated</option>
                            <option value="Divorced">Divorced</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Education</label>
                        <select name="education" class="w-full px-3 py-2 border rounded">
                            <option value="">Select</option>
                            <option value="Elementary">Elementary</option>
                            <option value="High School">High School</option>
                            <option value="College">College</option>
                            <option value="Vocational">Vocational</option>
                            <option value="Graduate">Graduate</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Occupation</label>
                        <input type="text" name="occupation" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Mobile Number</label>
                        <input type="tel" name="mobile" placeholder="09XXXXXXXXX" pattern="[0-9]*" inputmode="numeric" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Email Address</label>
                        <input type="email" name="email" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">National ID Number</label>
                        <input type="text" name="national_id_no" class="w-full px-3 py-2 border rounded">
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium mb-1">Address</label>
                    <textarea name="address" rows="2" placeholder="Complete address..." class="w-full px-3 py-2 border rounded"></textarea>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideAddModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Save Resident</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
            document.getElementById('addModal').classList.add('flex');
        }
        
        function hideAddModal() {
            document.getElementById('addModal').classList.add('hidden');
            document.getElementById('addModal').classList.remove('flex');
        }
        
        function viewResident(residentId) {
            fetch(`api/router.php?path=/residents&id=${residentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        displayResidentDetails(data[0]);
                        showViewModal();
                    }
                });
        }
        
        function displayResidentDetails(resident) {
            const age = new Date().getFullYear() - new Date(resident.birthdate).getFullYear();
            const content = document.getElementById('residentDetailsContent');
            content.innerHTML = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Full Name</label>
                            <p class="mt-1 text-sm text-gray-900">${resident.first_name} ${resident.middle_name || ''} ${resident.last_name} ${resident.suffix || ''}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">QR Code</label>
                            <p class="mt-1 text-sm text-gray-900 font-mono">${resident.qr_code}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Age</label>
                            <p class="mt-1 text-sm text-gray-900">${age} years old</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Sex</label>
                            <p class="mt-1 text-sm text-gray-900">${resident.sex}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Civil Status</label>
                            <p class="mt-1 text-sm text-gray-900">${resident.civil_status || 'N/A'}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Address</label>
                        <p class="mt-1 text-sm text-gray-900">${resident.address || 'N/A'}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Mobile</label>
                            <p class="mt-1 text-sm text-gray-900">${resident.mobile || 'N/A'}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Email</label>
                            <p class="mt-1 text-sm text-gray-900">${resident.email || 'N/A'}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Occupation</label>
                            <p class="mt-1 text-sm text-gray-900">${resident.occupation || 'N/A'}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Education</label>
                            <p class="mt-1 text-sm text-gray-900">${resident.education || 'N/A'}</p>
                        </div>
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
        
        function editResident(residentId) {
            fetch(`api/router.php?path=/residents&id=${residentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        populateEditForm(data[0]);
                        showEditModal();
                    }
                });
        }
        
        function populateEditForm(resident) {
            document.getElementById('editResidentId').value = resident.id;
            document.getElementById('editFirstName').value = resident.first_name;
            document.getElementById('editMiddleName').value = resident.middle_name || '';
            document.getElementById('editLastName').value = resident.last_name;
            document.getElementById('editSuffix').value = resident.suffix || '';
            document.getElementById('editSex').value = resident.sex;
            document.getElementById('editBirthdate').value = resident.birthdate;
            document.getElementById('editCivilStatus').value = resident.civil_status || '';
            document.getElementById('editMobile').value = resident.mobile || '';
            document.getElementById('editAddress').value = resident.address || '';
        }
        
        function showEditModal() {
            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
        }
        
        function hideEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }
        
        function searchResidents() {
            const query = document.getElementById('searchInput').value;
            const tbody = document.getElementById('residentsTable');
            
            if (query.length > 2) {
                fetch(`api/router.php?path=/residents&query=${query}`)
                    .then(response => response.json())
                    .then(data => {
                        updateTable(data);
                    });
            } else if (query.length === 0) {
                // Reload all residents when search is cleared
                location.reload();
            }
        }
        
        function updateTable(residents) {
            const tbody = document.getElementById('residentsTable');
            tbody.innerHTML = '';
            
            if (residents.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-4 text-center text-gray-500">No residents found</td></tr>';
                return;
            }
            
            residents.forEach(r => {
                const age = new Date().getFullYear() - new Date(r.birthdate).getFullYear();
                const fullName = `${r.first_name} ${r.middle_name ? r.middle_name + ' ' : ''}${r.last_name}${r.suffix ? ' ' + r.suffix : ''}`;
                
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="px-6 py-4">
                        <div class="font-medium">${fullName}</div>
                        <div class="text-sm text-gray-500">${r.qr_code}</div>
                    </td>
                    <td class="px-6 py-4">${age}</td>
                    <td class="px-6 py-4">${r.sex}</td>
                    <td class="px-6 py-4">${r.address || r.address_line || 'N/A'}</td>
                    <td class="px-6 py-4">${r.mobile || 'N/A'}</td>
                    <td class="px-6 py-4">
                        <button onclick="viewResident('${r.id}')" 
                                class="text-green-600 hover:text-green-800 mr-2" 
                                title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button onclick="editResident('${r.id}')" 
                                class="text-blue-600 hover:text-blue-800" 
                                title="Edit Resident">
                            <i class="fas fa-edit"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }
        
        document.getElementById('addResidentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            data.barangay_id = '<?= $barangay_id ?>';
            
            if (!data.barangay_id) {
                alert('Error: No barangay configured. Please contact administrator.');
                return;
            }
            
            fetch('api/router.php?path=/residents', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Resident added successfully!');
                    location.reload();
                } else {
                    alert('Error adding resident: ' + (result.error || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Network error: ' + error.message);
            });
        });
        
        document.getElementById('editResidentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/residents', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Resident updated successfully!');
                    location.reload();
                } else {
                    alert('Error updating resident: ' + (result.error || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Network error: ' + error.message);
            });
        });
    </script>
</body>
</html>