<!DOCTYPE html>
<html lang="en">
<head>
  <!--
    index.html - Resume Upload Page
    The entry point of the Resume Analyzer application.
    Handles file selection and form submission to upload.php
  -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resume Analyzer &amp; Skill Recommender</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page-wrap">

  <!-- ── Site Header ──────────────────────────────────────────────── -->
  <header class="site-header fade-up">
    <div class="logo-mark">📄</div>
    <h1>Resume <span>Analyzer</span></h1>
    <p>Upload your resume and instantly discover which tech roles you match, what skills you have, and what to learn next.</p>
  </header>

  <!-- ── Error message (shown if PHP redirects back with ?error=) ── -->
  <?php if (isset($_GET['error'])): ?>
    <div class="alert alert-error fade-up">
      ⚠️
      <?php
        // Display a friendly error message based on the error code
        $errors = [
          'no_file'      => 'No file was uploaded. Please select a .txt or .pdf file.',
          'invalid_type' => 'Invalid file type. Only .txt and .pdf files are accepted.',
          'upload_fail'  => 'File upload failed. Please try again.',
          'empty_file'   => 'The uploaded file appears to be empty.',
        ];
        $code = htmlspecialchars($_GET['error']);
        echo isset($errors[$code]) ? $errors[$code] : 'An unexpected error occurred. Please try again.';
      ?>
    </div>
  <?php endif; ?>

  <!-- ── Upload Card ───────────────────────────────────────────────── -->
  <div class="upload-card fade-up fade-up-1">

    <!-- The form posts to upload.php using multipart encoding for file upload -->
    <form action="upload.php" method="POST" enctype="multipart/form-data" id="uploadForm">

      <!-- Drop Zone – clicking anywhere triggers the hidden file input -->
      <div class="drop-zone" id="dropZone">
        <input
          type="file"
          name="resume"
          id="resumeInput"
          accept=".txt,.pdf"
          required
        >
        <span class="drop-icon">📂</span>
        <h3>Drop your resume here</h3>
        <p>or click to browse your files</p>
        <div class="formats">
          <span class="format-badge">PDF</span>
          <span class="format-badge">TXT</span>
        </div>
      </div>

      <!-- File preview – shown after a file is selected -->
      <div class="file-preview" id="filePreview">
        <span class="file-icon" id="previewIcon">📄</span>
        <div class="file-info">
          <div class="file-name" id="previewName">—</div>
          <div class="file-size" id="previewSize">—</div>
        </div>
        <button type="button" class="remove-btn" id="removeBtn" title="Remove file">✕</button>
      </div>

      <!-- Submit button – disabled until a file is chosen -->
      <button type="submit" class="btn-analyze" id="analyzeBtn" disabled>
        Analyze Resume →
      </button>

    </form>
  </div>

  <!-- ── How it works ─────────────────────────────────────────────── -->
  <div style="margin-top:48px;" class="fade-up fade-up-2">
    <div class="section-heading"><span class="dot"></span> How It Works</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;">

      <?php
        // Simple "steps" data rendered as cards
        $steps = [
          ['📤', 'Upload',  'Drop your resume (.txt or .pdf) into the box above.'],
          ['🔍', 'Extract', 'We scan the text for known technical skills automatically.'],
          ['📊', 'Compare', 'Your skills are matched against 8 popular tech job roles.'],
          ['✅', 'Results', 'See your match %, missing skills, and what to learn next.'],
        ];
        foreach ($steps as $i => [$icon, $title, $desc]):
      ?>
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);padding:20px 18px;">
          <div style="font-size:26px;margin-bottom:10px;"><?= $icon ?></div>
          <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:14px;margin-bottom:6px;">
            <?= $i+1 ?>. <?= $title ?>
          </div>
          <div style="font-size:13px;color:var(--text-muted);"><?= $desc ?></div>
        </div>
      <?php endforeach; ?>

    </div>
  </div>

  <!-- ── Footer ───────────────────────────────────────────────────── -->
  <footer class="site-footer">
    Resume Analyzer &amp; Skill Recommender &mdash; runs locally on XAMPP / WAMP
  </footer>

</div><!-- /.page-wrap -->

<!-- ── JavaScript: drag-and-drop + file preview ──────────────────── -->
<script>
  const input      = document.getElementById('resumeInput');
  const dropZone   = document.getElementById('dropZone');
  const preview    = document.getElementById('filePreview');
  const previewName= document.getElementById('previewName');
  const previewSize= document.getElementById('previewSize');
  const previewIcon= document.getElementById('previewIcon');
  const removeBtn  = document.getElementById('removeBtn');
  const analyzeBtn = document.getElementById('analyzeBtn');
  const form       = document.getElementById('uploadForm');

  // Format bytes into human-readable size string
  function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
  }

  // Show file info in the preview strip
  function showPreview(file) {
    previewName.textContent = file.name;
    previewSize.textContent = formatBytes(file.size) + ' · ' + file.type;
    previewIcon.textContent = file.name.endsWith('.pdf') ? '📕' : '📝';
    preview.classList.add('show');
    analyzeBtn.disabled = false;
  }

  // Clear the selected file
  function clearFile() {
    input.value = '';
    preview.classList.remove('show');
    analyzeBtn.disabled = true;
  }

  // Listen for file input change
  input.addEventListener('change', () => {
    if (input.files.length) showPreview(input.files[0]);
  });

  // Remove button
  removeBtn.addEventListener('click', clearFile);

  // Drag-over styling
  dropZone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropZone.classList.add('drag-over');
  });

  dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));

  // Drop event
  dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    const file = e.dataTransfer.files[0];
    if (!file) return;

    // Validate type client-side before server validation
    const ext = file.name.split('.').pop().toLowerCase();
    if (ext !== 'txt' && ext !== 'pdf') {
      alert('Only .txt and .pdf files are accepted.');
      return;
    }

    // Assign the dropped file to the input element using DataTransfer API
    const dt = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
    showPreview(file);
  });

  // Show spinner on form submit
  form.addEventListener('submit', () => {
    analyzeBtn.textContent = 'Analyzing…';
    analyzeBtn.disabled = true;
  });
</script>

</body>
</html>
