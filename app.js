
const API = "api.php";
let files = [];
let admin = false;
let csrf = window.DROPZONE_CSRF;

const $ = id => document.getElementById(id);

const icons = {
    image: "▧",
    video: "▶",
    audio: "♫",
    document: "▤",
    archive: "▣",
    other: "◈"
};

function formatSize(bytes) {
    if (bytes < 1024) return bytes + " B";
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + " KB";
    if (bytes < 1024 * 1024 * 1024)
        return (bytes / 1024 / 1024).toFixed(2) + " MB";
    return (bytes / 1024 / 1024 / 1024).toFixed(2) + " GB";
}

function formatDate(date) {
    const d = new Date(date);
    if (isNaN(d)) return "Unknown";
    return d.toLocaleDateString();
}

function toast(message) {
    const el = $("toast");
    el.textContent = message;
    el.classList.add("show");
    clearTimeout(window.toastTimer);
    window.toastTimer = setTimeout(() => el.classList.remove("show"), 2800);
}

async function request(url, options = {}) {
    const res = await fetch(url, options);
    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
        throw new Error(data.error || "Request failed");
    }

    return data;
}

async function refresh() {
    try {
        const data = await request(API + "?action=list");
        files = data.files || [];
        admin = data.admin;

        $("fileCount").textContent = files.length;
        render();
        renderManage();
    } catch (e) {
        toast("Unable to connect to the server");
    }
}

function render() {
    const search = $("search").value.toLowerCase().trim();
    const category = $("category").value;

    const filtered = files.filter(f => {
        const matchName = f.name.toLowerCase().includes(search);
        const matchCategory = category === "all" || f.category === category;
        return matchName && matchCategory;
    });

    $("fileGrid").innerHTML = "";
    $("empty").classList.toggle("hidden", filtered.length !== 0);

    filtered.forEach(f => {
        const card = document.createElement("article");
        card.className = "file-card";

        const top = document.createElement("div");
        top.className = "card-top";

        const icon = document.createElement("div");
        icon.className = "file-icon";
        icon.textContent = icons[f.category] || icons.other;

        const label = document.createElement("span");
        label.className = "category-label";
        label.textContent = (f.category || "other").toUpperCase();

        top.append(icon, label);

        const name = document.createElement("h3");
        name.className = "file-name";
        name.textContent = f.name;

        const desc = document.createElement("div");
        desc.className = "file-description";
        desc.textContent = "Public download";

        const meta = document.createElement("div");
        meta.className = "file-meta";

        const size = document.createElement("span");
        size.textContent = formatSize(f.size);

        const date = document.createElement("span");
        date.textContent = formatDate(f.date);

        meta.append(size, date);

        const btn = document.createElement("button");
        btn.className = "download-btn";
        btn.textContent = "↓ DOWNLOAD FILE";

        btn.addEventListener("click", () => {
            const a = document.createElement("a");
            a.href = API + "?action=download&id=" + encodeURIComponent(f.id);
            a.download = f.name;
            document.body.appendChild(a);
            a.click();
            a.remove();
        });

        card.append(top, name, desc, meta, btn);
        $("fileGrid").appendChild(card);
    });
}

function renderManage() {
    const list = $("manageList");
    list.innerHTML = "";

    if (!admin) return;

    files.forEach(f => {
        const row = document.createElement("div");
        row.className = "manage-item";

        const info = document.createElement("div");
        info.style.flex = "1";

        const name = document.createElement("div");
        name.className = "manage-name";
        name.textContent = f.name;

        const size = document.createElement("div");
        size.className = "manage-size";
        size.textContent = formatSize(f.size);

        info.append(name, size);

        const del = document.createElement("button");
        del.className = "delete-btn";
        del.textContent = "DELETE";

        del.onclick = async () => {
            if (!confirm("Delete this file permanently?")) return;

            try {
                await request(API + "?action=delete", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrf
                    },
                    body: JSON.stringify({ id: f.id })
                });

                toast("File deleted");
                await refresh();
            } catch (e) {
                toast(e.message);
            }
        };

        row.append(info, del);
        list.appendChild(row);
    });
}

// Modal controls
$("adminBtn").onclick = () => {
    if (admin) {
        $("ownerModal").classList.remove("hidden");
    } else {
        $("loginModal").classList.remove("hidden");
    }
};

$("closeModal").onclick = () => $("loginModal").classList.add("hidden");
$("closeOwner").onclick = () => $("ownerModal").classList.add("hidden");

$("loginModal").onclick = e => {
    if (e.target === $("loginModal")) {
        $("loginModal").classList.add("hidden");
    }
};

$("ownerModal").onclick = e => {
    if (e.target === $("ownerModal")) {
        $("ownerModal").classList.add("hidden");
    }
};

// Login
$("loginForm").onsubmit = async e => {
    e.preventDefault();

    $("loginError").textContent = "";

    try {
        const data = await request(API + "?action=login", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrf
            },
            body: JSON.stringify({
                password: $("password").value
            })
        });

        csrf = data.csrf;
        admin = true;

        $("password").value = "";
        $("loginModal").classList.add("hidden");
        $("ownerModal").classList.remove("hidden");

        await refresh();
        toast("Owner access granted");
    } catch (e) {
        $("loginError").textContent = e.message;
    }
};

// Upload
$("pickFiles").onclick = () => $("uploadInput").click();

$("uploadInput").onchange = () => {
    if ($("uploadInput").files.length) {
        upload($("uploadInput").files);
    }
};

async function upload(selected) {
    const valid = Array.from(selected);

    if (!valid.length) return;

    for (const f of valid) {
        if (f.size > 100 * 1024 * 1024) {
            toast(f.name + " exceeds 100 MB");
            return;
        }
    }

    const form = new FormData();

    valid.forEach(f => form.append("files[]", f));

    $("uploadProgress").classList.remove("hidden");
    $("progressBar").style.width = "0%";
    $("progressText").textContent = "Uploading files...";

    const xhr = new XMLHttpRequest();

    xhr.open("POST", API + "?action=upload");
    xhr.setRequestHeader("X-CSRF-TOKEN", csrf);

    xhr.upload.onprogress = e => {
        if (e.lengthComputable) {
            const pct = Math.round(e.loaded / e.total * 100);
            $("progressBar").style.width = pct + "%";
            $("progressText").textContent = pct + "% uploaded";
        }
    };

    xhr.onload = async () => {
        $("uploadProgress").classList.add("hidden");
        $("uploadInput").value = "";

        let data;
        try {
            data = JSON.parse(xhr.responseText);
        } catch {
            toast("Invalid server response");
            return;
        }

        if (xhr.status >= 200 && xhr.status < 300 && data.success) {
            toast("Upload completed");
            await refresh();
        } else {
            toast(data.error || "Upload failed");
        }
    };

    xhr.onerror = () => {
        $("uploadProgress").classList.add("hidden");
        toast("Network error");
    };

    xhr.send(form);
}

// Drag & drop
const area = $("uploadArea");

["dragenter", "dragover"].forEach(event => {
    area.addEventListener(event, e => {
        e.preventDefault();
        area.classList.add("dragging");
    });
});

["dragleave", "drop"].forEach(event => {
    area.addEventListener(event, e => {
        e.preventDefault();
        area.classList.remove("dragging");
    });
});

area.addEventListener("drop", e => {
    if (e.dataTransfer.files.length) {
        upload(e.dataTransfer.files);
    }
});

// Logout
$("logoutBtn").onclick = async () => {
    try {
        await request(API + "?action=logout", {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": csrf
            }
        });

        admin = false;
        $("ownerModal").classList.add("hidden");
        toast("Logged out");
        await refresh();
    } catch (e) {
        toast(e.message);
    }
};

// Search
$("search").addEventListener("input", render);
$("category").addEventListener("change", render);

$("year").textContent = new Date().getFullYear();

refresh();
