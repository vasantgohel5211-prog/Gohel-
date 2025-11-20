<?php
// process.php - server side processing and DB insert
// Update DB credentials if different; XAMPP default: root + empty password
$DB_HOST = '127.0.0.1';
$DB_NAME = 'company_db';
$DB_USER = 'root';
$DB_PASS = '';

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

function esc($v){ return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$errors = [];

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

// collect + trim
$employee_id = trim($_POST['employee_id'] ?? '');
$first_name  = trim($_POST['first_name'] ?? '');
$last_name   = trim($_POST['last_name'] ?? '');
$dob         = trim($_POST['dob'] ?? '');
$gender      = trim($_POST['gender'] ?? '');
$department  = trim($_POST['department'] ?? '');
$position    = trim($_POST['position'] ?? '');
$join_date   = trim($_POST['join_date'] ?? '');
$salary      = trim($_POST['salary'] ?? '');
$phone       = trim($_POST['phone'] ?? '');
$email       = trim($_POST['email'] ?? '');
$address     = trim($_POST['address'] ?? '');

// required checks
$required = [
  'Employee ID' => $employee_id,
  'First name' => $first_name,
  'Last name' => $last_name,
  'Date of birth' => $dob,
  'Gender' => $gender,
  'Department' => $department,
  'Position' => $position,
  'Joining date' => $join_date,
  'Phone' => $phone,
  'Email' => $email,
  'Address' => $address
];
foreach ($required as $k=>$v) {
  if ($v === '') $errors[] = "$k is required.";
}

// format checks
if ($employee_id !== '' && !preg_match('/^\d{5}$/', $employee_id)) $errors[] = "Employee ID must be exactly 5 digits.";
if ($phone !== '' && !preg_match('/^\d{10}$/', $phone)) $errors[] = "Phone must be exactly 10 digits.";
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email is not valid.";

// date checks (basic)
function valid_date($d){ $dt = DateTime::createFromFormat('Y-m-d',$d); return $dt && $dt->format('Y-m-d') === $d; }
if ($dob !== '' && !valid_date($dob)) $errors[] = "DOB must be YYYY-MM-DD.";
if ($join_date !== '' && !valid_date($join_date)) $errors[] = "Joining date must be YYYY-MM-DD.";

// file upload
$photo_path = null;
if (empty($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
  $errors[] = "Photo is required.";
} else {
  $f = $_FILES['photo'];
  if ($f['error'] !== UPLOAD_ERR_OK) $errors[] = "Error uploading photo.";
  else {
    if ($f['size'] > 2 * 1024 * 1024) $errors[] = "Photo must be 2MB or smaller.";
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($f['tmp_name']);
    $map = ['image/jpeg'=>'jpg','image/png'=>'png'];
    if (!isset($map[$mime])) $errors[] = "Photo must be JPG or PNG.";
    if (empty($errors)) {
      $ext = $map[$mime];
      $fname = 'emp_' . bin2hex(random_bytes(6)) . "." . $ext;
      $dest = $uploadDir . DIRECTORY_SEPARATOR . $fname;
      if (!move_uploaded_file($f['tmp_name'], $dest)) $errors[] = "Failed to save uploaded photo.";
      else $photo_path = 'uploads/' . $fname;
    }
  }
}

// If errors, show them
if (!empty($errors)) {
  // Simple result page listing errors
  ?>
  <!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Errors</title>
  <link rel="stylesheet" href="style.css"></head><body>
  <main class="wrap"><div class="card"><h2>There were problems</h2><ul style="color:#ffb4b4;"><?php foreach($errors as $e) echo '<li>'.esc($e).'</li>'; ?></ul>
  <p><a href="index.html" class="btn">Go back</a></p></div></main></body></html>
  <?php
  exit;
}

// Insert into DB
try {
  $dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";
  $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $sql = "INSERT INTO employees (employee_id,first_name,last_name,dob,gender,department,position,join_date,salary,phone,email,address,photo_path)
          VALUES (:employee_id,:first_name,:last_name,:dob,:gender,:department,:position,:join_date,:salary,:phone,:email,:address,:photo_path)";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([
    ':employee_id'=>$employee_id,
    ':first_name'=>$first_name,
    ':last_name'=>$last_name,
    ':dob'=>$dob,
    ':gender'=>$gender,
    ':department'=>$department,
    ':position'=>$position,
    ':join_date'=>$join_date,
    ':salary'=> $salary === '' ? null : $salary,
    ':phone'=>$phone,
    ':email'=>$email,
    ':address'=>$address,
    ':photo_path'=>$photo_path
  ]);
  // Success page
  ?>
  <!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Success</title>
  <link rel="stylesheet" href="style.css"></head><body>
  <main class="wrap"><div class="card"><h2>Employee registered</h2>
  <p>Employee <strong><?php echo esc($employee_id . ' — ' . $first_name . ' ' . $last_name); ?></strong> was added successfully.</p>
  <?php if ($photo_path): ?><p><img src="<?php echo esc($photo_path); ?>" style="max-width:200px;border-radius:8px"></p><?php endif; ?>
  <p style="margin-top:12px"><a href="index.html" class="btn">Register another</a>
  <a href="http://localhost/phpmyadmin" class="btn ghost" style="margin-left:8px">Open phpMyAdmin</a></p>
  </div></main></body></html>
  <?php
} catch (Exception $e) {
  // show DB error
  ?>
  <!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Error</title>
  <link rel="stylesheet" href="style.css"></head><body>
  <main class="wrap"><div class="card"><h2>Database error</h2>
  <p style="color:#ffd2d2"><?php echo esc($e->getMessage()); ?></p>
  <p><a href="index.html" class="btn">Go back</a></p></div></main></body></html>
  <?php
}
