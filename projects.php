<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';
require_once 'modules/Project.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$project = new Project($db);

$projects = $project->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - Barangay Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex flex-col sm:flex-row justify-between items-center">
            <div class="flex items-center space-x-2 sm:space-x-4 mb-2 sm:mb-0">
                <a href="index.php" class="hover:text-blue-200">
                    <i class="fas fa-home text-lg sm:text-xl"></i>
                </a>
                <h1 class="text-lg sm:text-xl font-bold">Project Management</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded text-sm">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-4 sm:mt-8 px-2 sm:px-4">
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-4 sm:p-6 border-b">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-2 sm:space-y-0">
                    <h2 class="text-lg sm:text-xl font-semibold">Barangay Projects</h2>
                    <button onclick="showProjectModal()" class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded text-sm w-full sm:w-auto">
                        <i class="fas fa-plus mr-2"></i>New Project
                    </button>
                </div>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6 p-4 sm:p-6">
                <?php foreach ($projects as $p): ?>
                <div class="border rounded-lg p-3 sm:p-4 hover:shadow-md transition">
                    <div class="flex flex-col sm:flex-row justify-between items-start mb-3">
                        <h3 class="font-semibold text-base sm:text-lg mb-2 sm:mb-0"><?= htmlspecialchars($p['title']) ?></h3>
                        <span class="px-2 py-1 text-xs rounded-full 
                            <?= $p['status'] === 'ongoing' ? 'bg-blue-100 text-blue-800' : 
                                ($p['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                 'bg-gray-100 text-gray-800') ?>">
                            <?= ucfirst($p['status']) ?>
                        </span>
                    </div>
                    <p class="text-gray-600 text-xs sm:text-sm mb-3"><?= htmlspecialchars($p['summary']) ?></p>
                    <div class="text-xs text-gray-500 space-y-1">
                        <div>Category: <?= htmlspecialchars($p['category']) ?></div>
                        <div class="hidden sm:block">Owner: <?= htmlspecialchars($p['owner_name'] ?? 'N/A') ?></div>
                        <div>Start: <?= $p['start_date'] ? date('M d, Y', strtotime($p['start_date'])) : 'TBD' ?></div>
                    </div>
                    <div class="mt-4 flex space-x-2">
                        <button onclick="viewProject('<?= $p['id'] ?>')" 
                                class="text-green-600 hover:text-green-800 p-1" 
                                title="View Details">
                            <i class="fas fa-eye text-sm"></i>
                        </button>
                        <button onclick="editProject('<?= $p['id'] ?>')" 
                                class="text-blue-600 hover:text-blue-800 p-1" 
                                title="Edit Project">
                            <i class="fas fa-edit text-sm"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- View Project Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-2xl max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Project Details</h3>
                <button onclick="hideViewModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="projectDetailsContent">
                <!-- Project details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Edit Project Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Edit Project</h3>
                <button onclick="hideEditModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="editProjectForm">
                <input type="hidden" name="project_id" id="editProjectId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Project Title</label>
                        <input type="text" name="title" id="editTitle" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Category</label>
                        <select name="category" id="editCategory" required class="w-full px-3 py-2 border rounded">
                            <option value="Infrastructure">Infrastructure</option>
                            <option value="Health">Health</option>
                            <option value="Education">Education</option>
                            <option value="Livelihood">Livelihood</option>
                            <option value="Environment">Environment</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select name="status" id="editStatus" class="w-full px-3 py-2 border rounded">
                            <option value="planning">Planning</option>
                            <option value="ongoing">Ongoing</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Start Date</label>
                            <input type="date" name="start_date" id="editStartDate" class="w-full px-3 py-2 border rounded">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">End Date</label>
                            <input type="date" name="end_date" id="editEndDate" class="w-full px-3 py-2 border rounded">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Summary</label>
                        <textarea name="summary" id="editSummary" rows="3" class="w-full px-3 py-2 border rounded"></textarea>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideEditModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Update Project</button>
                </div>
            </form>
        </div>
    </div>

    <!-- New Project Modal -->
    <div id="projectModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">New Project</h3>
                <button onclick="hideProjectModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="projectForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Project Title</label>
                        <input type="text" name="title" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Category</label>
                        <select name="category" required class="w-full px-3 py-2 border rounded">
                            <option value="">Select Category</option>
                            <option value="Infrastructure">Infrastructure</option>
                            <option value="Health">Health</option>
                            <option value="Education">Education</option>
                            <option value="Livelihood">Livelihood</option>
                            <option value="Environment">Environment</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Start Date</label>
                            <input type="date" name="start_date" class="w-full px-3 py-2 border rounded">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">End Date</label>
                            <input type="date" name="end_date" class="w-full px-3 py-2 border rounded">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Summary</label>
                        <textarea name="summary" rows="3" class="w-full px-3 py-2 border rounded" 
                                  placeholder="Project description..."></textarea>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideProjectModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-purple-500 text-white rounded">Create Project</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showProjectModal() {
            document.getElementById('projectModal').classList.remove('hidden');
            document.getElementById('projectModal').classList.add('flex');
        }
        
        function hideProjectModal() {
            document.getElementById('projectModal').classList.add('hidden');
            document.getElementById('projectModal').classList.remove('flex');
        }
        
        function viewProject(projectId) {
            fetch(`api/router.php?path=/projects&id=${projectId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        displayProjectDetails(data[0]);
                        showViewModal();
                    }
                });
        }
        
        function displayProjectDetails(project) {
            const content = document.getElementById('projectDetailsContent');
            content.innerHTML = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Project Title</label>
                            <p class="mt-1 text-sm text-gray-900 font-semibold">${project.title}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <span class="mt-1 px-2 py-1 text-xs rounded-full 
                                ${project.status === 'ongoing' ? 'bg-blue-100 text-blue-800' : 
                                  project.status === 'completed' ? 'bg-green-100 text-green-800' : 
                                  'bg-gray-100 text-gray-800'}">
                                ${project.status.charAt(0).toUpperCase() + project.status.slice(1)}
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Category</label>
                            <p class="mt-1 text-sm text-gray-900">${project.category}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Owner</label>
                            <p class="mt-1 text-sm text-gray-900">${project.owner_name || 'N/A'}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Start Date</label>
                            <p class="mt-1 text-sm text-gray-900">${project.start_date ? new Date(project.start_date).toLocaleDateString() : 'TBD'}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">End Date</label>
                            <p class="mt-1 text-sm text-gray-900">${project.end_date ? new Date(project.end_date).toLocaleDateString() : 'TBD'}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Summary</label>
                        <p class="mt-1 text-sm text-gray-900">${project.summary || 'No description available'}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Created</label>
                        <p class="mt-1 text-sm text-gray-900">${new Date(project.created_at).toLocaleDateString()}</p>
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
        
        function editProject(projectId) {
            fetch(`api/router.php?path=/projects&id=${projectId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        populateEditForm(data[0]);
                        showEditModal();
                    }
                });
        }
        
        function populateEditForm(project) {
            document.getElementById('editProjectId').value = project.id;
            document.getElementById('editTitle').value = project.title;
            document.getElementById('editCategory').value = project.category;
            document.getElementById('editStatus').value = project.status;
            document.getElementById('editStartDate').value = project.start_date || '';
            document.getElementById('editEndDate').value = project.end_date || '';
            document.getElementById('editSummary').value = project.summary || '';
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
        document.getElementById('projectForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/projects', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Project created successfully!');
                    hideProjectModal();
                    location.reload();
                } else {
                    alert('Error creating project');
                }
            });
        });
        
        document.getElementById('editProjectForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/projects', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Project updated successfully!');
                    hideEditModal();
                    location.reload();
                } else {
                    alert('Error updating project');
                }
            });
        });
    </script>
</body>
</html>