<?php
// Single File PHP File Manager with Ace Editor
// Compatible with all PHP versions (5.x - 8.x)

// Security: Prevent directory traversal
function sanitizePath($path) {
    $path = str_replace(array('../', '..\\'), '', $path);
    return $path;
}

// Get current directory
$currentDir = isset($_GET['dir']) ? $_GET['dir'] : '.';
$currentDir = realpath($currentDir) ?: '.';
$rootDir = __DIR__;
if (!str_starts_with($currentDir, $rootDir)) {
    $currentDir = $rootDir;
}
$currentDir = sanitizePath($currentDir);

// Handle operations
$message = '';
$editMode = false;
$editFileContent = '';
$editFilePath = '';
$editFileName = '';

// Check if we're in edit mode
if (isset($_GET['edit'])) {
    $filePath = $currentDir . '/' . sanitizePath($_GET['edit']);
    if (file_exists($filePath) && is_file($filePath) && is_readable($filePath)) {
        $editMode = true;
        $editFilePath = $filePath;
        $editFileName = basename($filePath);
        $editFileContent = file_get_contents($filePath);
    }
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_folder':
                $newFolder = $currentDir . '/' . sanitizePath($_POST['folder_name']);
                if (mkdir($newFolder)) {
                    $message = "Folder created successfully";
                } else {
                    $message = "Error creating folder";
                }
                break;
            case 'rename':
                $oldName = $currentDir . '/' . sanitizePath($_POST['old_name']);
                $newName = $currentDir . '/' . sanitizePath($_POST['new_name']);
                if (rename($oldName, $newName)) {
                    $message = "Renamed successfully";
                } else {
                    $message = "Error renaming";
                }
                break;
            case 'delete':
                $item = $currentDir . '/' . sanitizePath($_POST['item']);
                if (is_dir($item)) {
                    if (rmdir($item)) {
                        $message = "Directory deleted";
                    } else {
                        $message = "Error deleting directory";
                    }
                } else {
                    if (unlink($item)) {
                        $message = "File deleted";
                    } else {
                        $message = "Error deleting file";
                    }
                }
                break;
            case 'save_file':
                $filePath = $currentDir . '/' . sanitizePath($_POST['file_path']);
                $content = $_POST['content'];
                if (file_put_contents($filePath, $content) !== false) {
                    $message = "File saved successfully";
                    // Refresh edit content
                    $editFileContent = $content;
                } else {
                    $message = "Error saving file";
                }
                break;
        }
    }
    
    // Handle file uploads
    if (isset($_FILES['upload'])) {
        $fileName = sanitizePath($_FILES['upload']['name']);
        $targetFile = $currentDir . '/' . $fileName;
        
        if (move_uploaded_file($_FILES['upload']['tmp_name'], $targetFile)) {
            $message = "File uploaded successfully";
        } else {
            $message = "Error uploading file";
        }
    }
}

// Get directory contents (only if not in edit mode)
$items = array();
if (!$editMode && is_dir($currentDir)) {
    $items = scandir($currentDir);
    // Remove current and parent directory references
    $items = array_filter($items, function($item) {
        return $item !== '.' && $item !== '..';
    });
}

// Helper function to format bytes
function formatBytes($size, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}

// Get file extension for syntax highlighting
function getFileExtension($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $syntaxMap = array(
        'php' => 'php',
        'js' => 'javascript',
        'html' => 'html',
        'htm' => 'html',
        'css' => 'css',
        'json' => 'json',
        'xml' => 'xml',
        'sql' => 'sql',
        'py' => 'python',
        'rb' => 'ruby',
        'java' => 'java',
        'c' => 'c_cpp',
        'cpp' => 'c_cpp',
        'h' => 'c_cpp',
        'hpp' => 'c_cpp',
        'md' => 'markdown',
        'txt' => 'text',
        'sh' => 'sh',
        'bash' => 'sh',
        'yaml' => 'yaml',
        'yml' => 'yaml',
        'ini' => 'ini',
        'conf' => 'ini',
        'log' => 'text'
    );
    return isset($syntaxMap[$ext]) ? $syntaxMap[$ext] : 'text';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP File Manager with Ace Editor</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 20px;
        }

        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .breadcrumb {
            background: white;
            padding: 12px 18px;
            border-radius: 6px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            word-wrap: break-word;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 18px;
            background: #007cba;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn:hover {
            background: #005a87;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }

        .btn-warning { background: #ffc107; color: #333; }
        .btn-warning:hover { background: #e0a800; }

        .table-container {
            background: white;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .icon {
            margin-right: 8px;
        }

        .size {
            text-align: right;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(3px);
        }

        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 25px;
            border-radius: 8px;
            width: 85%;
            max-width: 550px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 32px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close:hover {
            color: #333;
        }

        input[type="text"], input[type="file"] {
            width: 100%;
            padding: 12px;
            margin: 12px 0;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus, input[type="file"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .message {
            padding: 15px 20px;
            margin: 15px 0;
            border-radius: 6px;
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Ace Editor Styles */
        .editor-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
            margin-bottom: 20px;
        }

        .editor-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .editor-title {
            font-size: 18px;
            font-weight: 600;
        }

        .editor-actions {
            display: flex;
            gap: 10px;
        }

        #ace-editor {
            height: 500px;
            font-size: 14px;
            line-height: 1.6;
        }

        .back-btn {
            background: rgba(255,255,255,0.2);
            border: 2px solid white;
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: white;
            color: #667eea;
        }

        @media screen and (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            table {
                font-size: 13px;
            }
            
            th, td {
                padding: 10px 12px;
            }

            .editor-header {
                flex-direction: column;
                align-items: stretch;
            }

            .editor-actions {
                flex-direction: column;
            }

            #ace-editor {
                height: 400px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📁 PHP File Manager with Ace Editor</h1>
            <p style="margin-top: 8px; opacity: 0.9;">Edit code files with syntax highlighting</p>
        </header>

        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($editMode): ?>
            <!-- Edit Mode -->
            <div class="editor-container">
                <div class="editor-header">
                    <div class="editor-title">
                        📄 Editing: <?php echo htmlspecialchars($editFileName); ?>
                    </div>
                    <div class="editor-actions">
                        <a href="?dir=<?php echo urlencode(dirname($editFilePath)); ?>" class="back-btn">⬅️ Back to Files</a>
                        <button onclick="saveFile()" class="btn btn-success">💾 Save File</button>
                    </div>
                </div>
                <div id="ace-editor"><?php echo htmlspecialchars($editFileContent); ?></div>
            </div>

            <form id="saveForm" method="post" style="display:none;">
                <input type="hidden" name="action" value="save_file">
                <input type="hidden" name="file_path" value="<?php echo htmlspecialchars($editFileName); ?>">
                <textarea name="content" id="fileContent"></textarea>
            </form>

            <script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.4.14/ace.js"></script>
            <script>
                var editor = ace.edit("ace-editor");
                editor.setTheme("ace/theme/chrome");
                editor.session.setMode("ace/mode/<?php echo getFileExtension($editFileName); ?>");
                editor.setOptions({
                    fontSize: "14pt",
                    showPrintMargin: false,
                    wrap: true,
                    enableBasicAutocompletion: true,
                    enableLiveAutocompletion: true,
                    enableSnippets: true
                });

                function saveFile() {
                    document.getElementById('fileContent').value = editor.getValue();
                    document.getElementById('saveForm').submit();
                }

                // Auto-save on Ctrl+S
                document.addEventListener('keydown', function(e) {
                    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                        e.preventDefault();
                        saveFile();
                    }
                });
            </script>
        <?php else: ?>
            <!-- File Browser Mode -->
            <div class="breadcrumb">
                <strong>📂 Current Directory:</strong> 
                <div style="margin-top: 5px; word-break: break-all;">
                    <?php
                    $relativePath = str_replace($rootDir, '', $currentDir);
                    $pathParts = explode('/', trim($relativePath, '/'));
                    $pathSoFar = $rootDir;
                    
                    echo '<a href="?dir=' . urlencode($rootDir) . '" style="color: #007cba; text-decoration: none;">' . htmlspecialchars($rootDir) . '</a>';
                    
                    foreach ($pathParts as $part) {
                        if ($part !== '') {
                            $pathSoFar .= '/' . $part;
                            echo ' <span style="color: #666;">/</span> <a href="?dir=' . urlencode($pathSoFar) . '" style="color: #007cba; text-decoration: none;">' . htmlspecialchars($part) . '</a>';
                        }
                    }
                    ?>
                </div>
                
                <?php if ($currentDir !== $rootDir): ?>
                <div style="margin-top: 10px;">
                    <a href="?dir=<?php echo urlencode(dirname($currentDir)); ?>" class="btn" style="padding: 5px 10px; font-size: 14px;">⬅️ Back to Previous Folder</a>
                </div>
                <?php endif; ?>
            </div>

            <div class="actions">
                <button id="createFolderBtn" class="btn">📁 Create Folder</button>
                <button id="uploadBtn" class="btn">📤 Upload File</button>
                <a href="?" class="btn">🔄 Refresh</a>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th class="size">Size</th>
                            <th>Modified</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($currentDir !== $rootDir): ?>
                        <tr>
                            <td><a href="?dir=<?php echo urlencode(dirname($currentDir)); ?>"><span class="icon">⬆️</span>..</a></td>
                            <td>Parent Directory</td>
                            <td class="size">-</td>
                            <td>-</td>
                            <td>-</td>
                        </tr>
                        <?php endif; ?>
                        
                        <?php foreach ($items as $item): 
                            $fullPath = $currentDir . '/' . $item;
                            $isDir = is_dir($fullPath);
                            $size = $isDir ? '-' : formatBytes(filesize($fullPath));
                            $modTime = date('Y-m-d H:i:s', filemtime($fullPath));
                            $isEditable = !$isDir && in_array(strtolower(pathinfo($item, PATHINFO_EXTENSION)), 
                                array('php', 'js', 'html', 'htm', 'css', 'json', 'xml', 'sql', 'py', 'rb', 'java', 'c', 'cpp', 'h', 'hpp', 'md', 'txt', 'sh', 'yaml', 'yml', 'ini', 'conf', 'log'));
                        ?>
                        <tr>
                            <td>
                                <?php if ($isDir): ?>
                                    <a href="?dir=<?php echo urlencode($fullPath); ?>"><span class="icon">📁</span><?php echo htmlspecialchars($item); ?></a>
                                <?php elseif ($isEditable): ?>
                                    <a href="?edit=<?php echo urlencode($item); ?>&dir=<?php echo urlencode($currentDir); ?>" style="text-decoration: none; color: inherit;"><span class="icon">📄</span><?php echo htmlspecialchars($item); ?></a>
                                <?php else: ?>
                                    <span class="icon">📄</span><?php echo htmlspecialchars($item); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $isDir ? 'Directory' : (function_exists('mime_content_type') ? mime_content_type($fullPath) : 'File'); ?></td>
                            <td class="size"><?php echo $size; ?></td>
                            <td><?php echo $modTime; ?></td>
                            <td>
                                <?php if (!$isDir && !$isEditable): ?>
                                    <a href="<?php echo $fullPath; ?>" class="btn" style="padding: 6px 12px; font-size: 13px;" download title="Download">⬇️</a>
                                <?php endif; ?>
                                <button onclick="openRenameModal('<?php echo addslashes($item); ?>')" class="btn btn-warning" style="padding: 6px 12px; font-size: 13px;" title="Rename">✏️</button>
                                <button onclick="openDeleteModal('<?php echo addslashes($item); ?>', <?php echo $isDir ? 'true' : 'false'; ?>)" class="btn btn-danger" style="padding: 6px 12px; font-size: 13px;" title="Delete">🗑️</button>
                                <?php if (!$isDir): ?>
                                    <a href="<?php echo $fullPath; ?>" class="btn" style="padding: 6px 12px; font-size: 13px;" download title="Download">⬇️</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$editMode): ?>
    <!-- Create Folder Modal -->
    <div id="createFolderModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Create New Folder</h3>
            <form method="post">
                <input type="hidden" name="action" value="create_folder">
                <input type="text" name="folder_name" placeholder="Folder name" required>
                <button type="submit" class="btn btn-success">Create Folder</button>
            </form>
        </div>
    </div>

    <!-- Upload File Modal -->
    <div id="uploadModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Upload File</h3>
            <form method="post" enctype="multipart/form-data">
                <input type="file" name="upload" required>
                <button type="submit" class="btn btn-success">Upload File</button>
            </form>
        </div>
    </div>

    <!-- Rename Modal -->
    <div id="renameModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Rename Item</h3>
            <form method="post">
                <input type="hidden" name="action" value="rename">
                <input type="hidden" id="renameOldName" name="old_name">
                <input type="text" id="renameNewName" name="new_name" placeholder="New name" required>
                <button type="submit" class="btn btn-success">Rename</button>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Confirm Deletion</h3>
            <p>Are you sure you want to delete <strong id="deleteItemName"></strong>? This action cannot be undone.</p>
            <form method="post" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="deleteItem" name="item">
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
            <button class="btn" onclick="document.getElementById('deleteModal').style.display='none'">Cancel</button>
        </div>
    </div>

    <script>
        // Modal elements
        const createFolderModal = document.getElementById('createFolderModal');
        const uploadModal = document.getElementById('uploadModal');
        const renameModal = document.getElementById('renameModal');
        const deleteModal = document.getElementById('deleteModal');
        
        // Buttons
        document.getElementById('createFolderBtn').onclick = function() {
            createFolderModal.style.display = 'block';
        }
        
        document.getElementById('uploadBtn').onclick = function() {
            uploadModal.style.display = 'block';
        }
        
        // Close modals when clicking x or outside
        Array.from(document.getElementsByClassName('close')).forEach(span => {
            span.onclick = function() {
                this.parentElement.parentElement.style.display = 'none';
            }
        });
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
        
        // Open rename modal
        function openRenameModal(itemName) {
            document.getElementById('renameOldName').value = itemName;
            document.getElementById('renameNewName').value = itemName;
            renameModal.style.display = 'block';
        }
        
        // Open delete modal
        function openDeleteModal(itemName, isDir) {
            document.getElementById('deleteItemName').textContent = itemName + (isDir ? ' (directory)' : '');
            document.getElementById('deleteItem').value = itemName;
            deleteModal.style.display = 'block';
        }
    </script>
    <?php endif; ?>
</body>
</html>
