<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';
require_once 'modules/Clearance.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$clearance = new Clearance($db);

$clearances = $clearance->getAll();

// Get certificate types
$stmt = $db->prepare("SELECT * FROM certificate_types WHERE is_active = 1");
$stmt->execute();
$certificate_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clearances - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            .print-content { 
                font-family: 'Times New Roman', serif;
                font-size: 14px;
                line-height: 1.6;
                color: black;
                background: white;
                padding: 40px;
                margin: 0;
            }
            body { margin: 0; }
            #printModal { 
                position: static !important;
                background: white !important;
                box-shadow: none !important;
            }
            #printModal .bg-white { 
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: none !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex flex-col sm:flex-row justify-between items-center">
            <div class="flex items-center space-x-2 sm:space-x-4 mb-2 sm:mb-0">
                <a href="index.php" class="hover:text-blue-200">
                    <i class="fas fa-home text-lg sm:text-xl"></i>
                </a>
                <h1 class="text-lg sm:text-xl font-bold">Clearance Management</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded text-sm">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-4 sm:mt-8 px-2 sm:px-4">
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-4 sm:p-6 border-b">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-2 sm:space-y-0">
                    <h2 class="text-lg sm:text-xl font-semibold">Clearance Requests</h2>
                    <button onclick="showRequestModal()" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded text-sm w-full sm:w-auto">
                        <i class="fas fa-plus mr-2"></i>New Request
                    </button>
                </div>
                <div class="mt-4">
                    <select id="statusFilter" class="px-3 py-2 border rounded-md" onchange="filterByStatus()">
                        <option value="">All Requests</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="released">Released</option>
                    </select>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-2 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tracking No</th>
                            <th class="px-2 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden sm:table-cell">Resident</th>
                            <th class="px-2 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Certificate</th>
                            <th class="px-2 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-2 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden lg:table-cell">Fee</th>
                            <th class="px-2 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden sm:table-cell">Date</th>
                            <th class="px-2 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($clearances as $c): ?>
                        <tr>
                            <td class="px-2 sm:px-6 py-4">
                                <div class="font-mono text-xs sm:text-sm"><?= htmlspecialchars($c['tracking_no']) ?></div>
                                <div class="text-xs text-gray-500 sm:hidden"><?= htmlspecialchars($c['resident_name']) ?></div>
                                <div class="text-xs text-gray-500 md:hidden"><?= htmlspecialchars($c['certificate_name']) ?></div>
                            </td>
                            <td class="px-2 sm:px-6 py-4 hidden sm:table-cell"><?= htmlspecialchars($c['resident_name']) ?></td>
                            <td class="px-2 sm:px-6 py-4 hidden md:table-cell"><?= htmlspecialchars($c['certificate_name']) ?></td>
                            <td class="px-2 sm:px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?= $c['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                        ($c['status'] === 'approved' ? 'bg-green-100 text-green-800' : 
                                         'bg-gray-100 text-gray-800') ?>">
                                    <?= ucfirst($c['status']) ?>
                                </span>
                            </td>
                            <td class="px-2 sm:px-6 py-4 hidden lg:table-cell text-sm">₱<?= number_format($c['fee_amount'], 2) ?></td>
                            <td class="px-2 sm:px-6 py-4 hidden sm:table-cell text-sm"><?= date('M d, Y', strtotime($c['requested_at'])) ?></td>
                            <td class="px-2 sm:px-6 py-4">
                                <div class="flex space-x-1">
                                    <?php if ($c['status'] === 'pending'): ?>
                                    <button onclick="approveRequest('<?= $c['id'] ?>')" 
                                            class="text-green-600 hover:text-green-800 p-1" title="Approve">
                                        <i class="fas fa-check text-sm"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button onclick="viewClearance('<?= $c['id'] ?>')" 
                                            class="text-green-600 hover:text-green-800 p-1" 
                                            title="View Details">
                                        <i class="fas fa-eye text-sm"></i>
                                    </button>
                                    <?php if ($c['status'] === 'approved'): ?>
                                    <button onclick="printClearance('<?= $c['id'] ?>')" 
                                            class="text-blue-600 hover:text-blue-800 p-1" 
                                            title="Print Certificate">
                                        <i class="fas fa-print text-sm"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- View Clearance Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Clearance Details</h3>
                <button onclick="hideViewModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="clearanceDetailsContent">
                <!-- Clearance details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Print Modal -->
    <div id="printModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-8 rounded-lg w-full max-w-4xl max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4 no-print">
                <h3 class="text-lg font-semibold">Print Certificate</h3>
                <div class="space-x-2">
                    <button onclick="window.print()" class="bg-blue-500 text-white px-4 py-2 rounded">
                        <i class="fas fa-print mr-2"></i>Print
                    </button>
                    <button onclick="hidePrintModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div id="printContent" class="print-content">
                <!-- Print content will be loaded here -->
            </div>
        </div>
    </div>

    <!-- New Request Modal -->
    <div id="requestModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">New Clearance Request</h3>
                <button onclick="hideRequestModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="requestForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Resident</label>
                        <input type="text" id="residentSearch" placeholder="Search resident..." 
                               class="w-full px-3 py-2 border rounded" onkeyup="searchResident()">
                        <div id="residentResults" class="mt-2 max-h-32 overflow-y-auto border rounded hidden"></div>
                        <input type="hidden" name="resident_id" id="selectedResidentId" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Certificate Type</label>
                        <select name="certificate_type_id" required class="w-full px-3 py-2 border rounded">
                            <option value="">Select Certificate</option>
                            <?php foreach ($certificate_types as $ct): ?>
                            <option value="<?= $ct['id'] ?>"><?= htmlspecialchars($ct['name']) ?> - ₱<?= number_format($ct['fee_amount'], 2) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Purpose</label>
                        <textarea name="purpose" rows="3" class="w-full px-3 py-2 border rounded" 
                                  placeholder="Purpose of the certificate..."></textarea>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideRequestModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded">Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showRequestModal() {
            document.getElementById('requestModal').classList.remove('hidden');
            document.getElementById('requestModal').classList.add('flex');
        }
        
        function hideRequestModal() {
            document.getElementById('requestModal').classList.add('hidden');
            document.getElementById('requestModal').classList.remove('flex');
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
        
        function viewClearance(clearanceId) {
            // Find clearance from the current data or fetch from API
            const clearanceData = <?= json_encode($clearances) ?>;
            const clearance = clearanceData.find(c => c.id === clearanceId);
            
            if (clearance) {
                displayClearanceDetails(clearance);
                showViewModal();
            }
        }
        
        function displayClearanceDetails(clearance) {
            const content = document.getElementById('clearanceDetailsContent');
            content.innerHTML = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Tracking Number</label>
                            <p class="mt-1 text-sm text-gray-900 font-mono">${clearance.tracking_no}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <span class="mt-1 px-2 py-1 text-xs rounded-full 
                                ${clearance.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                  clearance.status === 'approved' ? 'bg-green-100 text-green-800' : 
                                  'bg-gray-100 text-gray-800'}">
                                ${clearance.status.charAt(0).toUpperCase() + clearance.status.slice(1)}
                            </span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Resident</label>
                        <p class="mt-1 text-sm text-gray-900">${clearance.resident_name}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Certificate Type</label>
                        <p class="mt-1 text-sm text-gray-900">${clearance.certificate_name}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Purpose</label>
                        <p class="mt-1 text-sm text-gray-900">${clearance.purpose || 'N/A'}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fee Amount</label>
                            <p class="mt-1 text-sm text-gray-900">₱${parseFloat(clearance.fee_amount).toFixed(2)}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date Requested</label>
                            <p class="mt-1 text-sm text-gray-900">${new Date(clearance.requested_at).toLocaleDateString()}</p>
                        </div>
                    </div>
                    ${clearance.status === 'approved' ? `
                        <div class="mt-6 pt-4 border-t">
                            <button onclick="printClearance('${clearance.id}')" class="bg-blue-500 text-white px-4 py-2 rounded">
                                <i class="fas fa-print mr-2"></i>Print Certificate
                            </button>
                        </div>
                    ` : ''}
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
        
        function printClearance(clearanceId) {
            const clearanceData = <?= json_encode($clearances) ?>;
            const clearance = clearanceData.find(c => c.id === clearanceId);
            
            if (clearance && clearance.status === 'approved') {
                generatePrintContent(clearance);
                showPrintModal();
            } else {
                alert('Certificate can only be printed for approved clearances.');
            }
        }
        
        function generatePrintContent(clearance) {
            const today = new Date().toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            
            const content = document.getElementById('printContent');
            content.innerHTML = `
                <div class="text-center mb-8">
                    <h1 class="text-2xl font-bold mb-2">BARANGAY CLEARANCE</h1>
                    <h2 class="text-lg font-semibold">BARANGAY [BARANGAY NAME]</h2>
                    <p class="text-sm">[City/Municipality], [Province]</p>
                </div>
                
                <div class="mb-6">
                    <p class="text-sm mb-4">TO WHOM IT MAY CONCERN:</p>
                    
                    <p class="mb-4 leading-relaxed">
                        This is to certify that <strong>${clearance.resident_name}</strong>, 
                        is a bonafide resident of this barangay and is known to be of good moral character 
                        and law-abiding citizen in the community.
                    </p>
                    
                    <p class="mb-4 leading-relaxed">
                        This certification is issued upon the request of the above-named person 
                        for <strong>${clearance.purpose || 'whatever legal purpose it may serve'}</strong>.
                    </p>
                    
                    <p class="mb-6 leading-relaxed">
                        Issued this <strong>${today}</strong> at Barangay [Barangay Name], 
                        [City/Municipality], [Province].
                    </p>
                </div>
                
                <div class="flex justify-between mt-12">
                    <div class="text-center">
                        <div class="border-b border-black w-48 mb-2"></div>
                        <p class="text-sm font-semibold">BARANGAY CAPTAIN</p>
                    </div>
                    
                    <div class="text-center">
                        <div class="border-b border-black w-48 mb-2"></div>
                        <p class="text-sm font-semibold">BARANGAY SECRETARY</p>
                    </div>
                </div>
                
                <div class="mt-8 text-xs text-gray-600">
                    <p>Tracking No: ${clearance.tracking_no}</p>
                    <p>Fee Paid: ₱${parseFloat(clearance.fee_amount).toFixed(2)}</p>
                </div>
            `;
        }
        
        function showPrintModal() {
            document.getElementById('printModal').classList.remove('hidden');
            document.getElementById('printModal').classList.add('flex');
        }
        
        function hidePrintModal() {
            document.getElementById('printModal').classList.add('hidden');
            document.getElementById('printModal').classList.remove('flex');
        }
        
        function approveRequest(id) {
            if (confirm('Are you sure you want to approve this clearance request?')) {
                // Show loading state
                const button = event.target.closest('button');
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                button.disabled = true;
                
                fetch('api/router.php?path=/clearances', {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({clearance_id: id, status: 'approved'})
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        // Update the row status immediately
                        const row = button.closest('tr');
                        const statusCell = row.querySelector('td:nth-child(4) span');
                        statusCell.className = 'px-2 py-1 text-xs rounded-full bg-green-100 text-green-800';
                        statusCell.textContent = 'Approved';
                        
                        // Remove approve button and add print button
                        const actionsCell = row.querySelector('td:last-child');
                        button.remove();
                        
                        // Add print button
                        const printBtn = document.createElement('button');
                        printBtn.onclick = () => printClearance(id);
                        printBtn.className = 'text-blue-600 hover:text-blue-800 ml-2';
                        printBtn.title = 'Print Certificate';
                        printBtn.innerHTML = '<i class="fas fa-print"></i>';
                        actionsCell.appendChild(printBtn);
                        
                        alert('Clearance request approved successfully!');
                    } else {
                        alert('Error approving request: ' + (result.message || 'Unknown error'));
                        button.innerHTML = originalHTML;
                        button.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Network error occurred while approving request');
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                });
            }
        }
        
        document.getElementById('requestForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            if (!data.resident_id) {
                alert('Please select a resident from the search results');
                return;
            }
            
            fetch('api/router.php?path=/clearances', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert(`Request submitted! Tracking Number: ${result.tracking_no}`);
                    location.reload();
                } else {
                    alert('Error submitting request');
                }
            });
        });
        
        function filterByStatus() {
            const status = document.getElementById('statusFilter').value;
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                if (status === '') {
                    row.style.display = '';
                } else {
                    const statusCell = row.querySelector('td:nth-child(4) span');
                    const rowStatus = statusCell.textContent.toLowerCase();
                    row.style.display = rowStatus === status ? '' : 'none';
                }
            });
        }
        
        document.getElementById('editClearanceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/clearances', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Clearance status updated successfully!');
                    hideEditModal();
                    location.reload();
                } else {
                    alert('Error updating clearance status');
                }
            });
        });
    </script>
</body>
</html>