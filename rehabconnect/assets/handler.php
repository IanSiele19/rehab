<?php
/**
 * RehabConnect – PHP Form Handler
 * Handles login, registration, contact, and profile submissions.
 * In production, replace DB credentials and use prepared statements throughout.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

// ── DB Config ── (update for production)
define('DB_HOST', 'localhost');
define('DB_NAME', 'rehabconnect');
define('DB_USER', 'root');
define('DB_PASS', '');

// ── Helpers ──
function respond($success, $message, $data = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit();
}
function sanitize($value) {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// ── DB Connection ──
function getDB() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES => false]
        );
        return $pdo;
    } catch (PDOException $e) {
        respond(false, 'Database connection failed. Please try again later.');
    }
}

// ── Router ──
$action = sanitize($_POST['action'] ?? $_GET['action'] ?? '');

switch ($action) {
    case 'login':        handleLogin();        break;
    case 'register':     handleRegister();     break;
    case 'post_profile': handlePostProfile();  break;
    case 'contact':      handleContact();      break;
    case 'get_centers':  getCenters();         break;
    default:
        respond(false, 'Unknown action.');
}

// ── Login ──
function handleLogin() {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !validate_email($email)) respond(false, 'Invalid email address.');
    if (!$password)                          respond(false, 'Password is required.');

    // Demo mode — no DB needed for prototype
    if ($email === 'demo@rehabconnect.co.ke' && $password === 'demo1234') {
        session_start();
        $_SESSION['user_id']   = 1;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name']  = 'Demo User';
        respond(true, 'Login successful.', ['redirect' => 'skills.html']);
    }

    // Production DB lookup
    try {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            respond(false, 'Incorrect email or password.');
        }
        session_start();
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name']  = $user['name'];
        respond(true, 'Login successful.', ['name' => $user['name'], 'redirect' => 'skills.html']);
    } catch (Exception $e) {
        respond(false, 'Login failed. Please try again.');
    }
}

// ── Register ──
function handleRegister() {
    $firstName = sanitize($_POST['firstName'] ?? '');
    $lastName  = sanitize($_POST['lastName']  ?? '');
    $email     = sanitize($_POST['email']     ?? '');
    $phone     = sanitize($_POST['phone']     ?? '');
    $password  = $_POST['password']  ?? '';
    $role      = sanitize($_POST['role']      ?? 'member');

    if (!$firstName)              respond(false, 'First name is required.');
    if (!$lastName)               respond(false, 'Last name is required.');
    if (!validate_email($email))  respond(false, 'Invalid email address.');
    if (strlen($password) < 8)    respond(false, 'Password must be at least 8 characters.');
    if (!in_array($role, ['member','employer','counselor'])) $role = 'member';

    try {
        $pdo  = getDB();
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $check->execute([$email]);
        if ($check->fetch()) respond(false, 'An account with this email already exists.');

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare(
            "INSERT INTO users (first_name, last_name, email, phone, password_hash, role, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([$firstName, $lastName, $email, $phone, $hash, $role]);
        respond(true, 'Account created successfully! Please check your email to verify.', ['redirect' => 'login.html']);
    } catch (Exception $e) {
        respond(false, 'Registration failed. Please try again.');
    }
}

// ── Post Profile / CV ──
function handlePostProfile() {
    session_start();
    $name      = sanitize($_POST['name']      ?? '');
    $title     = sanitize($_POST['title']     ?? '');
    $skills    = sanitize($_POST['skills']    ?? '');
    $bio       = sanitize($_POST['bio']       ?? '');
    $email     = sanitize($_POST['email']     ?? '');
    $available = (int)($_POST['available']    ?? 1);

    if (!$name || !$title || !$email) respond(false, 'Name, title and email are required.');
    if (!validate_email($email))       respond(false, 'Invalid email address.');

    // Handle CV upload
    $cvPath = null;
    if (!empty($_FILES['cv']['name'])) {
        $allowed = ['pdf', 'doc', 'docx'];
        $ext     = strtolower(pathinfo($_FILES['cv']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) respond(false, 'CV must be a PDF, DOC, or DOCX file.');
        if ($_FILES['cv']['size'] > 5 * 1024 * 1024) respond(false, 'CV file size must be under 5MB.');
        $uploadDir = __DIR__ . '/uploads/cvs/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $filename = uniqid('cv_', true) . '.' . $ext;
        move_uploaded_file($_FILES['cv']['tmp_name'], $uploadDir . $filename);
        $cvPath = 'uploads/cvs/' . $filename;
    }

    try {
        $pdo  = getDB();
        $stmt = $pdo->prepare(
            "INSERT INTO profiles (name, title, skills, bio, email, cv_path, available, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([$name, $title, $skills, $bio, $email, $cvPath, $available]);
        respond(true, 'Profile published successfully!', ['id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        respond(false, 'Could not save profile. Please try again.');
    }
}

// ── Contact ──
function handleContact() {
    $name    = sanitize($_POST['name']    ?? '');
    $email   = sanitize($_POST['email']   ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if (!$name || !validate_email($email) || !$message) {
        respond(false, 'Name, email, and message are required.');
    }

    // In production: use PHPMailer or an SMTP service
    $to      = 'info@rehabconnect.co.ke';
    $headers = "From: {$name} <{$email}>\r\nReply-To: {$email}\r\nContent-Type: text/plain; charset=UTF-8";
    $body    = "Name: {$name}\nEmail: {$email}\nSubject: {$subject}\n\n{$message}";
    $sent    = mail($to, "RehabConnect Contact: {$subject}", $body, $headers);

    respond($sent, $sent ? 'Message sent! We will be in touch soon.' : 'Could not send message. Please email us directly.');
}

// ── Get Centers (for map) ──
function getCenters() {
    // Could fetch from DB; returning static data for demo
    $centers = [
        ['id'=>1,'name'=>'Mathare Hospital Rehab Unit','address'=>'Hospital Rd, Mathare, Nairobi','lat'=>-1.2611,'lng'=>36.8578,'nacada'=>true,'type'=>'Inpatient','phone'=>'+254 20 2712 191'],
        ['id'=>2,'name'=>'Chiromo Lane Medical Centre','address'=>'Chiromo Lane, Westlands, Nairobi','lat'=>-1.2833,'lng'=>36.7833,'nacada'=>true,'type'=>'Outpatient','phone'=>'+254 709 444 000'],
        ['id'=>3,'name'=>'Nairobi West Rehabilitation','address'=>'Nairobi West, Nairobi','lat'=>-1.3167,'lng'=>36.8167,'nacada'=>false,'type'=>'Inpatient','phone'=>'+254 722 000 000'],
        ['id'=>4,'name'=>'Mater Misericordiae Hospital','address'=>'Mater Rd, South B, Nairobi','lat'=>-1.3019,'lng'=>36.8408,'nacada'=>true,'type'=>'Both','phone'=>'+254 20 690 7000'],
        ['id'=>5,'name'=>'Pangani Recovery Centre','address'=>'Pangani, Nairobi','lat'=>-1.2750,'lng'=>36.8450,'nacada'=>true,'type'=>'Outpatient','phone'=>'+254 700 000 000'],
    ];
    respond(true, 'Centers loaded.', ['centers' => $centers]);
}

// ── SQL Schema (run once in production) ──
/*
CREATE DATABASE IF NOT EXISTS rehabconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rehabconnect;

CREATE TABLE IF NOT EXISTS users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(80)  NOT NULL,
  last_name     VARCHAR(80)  NOT NULL,
  email         VARCHAR(180) NOT NULL UNIQUE,
  phone         VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('member','employer','counselor') DEFAULT 'member',
  verified      TINYINT(1) DEFAULT 0,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS profiles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT,
  name        VARCHAR(160) NOT NULL,
  title       VARCHAR(200),
  skills      TEXT,
  bio         TEXT,
  email       VARCHAR(180),
  cv_path     VARCHAR(255),
  available   TINYINT(1) DEFAULT 1,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS centers (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(200) NOT NULL,
  address     TEXT,
  lat         DECIMAL(10,7),
  lng         DECIMAL(10,7),
  nacada      TINYINT(1) DEFAULT 0,
  type        ENUM('Inpatient','Outpatient','Both'),
  phone       VARCHAR(30),
  email       VARCHAR(180),
  description TEXT,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);
*/
?>
