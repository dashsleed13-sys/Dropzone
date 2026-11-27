<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function categorize($mime, $name) {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    if (str_starts_with($mime, 'image/')) return 'image';
    if (str_starts_with($mime, 'video/')) return 'video';
    if (str_starts_with($mime, 'audio/')) return 'audio';

    if (in_array($ext, ['zip','rar','7z','tar','gz'])) {
        return 'archive';
    }

    if (in_array($ext, [
        'pdf','doc','docx','txt','rtf','xls','xlsx',
        'ppt','pptx','odt','ods','odp'
    ])) {
        return 'document';
    }

    return 'other';
}

function safe_name($name) {
    $name = basename(str_replace('\\', '/', $name));
    $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name);
    return trim($name);
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// PUBLIC LIST
if ($action === 'list') {
    $files = read_files();

    foreach ($files as &$f) {
        unset($f['storage']);
    }

    respond([
        'files' => $files,
        'admin' => is_admin()
    ]);
}

// LOGIN
if ($action === 'login' && $method === 'POST') {
    if (!verify_csrf()) respond(['error'=>'Invalid token'],403);

    $input = json_decode(file_get_contents('php://input'), true);
    $password = $input['password'] ?? '';

    if (hash_equals(ADMIN_PASSWORD, $password)) {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        respond([
            'success'=>true,
            'csrf'=>csrf_token()
        ]);
    }

    respond(['error'=>'Incorrect password'],401);
}

// LOGOUT
if ($action === 'logout' && $method === 'POST') {
    if (!verify_csrf()) respond(['error'=>'Invalid token'],403);

    $_SESSION = [];
    session_destroy();

    respond(['success'=>true]);
}

// DOWNLOAD
if ($action === 'download') {
    $id = $_GET['id'] ?? '';
    $files = read_files();

    foreach ($files as $f) {
        if ($f['id'] === $id) {
            $path = UPLOAD_DIR . '/' . $f['storage'];

            if (!is_file($path)) {
                respond(['error'=>'File unavailable'],404);
            }

            header('Content-Type: application/octet-stream');
            header('Content-Length: ' . filesize($path));
            header('X-Content-Type-Options: nosniff');
            header(
                'Content-Disposition: attachment; filename="' .
                str_replace('"', '', $f['name']) . '"; filename*=UTF-8\'\'' .
                rawurlencode($f['name'])
            );

            readfile($path);
            exit;
        }
    }

    respond(['error'=>'File not found'],404);
}

// OWNER ACTIONS
if (in_array($action, ['upload','delete'])) {
    if (!is_admin()) respond(['error'=>'Owner login required'],403);
    if (!verify_csrf()) respond(['error'=>'Invalid token'],403);
}

// UPLOAD
if ($action === 'upload' && $method === 'POST') {
    if (empty($_FILES['files'])) {
        respond(['error'=>'No files received'],400);
    }

    $files = read_files();
    $uploaded = [];

    $blocked = [
        'php','phtml','phar','php3','php4','php5','php7','php8',
        'cgi','pl','py','sh','bat','cmd','exe','dll','msi',
        'com','scr','js','html','htm'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($_FILES['files']['name'] as $i => $original) {
        if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }

        $size = $_FILES['files']['size'][$i];

        if ($size <= 0 || $size > MAX_UPLOAD_SIZE) {
            continue;
        }

        $name = safe_name($original);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (in_array($ext, $blocked)) {
            continue;
        }

        $tmp = $_FILES['files']['tmp_name'][$i];
        $mime = $finfo->file($tmp);

        if (!$mime) continue;

        $storage = bin2hex(random_bytes(24));
        $path = UPLOAD_DIR . '/' . $storage;

        if (!move_uploaded_file($tmp, $path)) {
            continue;
        }

        $item = [
            'id' => bin2hex(random_bytes(12)),
            'name' => $name,
            'size' => $size,
            'mime' => $mime,
            'category' => categorize($mime, $name),
            'date' => date('c'),
            'storage' => $storage,
            'downloads' => 0
        ];

        $files[] = $item;
        $uploaded[] = $item['name'];
    }

    save_files($files);

    respond([
        'success'=>true,
        'uploaded'=>$uploaded
    ]);
}

// DELETE
if ($action === 'delete' && $method === 'POST') {
    $input = json_decode(file_get_contents('php://input'),true);
    $id = $input['id'] ?? '';

    $files = read_files();
    $new = [];
    $found = false;

    foreach ($files as $f) {
        if ($f['id'] === $id) {
            $found = true;
            $path = UPLOAD_DIR . '/' . $f['storage'];

            if (is_file($path)) unlink($path);
        } else {
            $new[] = $f;
        }
    }

    if (!$found) respond(['error'=>'File not found'],404);

    save_files($new);
    respond(['success'=>true]);
}

respond(['error'=>'Invalid action'],404);
