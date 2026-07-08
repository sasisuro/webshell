<?php
/**
 * Simple File Manager - Single PHP File
 * Compatible with all PHP versions, responsive design
 * Features: Browse, Upload, Download, Delete, Rename, Create Folder
 */

// Configuration
$rootPath = __DIR__; // Start from current directory
$allowUpload = true;
$maxFileSize = 100 * 1024 * 1024; // 100MB max upload

// Get current path from URL or default to root
$currentPath = isset($_GET['path']) ? $_GET['path'] : $rootPath;

// Security: Prevent directory traversal outside root
if (strpos(realpath($currentPath), realpath($rootPath)) !== 0) {
    $currentPath = $rootPath;
}

// Handle actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'upload' && $allowUpload) {
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            if ($_FILES['file']['size'] <= $maxFileSize) {
                $targetPath = rtrim($currentPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($_FILES['file']['name']);
                if (move_uploaded_file($_FILES['file']['tmp_name'], $targetPath)) {
                    $message = 'File uploaded successfully!';
                } else {
                    $error = 'Failed to upload file.';
                }
            } else {
                $error = 'File too large. Max size: ' . ($maxFileSize / 1024 / 1024) . 'MB';
            }
        } else {
            $error = 'No file selected or upload error.';
        }
    } elseif ($action === 'delete') {
        $fileToDelete = isset($_POST['file']) ? $_POST['file'] : '';
        $fullPath = rtrim($currentPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($fileToDelete);
        
        if (strpos(realpath($fullPath), realpath($rootPath)) === 0) {
            if (is_dir($fullPath)) {
                if (@rmdir($fullPath)) {
                    $message = 'Folder deleted successfully!';
                } else {
                    $error = 'Failed to delete folder. Make sure it\'s empty.';
                }
            } else {
                if (@unlink($fullPath)) {
                    $message = 'File deleted successfully!';
                } else {
                    $error = 'Failed to delete file.';
                }
            }
        } else {
            $error = 'Invalid file path.';
        }
    } elseif ($action === 'rename') {
        $oldName = isset($_POST['oldname']) ? $_POST['oldname'] : '';
        $newName = isset($_POST['newname']) ? $_POST['newname'] : '';
        
        if (!empty($oldName) && !empty($newName)) {
            $oldPath = rtrim($currentPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($oldName);
            $newPath = dirname($oldPath) . DIRECTORY_SEPARATOR . basename($newName);
            
            if (strpos(realpath($oldPath), realpath($rootPath)) === 0) {
                if (@rename($oldPath, $newPath)) {
                    $message = 'Renamed successfully!';
                } else {
                    $error = 'Failed to rename.';
                }
            } else {
                $error = 'Invalid file path.';
            }
        } else {
            $error = 'Please provide both old and new names.';
        }
    } elseif ($action === 'createfolder') {
        $folderName = isset($_POST['foldername']) ? $_POST['foldername'] : '';
        
        if (!empty($folderName)) {
            $newFolderPath = rtrim($currentPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($folderName);
            
            if (strpos(realpath(dirname($newFolderPath)), realpath($rootPath)) === 0) {
                if (@mkdir($newFolderPath, 0755)) {
                    $message = 'Folder created successfully!';
                } else {
                    $error = 'Failed to create folder.';
                }
            } else {
                $error = 'Invalid folder path.';
            }
        } else {
            $error = 'Please provide a folder name.';
        }
    }
}

// Handle download
if (isset($_GET['download'])) {
    $fileToDownload = $_GET['download'];
    $fullPath = rtrim($currentPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($fileToDownload);
    
    if (strpos(realpath($fullPath), realpath($rootPath)) === 0 && is_file($fullPath)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }
}

// Get directory contents
$files = [];
$folders = [];

if (is_dir($currentPath)) {
    $items = scandir($currentPath);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        
        $fullPath = $currentPath . DIRECTORY_SEPARATOR . $item;
        $relativePath = str_replace($rootPath, '', $fullPath);
        if (strpos($relativePath, DIRECTORY_SEPARATOR) === 0) {
            $relativePath = substr($relativePath, 1);
        }
        
        if (is_dir($fullPath)) {
            $folders[] = [
                'name' => $item,
                'path' => $fullPath,
                'relative' => $relativePath,
                'size' => '-',
                'modified' => date('Y-m-d H:i:s', filemtime($fullPath))
            ];
        } else {
            $size = filesize($fullPath);
            $sizeFormatted = $size < 1024 ? $size . ' B' : 
                            ($size < 1024 * 1024 ? round($size / 1024, 2) . ' KB' : 
                            round($size / 1024 / 1024, 2) . ' MB');
            
            $files[] = [
                'name' => $item,
                'path' => $fullPath,
                'relative' => $relativePath,
                'size' => $sizeFormatted,
                'modified' => date('Y-m-d H:i:s', filemtime($fullPath))
            ];
        }
    }
}

// Sort folders and files
usort($folders, function($a, $b) { return strcasecmp($a['name'], $b['name']); });
usort($files, function($a, $b) { return strcasecmp($a['name'], $b['name']); });

$relativePathDisplay = str_replace($rootPath, '', $currentPath);
if (empty($relativePathDisplay)) $relativePathDisplay = '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; color: #333; line-height: 1.6; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: #2c3e50; color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .header h1 { font-size: 24px; margin-bottom: 10px; }
        .breadcrumb { background: rgba(255,255,255,0.1); padding: 10px; border-radius: 4px; word-break: break-all; }
        .breadcrumb a { color: #3498db; text-decoration: none; }
        .breadcrumb a:hover { text-decoration: underline; }
        .actions { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; transition: background 0.3s; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #229954; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-danger:hover { background: #c0392b; }
        .message { padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .file-list { background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .file-item { display: flex; align-items: center; padding: 15px; border-bottom: 1px solid #eee; transition: background 0.3s; }
        .file-item:hover { background: #f8f9fa; }
        .file-item:last-child { border-bottom: none; }
        .file-icon { font-size: 24px; margin-right: 15px; width: 30px; text-align: center; }
        .file-info { flex: 1; min-width: 0; }
        .file-name { font-weight: 500; color: #2c3e50; word-break: break-all; }
        .file-meta { font-size: 12px; color: #7f8c8d; margin-top: 4px; }
        .file-actions { display: flex; gap: 8px; flex-shrink: 0; }
        .file-actions a, .file-actions button { padding: 6px 12px; font-size: 12px; text-decoration: none; border-radius: 4px; }
        .action-download { background: #3498db; color: white; }
        .action-delete { background: #e74c3c; color: white; border: none; cursor: pointer; }
        .action-rename { background: #f39c12; color: white; border: none; cursor: pointer; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; padding: 30px; border-radius: 8px; max-width: 500px; margin: 100px auto; }
        .modal-header { font-size: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .modal-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .empty-state { text-align: center; padding: 40px; color: #7f8c8d; }
        @media (max-width: 768px) {
            .actions { flex-direction: column; }
            .btn { width: 100%; text-align: center; }
            .file-item { flex-direction: column; align-items: flex-start; gap: 10px; }
            .file-actions { width: 100%; justify-content: flex-start; }
            .modal-content { margin: 20px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📁 File Manager</h1>
            <div class="breadcrumb">
                <?php
                $pathParts = explode(DIRECTORY_SEPARATOR, trim(str_replace($rootPath, '', $currentPath), DIRECTORY_SEPARATOR));
                $buildPath = $rootPath;
                echo '<a href="?path=' . urlencode($rootPath) . '">Root</a>';
                foreach ($pathParts as $part) {
                    if (empty($part)) continue;
                    $buildPath .= DIRECTORY_SEPARATOR . $part;
                    echo ' / <a href="?path=' . urlencode($buildPath) . '">' . htmlspecialchars($part) . '</a>';
                }
                ?>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="actions">
            <button class="btn btn-primary" onclick="showUploadModal()">📤 Upload File</button>
            <button class="btn btn-success" onclick="showCreateFolderModal()">📁 New Folder</button>
            <?php if ($currentPath !== $rootPath): ?>
                <a href="?path=<?php echo urlencode(dirname($currentPath)); ?>" class="btn btn-primary">⬅️ Go Back</a>
            <?php endif; ?>
        </div>

        <div class="file-list">
            <?php if (empty($folders) && empty($files)): ?>
                <div class="empty-state">
                    <p>This folder is empty</p>
                </div>
            <?php else: ?>
                <?php foreach ($folders as $folder): ?>
                    <div class="file-item">
                        <div class="file-icon">📁</div>
                        <div class="file-info">
                            <div class="file-name">
                                <a href="?path=<?php echo urlencode($folder['path']); ?>" style="text-decoration: none; color: inherit;">
                                    <?php echo htmlspecialchars($folder['name']); ?>
                                </a>
                            </div>
                            <div class="file-meta">Modified: <?php echo htmlspecialchars($folder['modified']); ?></div>
                        </div>
                        <div class="file-actions">
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this folder?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="file" value="<?php echo htmlspecialchars($folder['name']); ?>">
                                <button type="submit" class="action-delete">🗑️ Delete</button>
                            </form>
                            <button class="action-rename" onclick="showRenameModal('<?php echo htmlspecialchars($folder['name']); ?>')">✏️ Rename</button>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php foreach ($files as $file): ?>
                    <div class="file-item">
                        <div class="file-icon">📄</div>
                        <div class="file-info">
                            <div class="file-name"><?php echo htmlspecialchars($file['name']); ?></div>
                            <div class="file-meta"><?php echo htmlspecialchars($file['size']); ?> • Modified: <?php echo htmlspecialchars($file['modified']); ?></div>
                        </div>
                        <div class="file-actions">
                            <a href="?path=<?php echo urlencode($currentPath); ?>&download=<?php echo urlencode($file['name']); ?>" class="action-download">⬇️ Download</a>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this file?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="file" value="<?php echo htmlspecialchars($file['name']); ?>">
                                <button type="submit" class="action-delete">🗑️ Delete</button>
                            </form>
                            <button class="action-rename" onclick="showRenameModal('<?php echo htmlspecialchars($file['name']); ?>')">✏️ Rename</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upload Modal -->
    <div id="uploadModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">Upload File</div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                <div class="form-group">
                    <label for="file">Select File</label>
                    <input type="file" name="file" id="file" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn" onclick="hideModal('uploadModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Folder Modal -->
    <div id="createFolderModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">Create New Folder</div>
            <form method="POST">
                <input type="hidden" name="action" value="createfolder">
                <div class="form-group">
                    <label for="foldername">Folder Name</label>
                    <input type="text" name="foldername" id="foldername" required placeholder="Enter folder name">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn" onclick="hideModal('createFolderModal')">Cancel</button>
                    <button type="submit" class="btn btn-success">Create</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rename Modal -->
    <div id="renameModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">Rename Item</div>
            <form method="POST">
                <input type="hidden" name="action" value="rename">
                <input type="hidden" name="oldname" id="renameOldName">
                <div class="form-group">
                    <label for="newname">New Name</label>
                    <input type="text" name="newname" id="renameNewName" required placeholder="Enter new name">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn" onclick="hideModal('renameModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Rename</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showUploadModal() {
            document.getElementById('uploadModal').style.display = 'block';
        }
        
        function showCreateFolderModal() {
            document.getElementById('createFolderModal').style.display = 'block';
        }
        
        function showRenameModal(name) {
            document.getElementById('renameOldName').value = name;
            document.getElementById('renameNewName').value = name;
            document.getElementById('renameModal').style.display = 'block';
        }
        
        function hideModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        };
    </script>
</body>
</html>
