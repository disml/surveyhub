<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();

$userId = $_SESSION['user_id'];
$pageTitle = 'Create Survey';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title       = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;

    if (!$title) {
        flash('danger', 'Survey title is required.');
        redirect(APP_URL . '/survey_create.php');
    }

    // Insert survey
    DB::query(
        'INSERT INTO surveys (user_id, title, description, is_anonymous) VALUES (?, ?, ?, ?)',
        [$userId, $title, $description, $isAnonymous]
    );
    $surveyId = (int) DB::lastId();

    // Insert questions
    $questions = $_POST['questions'] ?? [];
    foreach ($questions as $qIndex => $q) {
        $qText     = sanitize($q['text'] ?? '');
        $qType     = in_array($q['type'] ?? '', ['radio','checkbox','text']) ? $q['type'] : 'radio';
        $qRequired = isset($q['required']) ? (int)$q['required'] : 0;
        $sortOrder = (int)$qIndex;

        if (!$qText) continue;

        DB::query(
            'INSERT INTO questions (survey_id, question_text, question_type, sort_order, is_required)
             VALUES (?, ?, ?, ?, ?)',
            [$surveyId, $qText, $qType, $sortOrder, $qRequired]
        );
        $questionId = (int) DB::lastId();

        // Insert options (for radio/checkbox)
        if ($qType !== 'text' && !empty($q['options'])) {
            $optOrder = 0;
            foreach ($q['options'] as $opt) {
                $optText = sanitize($opt);
                if (!$optText) continue;
                DB::query(
                    'INSERT INTO question_options (question_id, option_text, sort_order) VALUES (?, ?, ?)',
                    [$questionId, $optText, $optOrder++]
                );
            }
        }
    }

    // Handle file upload optional
    if (isset($_FILES['survey_file']) && $_FILES['survey_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['survey_file'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ALLOWED_EXTENSIONS) && $file['size'] <= UPLOAD_MAX_SIZE) {
            if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
            $storedName = uniqid('file_', true) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $storedName)) {
                DB::query(
                    'INSERT INTO files (user_id, survey_id, original_name, stored_name, file_type, file_size) VALUES (?,?,?,?,?,?)',
                    [$userId, $surveyId, $file['name'], $storedName, $file['type'], $file['size']]
                );
            }
        }
    }

    flash('success', 'Survey u krijua! Shto pyetje ose aktivizoje.');
    redirect(APP_URL . '/survey_edit.php?id=' . $surveyId);
}

include 'includes/header.php';
?>

<div class="page-header">
  <h1>Create New Survey</h1>
  <p>Fill in the details and add your questions below.</p>
</div>

<form method="POST" action="survey_create.php" id="survey-submit-form" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

  <div class="card" style="margin-bottom:20px">
    <div class="card-title">Survey Details</div>
    <div class="form-group">
      <label class="form-label">Title *</label>
      <input type="text" name="title" class="form-control" required maxlength="255"
             placeholder="e.g. Customer Satisfaction Survey">
    </div>
    <div class="form-group">
      <label class="form-label">Description</label>
      <textarea name="description" class="form-control" placeholder="Optional description shown to respondents..."></textarea>
    </div>
    <div class="form-check">
      <input type="checkbox" id="is_anonymous" name="is_anonymous" checked>
      <label for="is_anonymous">Allow anonymous responses (no login required)</label>
    </div>
  </div>

  <div class="card" style="margin-bottom:20px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
      <div class="card-title" style="margin:0">Questions</div>
      <button type="button" id="add-question" class="btn btn-secondary btn-sm">+ Add Question</button>
    </div>
    <div id="questions-container">
      <!-- First question pre-filled -->
      <div class="question-block" data-q="1">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
          <span class="question-handle">&#9776;</span>
          <strong>Question 1</strong>
          <button type="button" class="btn btn-sm btn-danger btn-remove-question" style="margin-left:auto">Remove</button>
        </div>
        <div class="form-group">
          <label class="form-label">Question Text *</label>
          <textarea name="questions[1][text]" class="form-control" required placeholder="Enter your question..."></textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Type</label>
            <select name="questions[1][type]" class="form-control question-type-select">
              <option value="radio">Single Choice (Radio)</option>
              <option value="checkbox">Multiple Choice (Checkbox)</option>
              <option value="text">Short Text Answer</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Required?</label>
            <select name="questions[1][required]" class="form-control">
              <option value="0">No</option>
              <option value="1">Yes</option>
            </select>
          </div>
        </div>
        <div class="options-section">
          <label class="form-label">Options</label>
          <div class="options-list">
            <div class="option-row">
              <input type="text" name="questions[1][options][]" class="form-control" placeholder="Option 1">
              <button type="button" class="btn-remove-option">&#x2715;</button>
            </div>
            <div class="option-row">
              <input type="text" name="questions[1][options][]" class="form-control" placeholder="Option 2">
              <button type="button" class="btn-remove-option">&#x2715;</button>
            </div>
          </div>
          <button type="button" class="btn btn-sm btn-secondary add-option-btn">+ Add Option</button>
        </div>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:20px">
    <div class="card-title">&#128206; Ngarko Skedar (opsionale)</div>
    <p style="font-size:13px;color:var(--muted);margin-bottom:12px">Mund të ngarkosh foto ose CSV që lidhet me këtë survey. Lejohen: <?= implode(', ', ALLOWED_EXTENSIONS) ?> — Max: 5MB</p>
    <div class="form-group">
      <label class="form-label">Zgjidh skedarin</label>
      <input type="file" name="survey_file" class="form-control" accept=".csv,.txt,.pdf,.png,.jpg,.jpeg">
    </div>
  </div>

  <div style="display:flex;gap:12px;justify-content:flex-end">
    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Create Survey &rarr;</button>
  </div>
</form>

<?php include 'includes/footer.php'; ?>
