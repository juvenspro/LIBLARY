<?php
require "../../includes/auth.php";

// Only superadmin
if (!isSuperAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

require "../../config/db.php";
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Import Students | Superadmin</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background: linear-gradient(180deg,#e6f6ff 0%, #dcefff 100%);padding:20px}
        .box{max-width:820px;margin:40px auto;background:#fff;padding:26px 22px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,0.06);position:relative;overflow:visible}
        h1{color:#003366;margin-bottom:10px}
        .form-group{margin-bottom:14px}
        label{display:block;font-weight:600;color:#003366;margin-bottom:6px}
        input[type=file]{padding:8px}
        select, input[type=file]{width:100%;padding:10px;border:1px solid #ccc;border-radius:6px}
        .submit-btn{background:#0066cc;color:#fff;padding:10px 14px;border-radius:8px;text-decoration:none;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:8px}
        .box .submit-btn{box-shadow:0 6px 14px rgba(0,102,204,0.12);z-index:20}
        .box .submit-btn:focus{outline:none;box-shadow:0 8px 18px rgba(0,102,204,0.18)}
        .note{font-size:13px;color:#666}
    </style>
</head>
<body>
    <div class="box">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:8px">
            <div>
                <h1 style="margin:0">📥 Bulk Import Students</h1>
                <p class="note" style="margin-top:6px">Upload a ZIP that contains <strong>students.csv</strong> (header: <em>nfc_uid,full_name,reg_number,faculty,campus,photo_filename</em>) and student photos. The importer will copy photos into <code>uploads/students/</code>.</p>
            </div>
            <div>
                <a href="students.php" class="submit-btn">← Back to Students</a>
            </div>
        </div>
        <?php $maxUpload = ini_get('upload_max_filesize'); $postMax = ini_get('post_max_size'); ?>
        <p class="note">Server upload limits: <strong><?php echo $maxUpload; ?></strong> (post_max_size <?php echo $postMax; ?>).</p>

        <form method="POST" action="../../actions/students_import.php" enctype="multipart/form-data" id="importForm">
            <div class="form-group">
                <label>ZIP File (CSV + photos)</label>
                <input type="file" id="studentsZip" name="students_zip" accept=".zip" required>
                <div id="chosenFile" style="margin-top:8px;font-size:13px;color:#444;"></div>
            </div>

            <div class="form-group">
                <label>Import Behavior</label>
                <select name="behavior">
                    <option value="upsert">Upsert (update existing by Reg No or NFC UID)</option>
                    <option value="insert">Insert only (skip existing)</option>
                </select>
            </div>

            <div style="display:flex;gap:12px;align-items:center;margin-top:8px">
                <button type="button" id="importBtn" class="submit-btn" disabled>⬆️ Upload & Import</button>
            </div>

            <div id="progressWrap" style="margin-top:12px;display:none">
                <div style="background:#eee;border-radius:6px;overflow:hidden;height:14px;">
                    <div id="progressBar" style="height:14px;width:0;background:#28a745;"></div>
                </div>
                <div id="progressText" style="font-size:13px;color:#444;margin-top:6px"></div>
            </div>

            <p style="margin-top:12px;font-size:13px;color:#666">Need a CSV template? <a href="students_template.csv" download>Download template</a></p>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const zipInput = document.getElementById('studentsZip');
            const chosen = document.getElementById('chosenFile');
            const importBtn = document.getElementById('importBtn');

            zipInput.addEventListener('change', function() {
                if (zipInput.files.length === 0) {
                    chosen.textContent = '';
                    importBtn.disabled = true;
                    return;
                }
                const f = zipInput.files[0];
                chosen.textContent = f.name + ' (' + Math.round(f.size/1024) + ' KB)';
                importBtn.disabled = false;
            });

            // AJAX upload with progress
            importBtn.addEventListener('click', function() {
                if (!confirm('Proceed with import? Ensure CSV columns match the template.')) return;
                if (zipInput.files.length === 0) return alert('Please select a ZIP file first.');

                const fd = new FormData();
                fd.append('students_zip', zipInput.files[0]);
                fd.append('behavior', document.querySelector('select[name="behavior"]').value);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', '../../actions/students_import.php', true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                document.getElementById('progressWrap').style.display = 'block';
                document.getElementById('progressBar').style.width = '0%';
                document.getElementById('progressText').textContent = 'Starting upload...';
                importBtn.disabled = true;

                xhr.upload.onprogress = function(e) {
                    if (e.lengthComputable) {
                        const pct = Math.round((e.loaded / e.total) * 100);
                        document.getElementById('progressBar').style.width = pct + '%';
                        document.getElementById('progressText').textContent = 'Uploading: ' + pct + '%';
                    }
                };

                xhr.onload = function() {
                    importBtn.disabled = false;
                    if (xhr.status >= 200 && xhr.status < 300) {
                        try {
                            const res = JSON.parse(xhr.responseText);
                            document.getElementById('progressBar').style.width = '100%';
                            document.getElementById('progressText').textContent = 'Import complete — Inserted: ' + res.inserted + ', Updated: ' + res.updated + ', Skipped: ' + res.skipped;
                            if (res.errors && res.errors.length) {
                                const errBox = document.createElement('div');
                                errBox.style.marginTop = '8px';
                                errBox.style.color = '#b71c1c';
                                errBox.innerHTML = '<strong>Errors:</strong><ul>' + res.errors.map(e => '<li>' + e.replace(/</g,'&lt;') + '</li>').join('') + '</ul>';
                                document.querySelector('.box').appendChild(errBox);
                            }
                        } catch (err) {
                            document.getElementById('progressText').textContent = 'Upload complete — server returned unexpected response.';
                            console.error(err, xhr.responseText);
                        }
                    } else {
                        document.getElementById('progressText').textContent = 'Upload failed: HTTP ' + xhr.status;
                    }
                };

                xhr.onerror = function() {
                    importBtn.disabled = false;
                    document.getElementById('progressText').textContent = 'Upload error. Check your connection and server limits.';
                };

                xhr.send(fd);
            });
        });
    </script>
        <?php include "../../includes/site_footer.php"; ?>
    </body>
    </html>
