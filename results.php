<!DOCTYPE html>
<html lang="en">
<head>
  <!--
    results.php - Analysis Results Dashboard
    Displays matched skills, missing skills, recommended skills,
    match percentages, and ranked job roles.
  -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Analysis Results — Resume Analyzer</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php
session_start();

// ── Guard: must arrive via analyzer.php ────────────────────────────────
if (empty($_SESSION['analysis'])) {
  header('Location: index.php?error=no_file');
  exit;
}

$data     = $_SESSION['analysis'];
$fileInfo = $data['fileInfo'];
$skills   = $data['extractedSkills'];   // skills found in resume
$results  = $data['results'];           // ranked role analysis array
$bestRole = !empty($results) ? $results[0] : null;

// ── Helper: colour class for progress bar ──────────────────────────────
function pctClass(int $pct): string {
  if ($pct >= 60) return 'green';
  if ($pct >= 30) return 'yellow';
  return 'red';
}

// ── Helper: rank badge class ───────────────────────────────────────────
function rankClass(int $rank): string {
  return match($rank) { 1 => 'gold', 2 => 'silver', 3 => 'bronze', default => '' };
}
?>

<div class="page-wrap">

  <!-- ── Header ─────────────────────────────────────────────────────── -->
  <header class="site-header fade-up" style="padding-bottom:32px;">
    <div class="logo-mark">📊</div>
    <h1>Analysis <span>Results</span></h1>
    <p>Here's how your resume stacks up against popular tech roles.</p>
  </header>

  <!-- ── Uploaded file meta ──────────────────────────────────────────── -->
  <div class="file-meta fade-up fade-up-1">
    <span><?= $fileInfo['ext'] === 'pdf' ? '📕' : '📝' ?></span>
    <span><strong><?= htmlspecialchars($fileInfo['name']) ?></strong></span>
    <span>·</span>
    <span><?= round($fileInfo['size'] / 1024, 1) ?> KB</span>
    <span>·</span>
    <span>Analyzed <?= htmlspecialchars($data['analyzedAt']) ?></span>
  </div>

  <!-- ── Top Stats Row ───────────────────────────────────────────────── -->
  <div class="stats-row fade-up fade-up-1">
    <div class="stat-card">
      <div class="stat-num"><?= count($skills) ?></div>
      <div class="stat-label">Skills Detected</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= count($results) ?></div>
      <div class="stat-label">Roles Compared</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $bestRole ? $bestRole['matchPct'] . '%' : '—' ?></div>
      <div class="stat-label">Best Match</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $bestRole ? count($bestRole['missing']) : '—' ?></div>
      <div class="stat-label">Skills to Gain</div>
    </div>
  </div>

  <!-- ── Best Match Banner ───────────────────────────────────────────── -->
  <?php if ($bestRole): ?>
  <div class="best-match-banner fade-up fade-up-2">
    <span class="trophy">🏆</span>
    <div class="bm-content">
      <div class="bm-label">Best Matching Role</div>
      <div class="bm-role">
        <?= htmlspecialchars($bestRole['icon']) ?>
        <?= htmlspecialchars($bestRole['name']) ?>
      </div>
      <div class="bm-desc"><?= htmlspecialchars($bestRole['description']) ?></div>
    </div>
    <div class="bm-pct"><?= $bestRole['matchPct'] ?>%</div>
  </div>
  <?php endif; ?>

  <!-- ── Extracted Skills Section ────────────────────────────────────── -->
  <div class="extracted-section fade-up fade-up-2">
    <div class="section-heading"><span class="dot"></span> Skills Detected in Your Resume</div>

    <?php if (!empty($skills)): ?>
      <div class="skill-tags">
        <?php foreach (array_unique($skills) as $skill): ?>
          <span class="skill-tag matched">✓ <?= htmlspecialchars($skill) ?></span>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        No recognisable skills were found. Make sure your resume lists technologies clearly (e.g., "Python", "MySQL", "Docker").
      </div>
    <?php endif; ?>
  </div>

  <hr class="divider">

  <!-- ── Ranked Job Roles ─────────────────────────────────────────────── -->
  <div class="fade-up fade-up-3">
    <div class="section-heading"><span class="dot"></span> All Roles — Ranked by Match</div>

    <?php foreach ($results as $rank => $role):
      $pct      = $role['matchPct'];
      $barClass = pctClass($pct);
      $rClass   = rankClass($rank + 1);
    ?>

    <div class="role-card <?= $rank === 0 ? 'top-match' : '' ?>">

      <!-- Role header -->
      <div class="role-header">
        <div class="role-title">
          <span class="rank-badge <?= $rClass ?>"><?= $rank + 1 ?></span>
          <?= htmlspecialchars($role['icon']) ?>
          <?= htmlspecialchars($role['name']) ?>
        </div>
        <div class="role-pct"><?= $pct ?>%</div>
      </div>

      <!-- Progress bar -->
      <div class="progress-track">
        <div
          class="progress-fill <?= $barClass ?>"
          style="width:0%"
          data-width="<?= $pct ?>"
        ></div>
      </div>

      <!-- Counts line -->
      <div style="font-size:13px;color:var(--text-muted);margin-bottom:10px;">
        <?= count($role['matched']) ?> / <?= $role['totalReq'] ?> required skills matched
        &mdash; <?= htmlspecialchars($role['description']) ?>
      </div>

      <!-- Detail panel (matched / missing / recommended) -->
      <div class="detail-panel">

        <!-- Matched skills -->
        <?php if (!empty($role['matched'])): ?>
          <div class="dp-label">✅ Matched Skills</div>
          <div class="skill-tags">
            <?php foreach ($role['matched'] as $s): ?>
              <span class="skill-tag matched"><?= htmlspecialchars($s) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Missing skills -->
        <?php if (!empty($role['missing'])): ?>
          <div class="dp-label" style="margin-top:12px;">❌ Missing Skills</div>
          <div class="skill-tags">
            <?php foreach ($role['missing'] as $s): ?>
              <span class="skill-tag missing"><?= htmlspecialchars($s) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Recommended skills to learn (same as missing, visually differentiated) -->
        <?php if (!empty($role['recommended'])): ?>
          <div class="dp-label" style="margin-top:12px;">💡 Recommended to Learn</div>
          <div class="skill-tags">
            <?php foreach ($role['recommended'] as $s): ?>
              <span class="skill-tag recommended">+ <?= htmlspecialchars($s) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (empty($role['missing'])): ?>
          <div style="font-size:13px;color:var(--green);margin-top:8px;">
            🎉 You have all required skills for this role!
          </div>
        <?php endif; ?>

      </div>
    </div>

    <?php endforeach; ?>
  </div>

  <!-- ── Action Bar ───────────────────────────────────────────────────── -->
  <div class="action-bar fade-up fade-up-4">
    <a href="index.php" class="btn-secondary">← Analyze Another Resume</a>
    <button
      class="btn-secondary"
      onclick="window.print()"
    >🖨 Print Results</button>
    <button
      class="btn-secondary"
      id="copyBtn"
    >📋 Copy Skills List</button>
  </div>

  <!-- ── Footer ───────────────────────────────────────────────────────── -->
  <footer class="site-footer">
    Resume Analyzer &amp; Skill Recommender &mdash; results are based on keyword matching
  </footer>

</div><!-- /.page-wrap -->

<!-- ── JavaScript: animate progress bars + copy button ──────────────── -->
<script>
  // Animate all progress bars after page load
  document.addEventListener('DOMContentLoaded', () => {

    // Use requestAnimationFrame to allow CSS transitions to fire
    requestAnimationFrame(() => {
      document.querySelectorAll('.progress-fill[data-width]').forEach(bar => {
        setTimeout(() => {
          bar.style.width = bar.dataset.width + '%';
        }, 150);
      });
    });

    // Copy extracted skills to clipboard
    const copyBtn = document.getElementById('copyBtn');
    if (copyBtn) {
      copyBtn.addEventListener('click', () => {
        // Collect all matched skill-tag texts
        const tags = [...document.querySelectorAll('.extracted-section .skill-tag')]
          .map(el => el.textContent.replace(/^✓\s*/, '').trim());

        if (tags.length === 0) {
          alert('No skills to copy.');
          return;
        }

        const text = tags.join(', ');
        navigator.clipboard.writeText(text).then(() => {
          copyBtn.textContent = '✅ Copied!';
          setTimeout(() => { copyBtn.textContent = '📋 Copy Skills List'; }, 2000);
        }).catch(() => {
          // Fallback for older browsers
          const ta = document.createElement('textarea');
          ta.value = text;
          document.body.appendChild(ta);
          ta.select();
          document.execCommand('copy');
          document.body.removeChild(ta);
          copyBtn.textContent = '✅ Copied!';
          setTimeout(() => { copyBtn.textContent = '📋 Copy Skills List'; }, 2000);
        });
      });
    }
  });
</script>

</body>
</html>
