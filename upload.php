<?php
/**
 * upload.php - File Upload Handler
 *
 * Responsibilities:
 *  1. Validate the uploaded file (type, size, presence)
 *  2. Save it to a temporary uploads/ directory
 *  3. Forward execution to analyzer.php
 *
 * On error it redirects back to index.php with ?error=<code>
 */

// ── Configuration ──────────────────────────────────────────────────────
define('UPLOAD_DIR',  __DIR__ . '/uploads/');    // where temp files are saved
define('MAX_SIZE',    5 * 1024 * 1024);          // 5 MB maximum file size
define('ALLOWED_EXT', ['txt', 'pdf']);           // permitted extensions
define('ALLOWED_MIME', [                          // permitted MIME types
  'text/plain',
  'application/pdf',
  'application/x-pdf',
]);

// ── Ensure uploads directory exists ────────────────────────────────────
if (!is_dir(UPLOAD_DIR)) {
  mkdir(UPLOAD_DIR, 0755, true);
}

// ── Helper: redirect to index with an error code ────────────────────────
function abort(string $code): never {
  header('Location: index.php?error=' . $code);
  exit;
}

// ── Only accept POST requests ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: index.php');
  exit;
}

// ── 1. Check a file was actually submitted ──────────────────────────────
if (empty($_FILES['resume']) || $_FILES['resume']['error'] === UPLOAD_ERR_NO_FILE) {
  abort('no_file');
}

$file = $_FILES['resume'];

// ── 2. Check for PHP upload errors ─────────────────────────────────────
if ($file['error'] !== UPLOAD_ERR_OK) {
  abort('upload_fail');
}

// ── 3. Validate file size ───────────────────────────────────────────────
if ($file['size'] > MAX_SIZE) {
  abort('upload_fail');   // reuse generic code; could add a 'too_large' code
}

if ($file['size'] === 0) {
  abort('empty_file');
}

// ── 4. Validate extension ───────────────────────────────────────────────
$originalName = basename($file['name']);
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

if (!in_array($ext, ALLOWED_EXT, true)) {
  abort('invalid_type');
}

// ── 5. Validate MIME type (server-side check, more reliable) ───────────
$mimeType = mime_content_type($file['tmp_name']);
if (!in_array($mimeType, ALLOWED_MIME, true)) {
  // Some systems report 'application/octet-stream' for txt files;
  // fall back to trusting the extension if MIME detection is unreliable.
  if (!($ext === 'txt' && $mimeType === 'application/octet-stream')) {
    abort('invalid_type');
  }
}

// ── 6. Move file to our uploads directory with a safe unique name ───────
// We prefix with a timestamp + random suffix to avoid name collisions and
// prevent directory traversal attacks.
$safeName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$destination = UPLOAD_DIR . $safeName;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
  abort('upload_fail');
}

// ── 7. Store metadata in session so analyzer.php can access it ──────────
session_start();
$_SESSION['uploaded_file'] = [
  'path'     => $destination,
  'name'     => $originalName,
  'size'     => $file['size'],
  'ext'      => $ext,
  'uploaded' => date('Y-m-d H:i:s'),
];

// ── 8. Hand off to the analyzer ─────────────────────────────────────────
header('Location: analyzer.php');
exit;
