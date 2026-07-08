<?php
/**
 * Simple File Manager - One File PHP
 * Responsive design with Ace Editor for code editing
 * Folders on top, files on bottom
 */
error_reporting(0);
@set_time_limit(0);
@ini_set('memory_limit', '256M');

$auth = false;
$username = 'admin';
$password = 'admin123';

$home = getcwd();
$dir = isset($_GET['dir']) && realpath($_GET['dir']) ? realpath($_GET['dir']) : $home;
$action = isset($_GET['action']) ? $_GET['action'] : 'browse';

// Helper functions
function rrmdir($dir) {
    if (!is_dir($dir)) return;
    $objects = scandir($dir);
    foreach ($objects as $object) {
        if ($object != "." && $object != "..") {
            $path = $dir . "/" . $object;
            is_dir($path) ? rrmdir($path) : unlink($path);
        }
    }
    rmdir($dir);
}

function humanFileSize($size) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $i = 0;
    while ($size >= 1024 && $i < count($units) - 1) {
        $size /= 1024;
        $i++;
    }
    return round($size, 2) . ' ' . $units[$i];
}

function getFileIcon($filename, $is_dir) {
    if ($is_dir) return '📁';
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $icons = [
        'php' => '🐘', 'html' => '🌐', 'css' => '🎨', 'js' => '📜',
        'json' => '📋', 'xml' => '📄', 'txt' => '📝', 'md' => '📘',
        'jpg' => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️', 'gif' => '🖼️',
        'zip' => '📦', 'tar' => '📦', 'gz' => '📦', 'rar' => '📦',
        'sql' => '💾', 'py' => '🐍', 'rb' => '💎', 'java' => '☕',
        'c' => '⚙️', 'cpp' => '⚙️', 'sh' => '💻', 'htaccess' => '🛡️',
    ];
    return isset($icons[$ext]) ? $icons[$ext] : '📄';
}

function getAceMode($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $modes = [
        'php' => 'php', 'html' => 'html', 'css' => 'css', 'js' => 'javascript',
        'json' => 'json', 'xml' => 'xml', 'txt' => 'text', 'md' => 'markdown',
        'sql' => 'sql', 'py' => 'python', 'rb' => 'ruby', 'java' => 'java',
        'c' => 'c_cpp', 'cpp' => 'c_cpp', 'sh' => 'shellscript',
        'yaml' => 'yaml', 'yml' => 'yaml', 'htaccess' => 'apacheconf',
    ];
    return isset($modes[$ext]) ? $modes[$ext] : 'text';
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_file'])) {
        $file = $_POST['file_path'];
        $content = $_POST['content'];
        file_put_contents($file, $content);
        header("Location: ?dir=" . urlencode(dirname($file)));
        exit;
    } elseif (isset($_POST['create_file'])) {
        $file = $_POST['file_path'];
        touch($file);
        header("Location: ?dir=" . urlencode(dirname($file)));
        exit;
    } elseif (isset($_POST['create_folder'])) {
        $folder = $_POST['folder_path'];
        mkdir($folder, 0755);
        header("Location: ?dir=" . urlencode(dirname($folder)));
        exit;
    } elseif (isset($_POST['delete'])) {
        $path = $_POST['path'];
        is_dir($path) ? rrmdir($path) : unlink($path);
        header("Location: ?dir=" . urlencode($dir));
        exit;
    } elseif (isset($_POST['rename'])) {
        rename($_POST['old_path'], $_POST['new_path']);
        header("Location: ?dir=" . urlencode(dirname($_POST['old_path'])));
        exit;
    } elseif (isset($_FILES['upload'])) {
        move_uploaded_file($_FILES['upload']['tmp_name'], $dir . '/' . basename($_FILES['upload']['name']));
        header("Location: ?dir=" . urlencode($dir));
        exit;
    }
}

// Get folders and files
$folders = [];
$files = [];
if (is_dir($dir)) {
    $items = scandir($dir);
    natcasesort($items);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            $folders[] = ['name' => $item, 'path' => $path, 'perm' => substr(sprintf('%o', fileperms($path)), -4)];
        } else {
            $files[] = ['name' => $item, 'path' => $path, 'size' => filesize($path), 'perm' => substr(sprintf('%o', fileperms($path)), -4)];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Manager - <?php echo htmlspecialchars($dir); ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.4.11/ace.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Consolas', 'Monaco', monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            min-height: 100vh;
        }
        .header {
            background: linear-gradient(135deg, #252526 0%, #1e1e1e 100%);
            padding: 12px 15px;
            border-bottom: 2px solid #007acc;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .header h1 { 
            font-size: 16px; 
            color: #007acc;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .header-info {
            display: flex;
            gap: 15px;
            font-size: 12px;
        }
        .header-info span { color: #808080; }
        .header-info strong { color: #4ec9b0; }
        
        .breadcrumb {
            background: #2d2d30;
            padding: 8px 15px;
            border-bottom: 1px solid #3e3e42;
            overflow-x: auto;
            white-space: nowrap;
            font-size: 12px;
        }
        .breadcrumb a {
            color: #4ec9b0;
            text-decoration: none;
            margin-right: 5px;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .breadcrumb a:hover { background: #3e3e42; }
        .breadcrumb .separator { color: #808080; margin: 0 3px; }
        
        .container { 
            padding: 10px;
            max-width: 100%;
        }
        
        .toolbar {
            margin-bottom: 15px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }
        .btn-primary { background: #007acc; color: white; }
        .btn-primary:hover { background: #005a9e; transform: translateY(-1px); }
        .btn-success { background: #4caf50; color: white; }
        .btn-success:hover { background: #388e3c; transform: translateY(-1px); }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; transform: translateY(-1px); }
        .btn-warning { background: #ff9800; color: white; }
        .btn-warning:hover { background: #f57c00; transform: translateY(-1px); }
        .btn-info { background: #2196f3; color: white; }
        .btn-info:hover { background: #1976d2; transform: translateY(-1px); }
        
        .section-title {
            background: #2d2d30;
            padding: 8px 12px;
            margin: 15px 0 10px 0;
            border-radius: 4px;
            font-size: 13px;
            color: #4ec9b0;
            display: flex;
            align-items: center;
            gap: 8px;
            border-left: 3px solid #4ec9b0;
        }
        
        .file-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 8px;
            margin-bottom: 20px;
        }
        
        .file-card {
            background: #252526;
            border: 1px solid #3e3e42;
            border-radius: 6px;
            padding: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.2s;
            cursor: pointer;
            position: relative;
        }
        .file-card:hover {
            background: #2d2d30;
            border-color: #007acc;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        .file-card-icon {
            font-size: 28px;
            flex-shrink: 0;
        }
        .file-card-info {
            flex: 1;
            min-width: 0;
        }
        .file-card-name {
            font-size: 12px;
            color: #d4d4d4;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .file-card-meta {
            font-size: 10px;
            color: #808080;
            margin-top: 3px;
        }
        .file-card-actions {
            position: absolute;
            top: 5px;
            right: 5px;
            display: none;
            gap: 3px;
        }
        .file-card:hover .file-card-actions {
            display: flex;
        }
        .card-action-btn {
            background: #3e3e42;
            border: none;
            color: #d4d4d4;
            padding: 3px 6px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 10px;
        }
        .card-action-btn:hover {
            background: #007acc;
            color: white;
        }
        
        .editor-modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 1000;
        }
        .editor-content {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 95%; height: 95%;
            background: #1e1e1e;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border: 1px solid #3e3e42;
        }
        .editor-header {
            background: #252526;
            padding: 12px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #3e3e42;
            flex-wrap: wrap;
            gap: 10px;
        }
        .editor-title { 
            color: #007acc; 
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .editor-body {
            flex: 1;
            position: relative;
        }
        #editor {
            position: absolute;
            top: 0; right: 0;
            bottom: 0; left: 0;
        }
        .editor-footer {
            background: #252526;
            padding: 12px 15px;
            display: flex;
            gap: 10px;
            border-top: 1px solid #3e3e42;
            flex-wrap: wrap;
        }
        
        .modal-form {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: #252526;
            padding: 25px;
            border-radius: 8px;
            min-width: 350px;
            max-width: 90%;
            border: 1px solid #3e3e42;
        }
        .modal-title {
            color: #4ec9b0;
            font-size: 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #4ec9b0;
            font-size: 12px;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            background: #2d2d30;
            border: 1px solid #3e3e42;
            color: #d4d4d4;
            border-radius: 4px;
            font-family: inherit;
            font-size: 13px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #007acc;
        }
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        
        .notification {
            position: fixed;
            top: 20px; right: 20px;
            padding: 12px 20px;
            border-radius: 6px;
            color: white;
            z-index: 2000;
            animation: slideIn 0.3s ease;
            font-size: 13px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        .notification.success { background: linear-gradient(135deg, #4caf50, #388e3c); }
        .notification.error { background: linear-gradient(135deg, #f44336, #d32f2f); }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .close-btn {
            background: none;
            border: none;
            color: #808080;
            font-size: 20px;
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
        }
        .close-btn:hover { 
            color: #f44336;
            background: #3e3e42;
        }
        
        .upload-wrapper {
            position: relative;
            display: inline-block;
        }
        .upload-wrapper input[type="file"] {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #808080;
        }
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
            }
            .file-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
            .editor-content {
                width: 100%;
                height: 100%;
                border-radius: 0;
            }
            .modal-content {
                min-width: 90%;
                padding: 20px;
            }
            .toolbar {
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .file-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            }
            .file-card {
                padding: 8px;
            }
            .file-card-icon {
                font-size: 24px;
            }
            .file-card-name {
                font-size: 11px;
            }
        }
    </style>
</head>
<body>
    <?php if (isset($success)): ?>
        <div class="notification success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="notification error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="header">
        <h1>📁 File Manager</h1>
        <div class="header-info">
            <span>User: </span><strong><?php echo get_current_user(); ?></strong>
            <span>| Path: </span><strong><?php echo htmlspecialchars($dir); ?></strong>
        </div>
    </div>

    <div class="breadcrumb">
        <?php
        $parts = explode('/', trim($dir, '/'));
        $path = '';
        echo '<a href="?dir=/">🏠 Root</a>';
        foreach ($parts as $i => $part) {
            if ($part == '') continue;
            $path .= '/' . $part;
            echo '<span class="separator">/</span><a href="?dir=' . urlencode($path) . '">' . htmlspecialchars($part) . '</a>';
        }
        ?>
    </div>

    <div class="container">
        <div class="toolbar">
            <div class="upload-wrapper">
                <button class="btn btn-success">📤 Upload File</button>
                <input type="file" name="upload" onchange="this.form.submit()">
            </div>
            <form method="post" style="display:inline;" onsubmit="return confirmCreateFile()">
                <button type="button" class="btn btn-success" onclick="showCreateModal()">📄 New File</button>
            </form>
            <button class="btn btn-success" onclick="showCreateFolderModal()">📁 New Folder</button>
            <button class="btn btn-warning" onclick="location.reload()">🔄 Refresh</button>
        </div>

        <form method="post" enctype="multipart/form-data" id="upload_form" style="display:none;"></form>

        <!-- Folders Section -->
        <?php if (!empty($folders)): ?>
        <div class="section-title">
            📁 Folders (<?php echo count($folders); ?>)
        </div>
        <div class="file-grid">
            <?php foreach ($folders as $folder): ?>
            <div class="file-card" onclick="location.href='?dir=<?php echo urlencode($folder['path']); ?>'">
                <div class="file-card-icon">📁</div>
                <div class="file-card-info">
                    <div class="file-card-name"><?php echo htmlspecialchars($folder['name']); ?></div>
                    <div class="file-card-meta">Perm: <?php echo $folder['perm']; ?></div>
                </div>
                <div class="file-card-actions">
                    <button class="card-action-btn" onclick="event.stopPropagation(); showRenameModal('<?php echo urlencode($folder['path']); ?>', '<?php echo htmlspecialchars($folder['name']); ?>')">✏️</button>
                    <button class="card-action-btn" onclick="event.stopPropagation(); deleteFile('<?php echo urlencode($folder['path']); ?>', '<?php echo htmlspecialchars($folder['name']); ?>')">🗑️</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Files Section -->
        <?php if (!empty($files)): ?>
        <div class="section-title">
            📄 Files (<?php echo count($files); ?>)
        </div>
        <div class="file-grid">
            <?php foreach ($files as $file): 
                $mode = getMode($file['name']);
                $icon = getFileIcon($file['name'], false);
            ?>
            <div class="file-card" onclick="openEditor('<?php echo urlencode($file['path']); ?>', '<?php echo $mode; ?>')">
                <div class="file-card-icon"><?php echo $icon; ?></div>
                <div class="file-card-info">
                    <div class="file-card-name"><?php echo htmlspecialchars($file['name']); ?></div>
                    <div class="file-card-meta"><?php echo humanFileSize($file['size']); ?> | Perm: <?php echo $file['perm']; ?></div>
                </div>
                <div class="file-card-actions">
                    <button class="card-action-btn" onclick="event.stopPropagation(); openEditor('<?php echo urlencode($file['path']); ?>', '<?php echo $mode; ?>')">✏️</button>
                    <button class="card-action-btn" onclick="event.stopPropagation(); downloadFile('<?php echo urlencode($file['path']); ?>')">⬇️</button>
                    <button class="card-action-btn" onclick="event.stopPropagation(); showRenameModal('<?php echo urlencode($file['path']); ?>', '<?php echo htmlspecialchars($file['name']); ?>')">✏️</button>
                    <button class="card-action-btn" onclick="event.stopPropagation(); deleteFile('<?php echo urlencode($file['path']); ?>', '<?php echo htmlspecialchars($file['name']); ?>')">🗑️</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (empty($folders) && empty($files)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📂</div>
            <p>This folder is empty</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Editor Modal -->
    <div id="editorModal" class="editor-modal">
        <div class="editor-content">
            <div class="editor-header">
                <span class="editor-title" id="editorTitle">Edit File</span>
                <button class="close-btn" onclick="closeEditor()">&times;</button>
            </div>
            <div class="editor-body">
                <div id="editor"></div>
            </div>
            <div class="editor-footer">
                <form method="post" id="saveForm">
                    <input type="hidden" name="file_path" id="filePath">
                    <input type="hidden" name="save_file" value="1">
                    <button type="submit" class="btn btn-success">💾 Save Changes</button>
                </form>
                <button class="btn btn-info" onclick="copyContent()">📋 Copy</button>
                <button class="btn btn-danger" onclick="closeEditor()">❌ Close</button>
            </div>
        </div>
    </div>

    <!-- Create File Modal -->
    <div id="createFileModal" class="modal-form">
        <div class="modal-content">
            <div class="modal-title">📄 Create New File</div>
            <form method="post">
                <input type="hidden" name="create_file" value="1">
                <div class="form-group">
                    <label>File Name:</label>
                    <input type="text" name="file_path" value="<?php echo htmlspecialchars($dir); ?>/newfile.php" required>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn btn-success">📄 Create File</button>
                    <button type="button" class="btn btn-danger" onclick="closeCreateModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Folder Modal -->
    <div id="createFolderModal" class="modal-form">
        <div class="modal-content">
            <div class="modal-title">📁 Create New Folder</div>
            <form method="post">
                <input type="hidden" name="create_folder" value="1">
                <div class="form-group">
                    <label>Folder Name:</label>
                    <input type="text" name="folder_path" value="<?php echo htmlspecialchars($dir); ?>/newfolder" required>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn btn-success">📁 Create Folder</button>
                    <button type="button" class="btn btn-danger" onclick="closeCreateFolderModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rename Modal -->
    <div id="renameModal" class="modal-form">
        <div class="modal-content">
            <div class="modal-title">✏️ Rename Item</div>
            <form method="post">
                <input type="hidden" name="rename" value="1">
                <input type="hidden" name="old_path" id="renameOldPath">
                <div class="form-group">
                    <label>New Name:</label>
                    <input type="text" name="new_path" id="renameNewPath" required>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn btn-success">✏️ Rename</button>
                    <button type="button" class="btn btn-danger" onclick="closeRenameModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let editor;
        
        function initEditor() {
            editor = ace.edit("editor");
            editor.setTheme("ace/theme/monokai");
            editor.session.setMode("ace/mode/text");
            editor.setOptions({
                fontSize: "14px",
                showPrintMargin: false,
                wrap: true,
                enableBasicAutocompletion: true,
                enableLiveAutocompletion: true,
                enableSnippets: true
            });
        }
        
        function openEditor(path, mode) {
            document.getElementById('filePath').value = path;
            document.getElementById('editorTitle').innerHTML = '📝 Editing: ' + path.split('/').pop();
            
            // Load file content
            fetch('?action=view&file=' + encodeURIComponent(path))
                .then(response => response.text())
                .then(content => {
                    if (!editor) initEditor();
                    editor.setValue(content, -1);
                    editor.session.setMode('ace/mode/' + mode);
                    document.getElementById('editorModal').style.display = 'block';
                });
        }
        
        function closeEditor() {
            document.getElementById('editorModal').style.display = 'none';
        }
        
        function showCreateModal() {
            document.getElementById('createFileModal').style.display = 'flex';
        }
        
        function closeCreateModal() {
            document.getElementById('createFileModal').style.display = 'none';
        }
        
        function showCreateFolderModal() {
            document.getElementById('createFolderModal').style.display = 'flex';
        }
        
        function closeCreateFolderModal() {
            document.getElementById('createFolderModal').style.display = 'none';
        }
        
        function showRenameModal(oldPath, itemName) {
            document.getElementById('renameOldPath').value = oldPath;
            const newPath = oldPath.substring(0, oldPath.lastIndexOf('/') + 1) + itemName;
            document.getElementById('renameNewPath').value = newPath;
            document.getElementById('renameModal').style.display = 'flex';
        }
        
        function closeRenameModal() {
            document.getElementById('renameModal').style.display = 'none';
        }
        
        function deleteFile(path, name) {
            if (confirm('Are you sure you want to delete: ' + name + '?')) {
                const form = document.createElement('form');
                form.method = 'post';
                form.innerHTML = '<input type="hidden" name="delete" value="1"><input type="hidden" name="path" value="' + path + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function downloadFile(path) {
            window.location.href = '?action=download&file=' + encodeURIComponent(path);
        }
        
        function copyContent() {
            const content = editor.getValue();
            navigator.clipboard.writeText(content).then(() => {
                alert('Content copied to clipboard!');
            });
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                if (document.getElementById('editorModal').style.display === 'block') {
                    document.getElementById('saveForm').submit();
                }
            }
            if (e.key === 'Escape') {
                closeEditor();
                closeCreateModal();
                closeCreateFolderModal();
                closeRenameModal();
            }
        });
        
        // Auto-hide notifications
        setTimeout(function() {
            const notifications = document.querySelectorAll('.notification');
            notifications.forEach(n => n.style.display = 'none');
        }, 3000);
    </script>
    
    <?php
    // Handle view and download actions
    if ($action === 'view' && isset($_GET['file'])) {
        $file = realpath($_GET['file']);
        if ($file && strpos($file, $home) === 0 && is_file($file)) {
            header('Content-Type: text/plain');
            echo file_get_contents($file);
        }
        exit;
    }
    
    if ($action === 'download' && isset($_GET['file'])) {
        $file = realpath($_GET['file']);
        if ($file && strpos($file, $home) === 0 && is_file($file)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($file) . '"');
            header('Content-Length: ' . filesize($file));
            readfile($file);
        }
        exit;
    }
    ?>
</body>
</html>
                <span class="editor-title">Create New Folder</span>
                <button class="close-btn" onclick="closeCreateFolderModal()">&times;</button>
            </div>
            <div style="padding: 20px;">
                <form method="post">
                    <input type="hidden" name="create_folder" value="1">
                    <div class="form-group">
                        <label>Folder Name:</label>
                        <input type="text" name="folder_path" value="<?php echo htmlspecialchars($dir); ?>/newfolder" required>
                    </div>
                    <button type="submit" class="btn btn-success">📁 Create Folder</button>
                    <button type="button" class="btn btn-danger" onclick="closeCreateFolderModal()">Cancel</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Rename Modal -->
    <div id="renameModal" class="editor-modal">
        <div class="editor-content" style="height: auto; max-width: 600px;">
            <div class="editor-header">
                <span class="editor-title">Rename File/Folder</span>
                <button class="close-btn" onclick="closeRenameModal()">&times;</button>
            </div>
            <div style="padding: 20px;">
                <form method="post">
                    <input type="hidden" name="rename" value="1">
                    <input type="hidden" name="old_path" id="renameOldPath">
                    <div class="form-group">
                        <label>New Name:</label>
                        <input type="text" name="new_path" id="renameNewPath" required>
                    </div>
                    <button type="submit" class="btn btn-success">✏️ Rename</button>
                    <button type="button" class="btn btn-danger" onclick="closeRenameModal()">Cancel</button>
                </form>
            </div>
        </div>
    </div>

    <form id="deleteForm" method="post" style="display:none;">
        <input type="hidden" name="delete" value="1">
        <input type="hidden" name="path" id="deletePath">
    </form>

    <form id="downloadForm" method="post" style="display:none;">
        <input type="hidden" name="download" value="1">
        <input type="hidden" name="file" id="downloadFile">
    </form>

    <script>
        var editor = ace.edit("editor");
        editor.setTheme("ace/theme/monokai");
        editor.session.setMode("ace/mode/php");
        editor.setFontSize(14);
        editor.setShowPrintMargin(false);
        editor.setOptions({
            enableBasicAutocompletion: true,
            enableLiveAutocompletion: true,
            wrap: true
        });

        function openEditor(file, mode) {
            document.getElementById('editorModal').style.display = 'block';
            document.getElementById('filePath').value = decodeURIComponent(file);
            document.getElementById('editorTitle').textContent = 'Edit: ' + decodeURIComponent(file).split('/').pop();
            
            // Set editor mode
            editor.session.setMode("ace/mode/" + mode);
            
            // Load file content
            fetch('?action=view&file=' + file)
                .then(response => response.text())
                .then(content => {
                    editor.setValue(content, -1);
                });
        }

        function closeEditor() {
            document.getElementById('editorModal').style.display = 'none';
        }

        function showCreateModal() {
            document.getElementById('createFileModal').style.display = 'block';
        }

        function closeCreateModal() {
            document.getElementById('createFileModal').style.display = 'none';
        }

        function showCreateFolderModal() {
            document.getElementById('createFolderModal').style.display = 'block';
        }

        function closeCreateFolderModal() {
            document.getElementById('createFolderModal').style.display = 'none';
        }

        function showRenameModal(path, name) {
            document.getElementById('renameModal').style.display = 'block';
            document.getElementById('renameOldPath').value = decodeURIComponent(path);
            document.getElementById('renameNewPath').value = decodeURIComponent(path).replace(/\/[^\/]*$/, '/' + name);
        }

        function closeRenameModal() {
            document.getElementById('renameModal').style.display = 'none';
        }

        function deleteFile(path, name) {
            if (confirm('Are you sure you want to delete "' + name + '"?')) {
                document.getElementById('deletePath').value = decodeURIComponent(path);
                document.getElementById('deleteForm').submit();
            }
        }

        function downloadFile(path) {
            document.getElementById('downloadFile').value = decodeURIComponent(path);
            document.getElementById('downloadForm').submit();
        }

        // Auto-hide notifications
        setTimeout(function() {
            var notifications = document.querySelectorAll('.notification');
            notifications.forEach(function(notif) {
                notif.style.animation = 'slideIn 0.3s ease reverse';
                setTimeout(function() { notif.remove(); }, 300);
            });
        }, 3000);

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                if (document.getElementById('editorModal').style.display === 'block') {
                    document.getElementById('saveForm').submit();
                }
            }
            if (e.key === 'Escape') {
                closeEditor();
                closeCreateModal();
                closeCreateFolderModal();
                closeRenameModal();
            }
        });
    </script>
</body>
</html>

<?php
// Handle view action for AJAX
if ($action === 'view' && isset($_GET['file'])) {
    $file = $_GET['file'];
    if (file_exists($file) && is_readable($file)) {
        echo file_get_contents($file);
    }
    exit;
}

// Handle download action
if (isset($_POST['download'])) {
    $file = $_POST['file'];
    if (file_exists($file) && is_readable($file)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        readfile($file);
        exit;
    }
}

function humanFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
