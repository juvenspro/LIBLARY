<?php
require "../includes/auth.php";
require "../config/db.php";

// Only superadmin
if (!isSuperAdmin()) {
    header("Location: ../public/dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['students_zip'])) {
    echo "Invalid request.";
    exit();
}

$behavior = $_POST['behavior'] ?? 'upsert'; // upsert or insert

$upload = $_FILES['students_zip'];
if ($upload['error'] !== UPLOAD_ERR_OK) {
    echo "Upload error: " . $upload['error'];
    exit();
}

$tmpName = $upload['tmp_name'];

$zip = new ZipArchive();
if ($zip->open($tmpName) !== true) {
    echo "Failed to open ZIP file.";
    exit();
}

$extractDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'students_import_' . time();
mkdir($extractDir, 0755, true);
$zip->extractTo($extractDir);
$zip->close();

// Find CSV file (students.csv preferred)
$csvPath = null;
$dirIter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($extractDir));
foreach ($dirIter as $file) {
    if ($file->isFile()) {
        $name = $file->getFilename();
        if (strtolower($name) === 'students.csv') { $csvPath = $file->getPathname(); break; }
    }
}
if (!$csvPath) {
    // find any csv
    foreach ($dirIter as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'csv') { $csvPath = $file->getPathname(); break; }
    }
}

if (!$csvPath) {
    echo "CSV file not found in archive. Please include students.csv.";
    exit();
}

// The shared database bootstrap ensures the optional students.photo column exists.
// If ALTER TABLE is unavailable, imports without photos still continue normally.

$handle = fopen($csvPath, 'r');
if (!$handle) { echo "Failed to open CSV."; exit(); }

$header = fgetcsv($handle);
if (!$header) { echo "Empty CSV."; exit(); }

// Normalize header
$cols = array_map(function($c){ return strtolower(trim($c)); }, $header);

$required = ['nfc_uid','full_name','reg_number','faculty','campus','photo_filename'];
foreach ($required as $r) {
    if (!in_array($r, $cols)) {
        echo "Missing required column: $r. CSV must include: " . implode(',', $required);
        exit();
    }
}

$colIndex = array_flip($cols);

$inserted = $updated = $skipped = 0;
$errors = [];

// Prepare uploads dir
$uploadsDir = __DIR__ . '/../uploads/students';
if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);

while (($row = fgetcsv($handle)) !== false) {
    // Map columns
    $nfc = trim($row[$colIndex['nfc_uid']]);
    $name = trim($row[$colIndex['full_name']]);
    $reg = trim($row[$colIndex['reg_number']]);
    $faculty = trim($row[$colIndex['faculty']]);
    $campus = trim($row[$colIndex['campus']]);
    $photoFile = trim($row[$colIndex['photo_filename']]);

    if ($name === '' && $reg === '') { $skipped++; continue; }

    // Find existing by reg_number or nfc_uid
    $checkSql = "SELECT id FROM students WHERE reg_number = '" . mysqli_real_escape_string($conn, $reg) . "'";
    if ($nfc) {
        $checkSql = "SELECT id FROM students WHERE reg_number = '" . mysqli_real_escape_string($conn, $reg) . "' OR nfc_uid = '" . mysqli_real_escape_string($conn, $nfc) . "'";
    }
    $res = mysqli_query($conn, $checkSql);
    $exists = ($res && mysqli_num_rows($res) > 0) ? mysqli_fetch_assoc($res)['id'] : null;

    try {
        if ($exists) {
            if ($behavior === 'insert') { $skipped++; continue; }
            // update
            $sql = "UPDATE students SET 
                    nfc_uid='" . mysqli_real_escape_string($conn,$nfc) . "',
                    full_name='" . mysqli_real_escape_string($conn,$name) . "',
                    reg_number='" . mysqli_real_escape_string($conn,$reg) . "',
                    faculty='" . mysqli_real_escape_string($conn,$faculty) . "',
                    campus='" . mysqli_real_escape_string($conn,$campus) . "' 
                    WHERE id = " . (int)$exists;
            mysqli_query($conn, $sql);
            $updated++;
            $id = $exists;
        } else {
            $sql = "INSERT INTO students (nfc_uid, full_name, reg_number, faculty, campus, registered_by, registered_at, status) VALUES ('" . mysqli_real_escape_string($conn,$nfc) . "', '" . mysqli_real_escape_string($conn,$name) . "', '" . mysqli_real_escape_string($conn,$reg) . "', '" . mysqli_real_escape_string($conn,$faculty) . "', '" . mysqli_real_escape_string($conn,$campus) . "', '" . (int)($_SESSION['user_id'] ?? 0) . "', NOW(), 'active')";
            mysqli_query($conn, $sql);
            $id = mysqli_insert_id($conn);
            $inserted++;
        }

        // Handle photo if exists
        if ($photoFile) {
            // search for file in extracted dir (case-insensitive)
            $foundPhoto = null;
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($extractDir));
            foreach ($it as $f) {
                if ($f->isFile()) {
                    if (strcasecmp($f->getFilename(), $photoFile) === 0) { $foundPhoto = $f->getPathname(); break; }
                }
            }

            if ($foundPhoto) {
                $ext = pathinfo($foundPhoto, PATHINFO_EXTENSION);
                $safeReg = $reg ? preg_replace('/[^a-z0-9_-]/i','_', $reg) : 'stu_' . $id;
                $destName = $safeReg . '_' . $id . '.' . $ext;
                $destPath = $uploadsDir . DIRECTORY_SEPARATOR . $destName;
                if (@copy($foundPhoto, $destPath)) {
                    // update photo column if exists
                    mysqli_query($conn, "UPDATE students SET photo = 'uploads/students/" . mysqli_real_escape_string($conn,$destName) . "' WHERE id = " . (int)$id);
                }
            }
        }

    } catch (Exception $e) {
        $errors[] = "Row with reg={$reg} error: " . $e->getMessage();
    }
}

fclose($handle);

// Prepare a result summary
$result = [
    'inserted' => $inserted,
    'updated' => $updated,
    'skipped' => $skipped,
    'errors' => $errors,
];

// If request is AJAX, return JSON
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode($result);
    exit();
}

// Fallback: render simple HTML summary for normal POST
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Import Summary</title>
    <style>body{font-family:Arial,Helvetica,sans-serif;padding:20px;} .summary{max-width:800px;margin:0 auto;background:#fff;padding:20px;border-radius:8px;border:1px solid #eee;} .ok{color:green} .err{color:red}</style>
</head>
<body>
<div class="summary">
    <h2>Import Summary</h2>
    <p class="ok">Inserted: <?php echo $inserted; ?></p>
    <p class="ok">Updated: <?php echo $updated; ?></p>
    <p>Skipped: <?php echo $skipped; ?></p>
    <?php if (!empty($errors)): ?>
        <h3>Errors</h3>
        <ul>
        <?php foreach ($errors as $er): ?>
            <li class="err"><?php echo htmlspecialchars($er); ?></li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p style="margin-top:20px;"><a href="../public/superadmin/students.php">Back to Students</a></p>
</div>
</body>
</html>
