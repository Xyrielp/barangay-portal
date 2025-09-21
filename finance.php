<?php
require_once 'includes/Auth.php';
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Management - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex flex-col sm:flex-row justify-between items-center">
            <div class="flex items-center space-x-2 sm:space-x-4 mb-2 sm:mb-0">
                <a href="index.php" class="hover:text-blue-200">
                    <i class="fas fa-home text-lg sm:text-xl"></i>
                </a>
                <h1 class="text-lg sm:text-xl font-bold">Finance Management</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded text-sm">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-4 sm:mt-8 px-2 sm:px-4">
        <!-- Budget Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6 mb-4 sm:mb-8">
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-2 sm:p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-piggy-bank text-blue-600 text-lg sm:text-xl"></i>
                    </div>
                    <div class="ml-3 sm:ml-4">
                        <h3 class="text-lg sm:text-2xl font-bold" id="totalBudget">₱0</h3>
                        <p class="text-gray-600 text-sm sm:text-base">Total Budget</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-full">
                        <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="totalDisbursed">₱0</h3>
                        <p class="text-gray-600">Total Disbursed</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-full">
                        <i class="fas fa-wallet text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-2xl font-bold" id="remainingBudget">₱0</h3>
                        <p class="text-gray-600">Remaining</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-6">
            <!-- Collections -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="p-4 sm:p-6 border-b">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-2 sm:space-y-0">
                        <h2 class="text-lg sm:text-xl font-semibold">Collections</h2>
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2 w-full sm:w-auto">
                            <input type="date" id="collectionDateFrom" class="px-2 py-1 border rounded text-xs sm:text-sm w-full sm:w-auto">
                            <input type="date" id="collectionDateTo" class="px-2 py-1 border rounded text-xs sm:text-sm w-full sm:w-auto">
                            <button onclick="filterCollections()" class="bg-blue-500 text-white px-3 py-1 rounded text-xs sm:text-sm">
                                Filter
                            </button>
                        </div>
                    </div>
                </div>
                <div class="p-4 sm:p-6">
                    <div id="collectionsList" class="space-y-3 max-h-64 sm:max-h-96 overflow-y-auto">
                        <!-- Collections will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Disbursements -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="p-6 border-b">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-semibold">Disbursements</h2>
                        <button onclick="showDisbursementModal()" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded">
                            <i class="fas fa-plus mr-2"></i>New Disbursement
                        </button>
                    </div>
                </div>
                <div class="p-6">
                    <div id="disbursementsList" class="space-y-3 max-h-96 overflow-y-auto">
                        <!-- Disbursements will be loaded here -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Budget Chart -->
        <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Budget vs Disbursement by Source</h3>
                <button onclick="showBudgetModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                    <i class="fas fa-plus mr-2"></i>New Budget
                </button>
            </div>
            <canvas id="budgetChart" width="400" height="200"></canvas>
        </div>
    </div>

    <!-- New Disbursement Modal -->
    <div id="disbursementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-2 sm:p-4">
        <div class="bg-white p-4 sm:p-6 rounded-lg w-full max-w-sm sm:max-w-lg max-h-screen overflow-y-auto">
            <h3 class="text-lg font-semibold mb-4">New Disbursement</h3>
            <form id="disbursementForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Project</label>
                        <select name="project_id" required class="w-full px-3 py-2 border rounded" id="projectSelect">
                            <option value="">Select Project</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Date</label>
                        <input type="date" name="date" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Payee</label>
                        <input type="text" name="payee" required class="w-full px-3 py-2 border rounded" 
                               placeholder="Payee name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Amount</label>
                        <input type="number" name="amount" step="0.01" required class="w-full px-3 py-2 border rounded" 
                               placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Mode of Payment</label>
                        <select name="mop" class="w-full px-3 py-2 border rounded">
                            <option value="cash">Cash</option>
                            <option value="transfer">Bank Transfer</option>
                            <option value="check">Check</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">DV No.</label>
                            <input type="text" name="dv_no" class="w-full px-3 py-2 border rounded">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">ORS No.</label>
                            <input type="text" name="ors_no" class="w-full px-3 py-2 border rounded">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Particulars</label>
                        <textarea name="particulars" rows="3" class="w-full px-3 py-2 border rounded" 
                                  placeholder="Description of disbursement..."></textarea>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideDisbursementModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded">Record Disbursement</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Budget Modal -->
    <div id="budgetModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center">
        <div class="bg-white p-6 rounded-lg w-full max-w-md">
            <h3 class="text-lg font-semibold mb-4">Create Budget</h3>
            <form id="budgetForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Project</label>
                        <select name="project_id" required class="w-full px-3 py-2 border rounded" id="budgetProjectSelect">
                            <option value="">Select Project</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Fiscal Year</label>
                        <input type="number" name="fiscal_year" value="2024" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Source</label>
                        <select name="source" required class="w-full px-3 py-2 border rounded">
                            <option value="">Select Source</option>
                            <option value="IRA">IRA</option>
                            <option value="20% Dev Fund">20% Development Fund</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Amount Allocated</label>
                        <input type="number" name="amount_allocated" step="0.01" required class="w-full px-3 py-2 border rounded" 
                               placeholder="0.00">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideBudgetModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Create Budget</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showDisbursementModal() {
            loadProjects();
            document.getElementById('disbursementModal').classList.remove('hidden');
            document.getElementById('disbursementModal').classList.add('flex');
        }
        
        function hideDisbursementModal() {
            document.getElementById('disbursementModal').classList.add('hidden');
            document.getElementById('disbursementModal').classList.remove('flex');
        }
        
        function showBudgetModal() {
            loadProjects('budget');
            document.getElementById('budgetModal').classList.remove('hidden');
            document.getElementById('budgetModal').classList.add('flex');
        }
        
        function hideBudgetModal() {
            document.getElementById('budgetModal').classList.add('hidden');
            document.getElementById('budgetModal').classList.remove('flex');
        }
        
        function filterCollections() {
            const dateFrom = document.getElementById('collectionDateFrom').value;
            const dateTo = document.getElementById('collectionDateTo').value;
            loadCollections(dateFrom, dateTo);
        }
        
        function loadCollections(dateFrom = null, dateTo = null) {
            let url = 'api/router.php?path=/finance&type=collections';
            if (dateFrom) url += '&date_from=' + dateFrom;
            if (dateTo) url += '&date_to=' + dateTo;
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('collectionsList');
                    list.innerHTML = '';
                    
                    if (data && data.length > 0) {
                        data.forEach(collection => {
                            const div = document.createElement('div');
                            div.className = 'p-3 border rounded-lg';
                            div.innerHTML = `
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-medium">${collection.resident_name || 'N/A'}</h4>
                                        <p class="text-sm text-gray-600">${collection.certificate_name || 'N/A'}</p>
                                        <p class="text-xs text-gray-500">OR: ${collection.or_no || 'N/A'}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="font-bold text-green-600">₱${parseFloat(collection.amount || 0).toFixed(2)}</span>
                                        <p class="text-xs text-gray-500">${collection.paid_at ? new Date(collection.paid_at).toLocaleDateString() : 'N/A'}</p>
                                    </div>
                                </div>
                            `;
                            list.appendChild(div);
                        });
                    } else {
                        list.innerHTML = '<p class="text-gray-500 text-center py-4">No collections found</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading collections:', error);
                    document.getElementById('collectionsList').innerHTML = '<p class="text-red-500 text-center py-4">Error loading collections</p>';
                });
        }
        
        function loadDisbursements() {
            fetch('api/router.php?path=/finance&type=disbursements')
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('disbursementsList');
                    list.innerHTML = '';
                    
                    if (data && data.length > 0) {
                        data.forEach(disbursement => {
                            const div = document.createElement('div');
                            div.className = 'p-3 border rounded-lg';
                            div.innerHTML = `
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-medium">${disbursement.payee || 'N/A'}</h4>
                                        <p class="text-sm text-gray-600">${disbursement.project_title || 'N/A'}</p>
                                        <p class="text-xs text-gray-500">${disbursement.particulars || 'No description'}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="font-bold text-red-600">₱${parseFloat(disbursement.amount || 0).toFixed(2)}</span>
                                        <p class="text-xs text-gray-500">${disbursement.date ? new Date(disbursement.date).toLocaleDateString() : 'N/A'}</p>
                                    </div>
                                </div>
                            `;
                            list.appendChild(div);
                        });
                    } else {
                        list.innerHTML = '<p class="text-gray-500 text-center py-4">No disbursements found</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading disbursements:', error);
                    document.getElementById('disbursementsList').innerHTML = '<p class="text-red-500 text-center py-4">Error loading disbursements</p>';
                });
        }
        
        function loadProjects(type = 'disbursement') {
            fetch('api/router.php?path=/projects')
                .then(response => response.json())
                .then(data => {
                    const selectId = type === 'budget' ? 'budgetProjectSelect' : 'projectSelect';
                    const select = document.getElementById(selectId);
                    select.innerHTML = '<option value="">Select Project</option>';
                    
                    if (data && Array.isArray(data)) {
                        data.forEach(project => {
                            const option = document.createElement('option');
                            option.value = project.id;
                            option.textContent = project.title;
                            select.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading projects:', error);
                });
        }
        
        function loadBudgetSummary() {
            fetch('api/router.php?path=/finance&type=budget_summary')
                .then(response => response.json())
                .then(data => {
                    let totalAllocated = 0;
                    let totalDisbursed = 0;
                    
                    if (data && Array.isArray(data)) {
                        data.forEach(item => {
                            totalAllocated += parseFloat(item.total_allocated || 0);
                            totalDisbursed += parseFloat(item.total_disbursed || 0);
                        });
                    }
                    
                    const remaining = totalAllocated - totalDisbursed;
                    
                    document.getElementById('totalBudget').textContent = '₱' + totalAllocated.toLocaleString();
                    document.getElementById('totalDisbursed').textContent = '₱' + totalDisbursed.toLocaleString();
                    document.getElementById('remainingBudget').textContent = '₱' + remaining.toLocaleString();
                    
                    // Create chart
                    createBudgetChart(data);
                })
                .catch(error => {
                    console.error('Error loading budget summary:', error);
                    document.getElementById('totalBudget').textContent = '₱0';
                    document.getElementById('totalDisbursed').textContent = '₱0';
                    document.getElementById('remainingBudget').textContent = '₱0';
                });
        }
        
        function createBudgetChart(data) {
            const ctx = document.getElementById('budgetChart').getContext('2d');
            
            // Clear existing chart
            if (window.budgetChart) {
                window.budgetChart.destroy();
            }
            
            if (!data || data.length === 0) {
                ctx.fillText('No budget data available', 200, 100);
                return;
            }
            
            window.budgetChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.map(d => d.source || 'Unknown'),
                    datasets: [{
                        label: 'Allocated',
                        data: data.map(d => parseFloat(d.total_allocated || 0)),
                        backgroundColor: 'rgba(59, 130, 246, 0.5)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 1
                    }, {
                        label: 'Disbursed',
                        data: data.map(d => parseFloat(d.total_disbursed || 0)),
                        backgroundColor: 'rgba(239, 68, 68, 0.5)',
                        borderColor: 'rgba(239, 68, 68, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₱' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Form submission handlers
        document.getElementById('disbursementForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            
            fetch('api/router.php?path=/finance&type=disbursement', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    hideDisbursementModal();
                    this.reset();
                    loadDisbursements();
                    loadBudgetSummary();
                    alert('Disbursement recorded successfully!');
                } else {
                    alert('Error: ' + (result.message || 'Failed to record disbursement'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error recording disbursement');
            });
        });
        
        document.getElementById('budgetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            
            fetch('api/router.php?path=/finance&type=budget', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    hideBudgetModal();
                    this.reset();
                    loadBudgetSummary();
                    alert('Budget created successfully!');
                } else {
                    alert('Error: ' + (result.message || 'Failed to create budget'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error creating budget');
            });
        });
        
        // Set default dates
        const today = new Date().toISOString().split('T')[0];
        document.querySelector('input[name="date"]').value = today;
        
        // Load initial data
        loadCollections();
        loadDisbursements();
        loadBudgetSummary();
    </script>
</body>
</html>