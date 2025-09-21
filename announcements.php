<?php
require_once 'includes/Auth.php';
require_once 'config/database.php';
require_once 'modules/Announcement.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$announcement = new Announcement($db);

$announcements = $announcement->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Barangay Portal</title>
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
                <h1 class="text-xl font-bold">Announcements</h1>
            </div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1 rounded">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto mt-8 px-4">
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-semibold">Public Announcements</h2>
                    <button onclick="showAnnouncementModal()" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded">
                        <i class="fas fa-plus mr-2"></i>New Announcement
                    </button>
                </div>
            </div>
            
            <div class="p-6 space-y-6">
                <?php foreach ($announcements as $a): ?>
                <div class="border-l-4 border-blue-500 pl-4 py-3">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="text-lg font-semibold"><?= htmlspecialchars($a['title']) ?></h3>
                        <div class="text-sm text-gray-500">
                            <?= date('M d, Y H:i', strtotime($a['publish_at'])) ?>
                        </div>
                    </div>
                    <div class="text-gray-700 mb-3">
                        <?= nl2br(htmlspecialchars($a['content_md'])) ?>
                    </div>
                    <div class="flex justify-between items-center text-sm text-gray-500">
                        <div>
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs">
                                <?= ucfirst($a['audience']) ?>
                            </span>
                            <span class="ml-2">By: <?= htmlspecialchars($a['author'] ?? 'System') ?></span>
                        </div>
                        <div class="space-x-2">
                            <button onclick="viewAnnouncement('<?= $a['id'] ?>')" 
                                    class="text-green-600 hover:text-green-800" 
                                    title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="editAnnouncement('<?= $a['id'] ?>')" 
                                    class="text-blue-600 hover:text-blue-800" 
                                    title="Edit Announcement">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="deleteAnnouncement('<?= $a['id'] ?>')" 
                                    class="text-red-600 hover:text-red-800" 
                                    title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- View Announcement Modal -->
    <div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white p-6 rounded-lg w-full max-w-2xl max-h-full overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Announcement Details</h3>
                <button onclick="hideViewModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="announcementDetailsContent">
                <!-- Announcement details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Edit Announcement Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg max-h-full overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Edit Announcement</h3>
                <button onclick="hideEditModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="editAnnouncementForm">
                <input type="hidden" name="announcement_id" id="editAnnouncementId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Title</label>
                        <input type="text" name="title" id="editTitle" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Content</label>
                        <textarea name="content_md" id="editContent" rows="6" required class="w-full px-3 py-2 border rounded"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Audience</label>
                        <select name="audience" id="editAudience" class="w-full px-3 py-2 border rounded">
                            <option value="public">Public</option>
                            <option value="internal">Internal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Publish Date</label>
                        <input type="datetime-local" name="publish_at" id="editPublishAt" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Expire Date (Optional)</label>
                        <input type="datetime-local" name="expire_at" id="editExpireAt" class="w-full px-3 py-2 border rounded">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideEditModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded">Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- New Announcement Modal -->
    <div id="announcementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white p-6 rounded-lg w-full max-w-lg max-h-full overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">New Announcement</h3>
                <button onclick="hideAnnouncementModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="announcementForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Title</label>
                        <input type="text" name="title" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Content</label>
                        <textarea name="content_md" rows="6" required class="w-full px-3 py-2 border rounded" 
                                  placeholder="Announcement content..."></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Audience</label>
                        <select name="audience" class="w-full px-3 py-2 border rounded">
                            <option value="public">Public</option>
                            <option value="internal">Internal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Publish Date</label>
                        <input type="datetime-local" name="publish_at" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Expire Date (Optional)</label>
                        <input type="datetime-local" name="expire_at" class="w-full px-3 py-2 border rounded">
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="hideAnnouncementModal()" class="px-4 py-2 text-gray-600 border rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-yellow-500 text-white rounded">Publish</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showAnnouncementModal() {
            document.getElementById('announcementModal').classList.remove('hidden');
            document.getElementById('announcementModal').classList.add('flex');
        }
        
        function hideAnnouncementModal() {
            document.getElementById('announcementModal').classList.add('hidden');
            document.getElementById('announcementModal').classList.remove('flex');
        }
        
        function viewAnnouncement(announcementId) {
            fetch(`api/router.php?path=/announcements&id=${announcementId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        displayAnnouncementDetails(data[0]);
                        showViewModal();
                    }
                });
        }
        
        function displayAnnouncementDetails(announcement) {
            const content = document.getElementById('announcementDetailsContent');
            content.innerHTML = `
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Title</label>
                        <h2 class="mt-1 text-lg font-semibold text-gray-900">${announcement.title}</h2>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Audience</label>
                            <span class="mt-1 px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                ${announcement.audience.charAt(0).toUpperCase() + announcement.audience.slice(1)}
                            </span>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Author</label>
                            <p class="mt-1 text-sm text-gray-900">${announcement.author || 'System'}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Publish Date</label>
                            <p class="mt-1 text-sm text-gray-900">${new Date(announcement.publish_at).toLocaleString()}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Expire Date</label>
                            <p class="mt-1 text-sm text-gray-900">${announcement.expire_at ? new Date(announcement.expire_at).toLocaleString() : 'No expiration'}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Content</label>
                        <div class="mt-1 p-3 bg-gray-50 rounded border">
                            <p class="text-sm text-gray-900 whitespace-pre-line">${announcement.content_md}</p>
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
        
        function editAnnouncement(announcementId) {
            fetch(`api/router.php?path=/announcements&id=${announcementId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        populateEditForm(data[0]);
                        showEditModal();
                    }
                });
        }
        
        function populateEditForm(announcement) {
            document.getElementById('editAnnouncementId').value = announcement.id;
            document.getElementById('editTitle').value = announcement.title;
            document.getElementById('editContent').value = announcement.content_md;
            document.getElementById('editAudience').value = announcement.audience;
            document.getElementById('editPublishAt').value = announcement.publish_at.slice(0, 16);
            document.getElementById('editExpireAt').value = announcement.expire_at ? announcement.expire_at.slice(0, 16) : '';
        }
        
        function showEditModal() {
            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
        }
        
        function hideEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }
        
        function deleteAnnouncement(announcementId) {
            if (confirm('Are you sure you want to delete this announcement?')) {
                fetch('api/router.php?path=/announcements', {
                    method: 'DELETE',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({announcement_id: announcementId})
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert('Announcement deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error deleting announcement');
                    }
                });
            }
        }
        
        // Form submissions
        document.getElementById('announcementForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/announcements', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Announcement published successfully!');
                    hideAnnouncementModal();
                    location.reload();
                } else {
                    alert('Error publishing announcement');
                }
            });
        });
        
        document.getElementById('editAnnouncementForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            fetch('api/router.php?path=/announcements', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Announcement updated successfully!');
                    hideEditModal();
                    location.reload();
                } else {
                    alert('Error updating announcement');
                }
            });
        });
    </script>
</body>
</html>