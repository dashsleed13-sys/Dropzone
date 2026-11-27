<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#09090f">
    <meta name="description" content="DropZone - Public file sharing and downloads">
    <title>DropZone | File Hub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="ambient ambient1"></div>
<div class="ambient ambient2"></div>

<header class="navbar">
    <a href="#" class="brand">
        <span class="logo">D</span>
        DROPZONE
    </a>

    <div class="nav-right">
        <span class="status"><span class="pulse"></span> ONLINE</span>
        <button id="adminBtn" class="nav-btn">OWNER</button>
    </div>
</header>

<main>
    <section class="hero">
        <div class="tagline">YOUR FILES. YOUR SPACE.</div>
        <h1>Share without<br><span>limits.</span></h1>
        <p>Discover, download and explore files shared on DropZone.</p>

        <div class="hero-stats">
            <div class="stat">
                <strong id="fileCount">0</strong>
                <span>FILES</span>
            </div>
            <div class="stat">
                <strong>FREE</strong>
                <span>DOWNLOADS</span>
            </div>
            <div class="stat">
                <strong>PUBLIC</strong>
                <span>ACCESS</span>
            </div>
        </div>
    </section>

    <section class="toolbar">
        <div class="search-box">
            <span>⌕</span>
            <input type="search" id="search"
                   placeholder="Search files, names, descriptions...">
        </div>

        <select id="category">
            <option value="all">All files</option>
            <option value="image">Images</option>
            <option value="video">Videos</option>
            <option value="audio">Audio</option>
            <option value="document">Documents</option>
            <option value="archive">Archives</option>
            <option value="other">Other</option>
        </select>
    </section>

    <section class="file-section">
        <div class="section-heading">
            <div>
                <h2>Public Library</h2>
                <p>Files available to everyone</p>
            </div>
            <span class="library-badge">OPEN ACCESS</span>
        </div>

        <div id="fileGrid" class="file-grid"></div>
        <div id="empty" class="empty hidden">
            <div class="empty-icon">⌕</div>
            <h3>No files found</h3>
            <p>Try another search or category.</p>
        </div>
    </section>
</main>

<footer>
    <div class="footer-brand">DROPZONE</div>
    <p>Made for sharing. Built for everyone.</p>
    <p class="copyright">© <span id="year"></span> DropZone</p>
</footer>

<!-- Owner Login -->
<div class="modal hidden" id="loginModal">
    <div class="modal-box">
        <button class="close" id="closeModal">×</button>
        <div class="modal-logo">D</div>
        <h2>Owner Access</h2>
        <p>Sign in to manage your file library.</p>

        <form id="loginForm">
            <input type="password" id="password"
                   placeholder="Owner password" required>
            <button type="submit" class="primary-btn">LOGIN</button>
        </form>

        <p id="loginError" class="error"></p>
    </div>
</div>

<!-- Owner Panel -->
<div class="modal hidden" id="ownerModal">
    <div class="modal-box owner-box">
        <button class="close" id="closeOwner">×</button>

        <div class="owner-header">
            <div>
                <div class="tagline">CONTROL PANEL</div>
                <h2>Manage files</h2>
            </div>
            <span class="owner-badge">OWNER</span>
        </div>

        <div id="uploadArea" class="upload-area">
            <div class="upload-icon">↑</div>
            <h3>Drop files here</h3>
            <p>Or select files from your device</p>
            <input type="file" id="uploadInput" multiple>
            <button class="primary-btn" id="pickFiles">SELECT FILES</button>
            <div class="upload-limit">Maximum 100 MB per file</div>
        </div>

        <div id="uploadProgress" class="progress-wrap hidden">
            <div class="progress-track">
                <div id="progressBar" class="progress-bar"></div>
            </div>
            <p id="progressText">Uploading...</p>
        </div>

        <h3 class="manage-title">Published files</h3>
        <div id="manageList"></div>

        <button id="logoutBtn" class="logout-btn">LOG OUT</button>
    </div>
</div>

<div id="toast" class="toast"></div>

<script>
window.DROPZONE_CSRF = <?= json_encode(csrf_token()) ?>;
</script>
<script src="app.js"></script>
</body>
</html>
