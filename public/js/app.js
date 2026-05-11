/* public/js/app.js – SurveyHub Main JS */

// ── Navbar mobile toggle ─────────────────────────────────
$('#navToggle').on('click', function () {
    $('#navMenu').toggleClass('open');
});

// ── Auto-hide flash messages ─────────────────────────────
setTimeout(function () {
    $('#flash-msg').fadeOut(500, function () { $(this).remove(); });
}, 5000);

// ── CSRF token helper ────────────────────────────────────
function getCSRF() {
    return $('input[name="csrf_token"]').val();
}

// ── Confirm delete dialogs ───────────────────────────────
$(document).on('click', '.btn-confirm-delete', function (e) {
    if (!confirm('Are you sure you want to delete this? This action cannot be undone.')) {
        e.preventDefault();
    }
});

// ── Dynamic question builder ─────────────────────────────
var questionCount = $('.question-block').length;

$('#add-question').on('click', function () {
    questionCount++;
    var qIndex = questionCount;
    var html = `
    <div class="question-block" data-q="${qIndex}">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
        <span class="question-handle">&#9776;</span>
        <strong>Question ${qIndex}</strong>
        <button type="button" class="btn btn-sm btn-danger btn-remove-question" style="margin-left:auto">Remove</button>
      </div>
      <div class="form-group">
        <label class="form-label">Question Text *</label>
        <textarea name="questions[${qIndex}][text]" class="form-control" required placeholder="Enter your question..."></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Type</label>
          <select name="questions[${qIndex}][type]" class="form-control question-type-select">
            <option value="radio">Single Choice (Radio)</option>
            <option value="checkbox">Multiple Choice (Checkbox)</option>
            <option value="text">Short Text Answer</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Required?</label>
          <select name="questions[${qIndex}][required]" class="form-control">
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select>
        </div>
      </div>
      <div class="options-section">
        <label class="form-label">Options</label>
        <div class="options-list">
          <div class="option-row">
            <input type="text" name="questions[${qIndex}][options][]" class="form-control" placeholder="Option 1">
            <button type="button" class="btn-remove-option" title="Remove">&#x2715;</button>
          </div>
          <div class="option-row">
            <input type="text" name="questions[${qIndex}][options][]" class="form-control" placeholder="Option 2">
            <button type="button" class="btn-remove-option" title="Remove">&#x2715;</button>
          </div>
        </div>
        <button type="button" class="btn btn-sm btn-secondary add-option-btn">+ Add Option</button>
      </div>
    </div>`;
    $('#questions-container').append(html);
    renumberQuestions();
});

// Remove question
$(document).on('click', '.btn-remove-question', function () {
    $(this).closest('.question-block').remove();
    renumberQuestions();
});

// Add option row
$(document).on('click', '.add-option-btn', function () {
    var block  = $(this).closest('.question-block');
    var qIndex = block.data('q');
    var count  = block.find('.option-row').length + 1;
    var row = `<div class="option-row">
        <input type="text" name="questions[${qIndex}][options][]" class="form-control" placeholder="Option ${count}">
        <button type="button" class="btn-remove-option" title="Remove">&#x2715;</button>
    </div>`;
    block.find('.options-list').append(row);
});

// Remove option
$(document).on('click', '.btn-remove-option', function () {
    if ($(this).closest('.options-list').children().length > 1) {
        $(this).closest('.option-row').remove();
    }
});

// Hide/show options section when type = text
$(document).on('change', '.question-type-select', function () {
    var section = $(this).closest('.question-block').find('.options-section');
    section.toggle($(this).val() !== 'text');
});

function renumberQuestions() {
    $('.question-block').each(function (i) {
        $(this).find('strong').first().text('Question ' + (i + 1));
    });
}

// ── AJAX Search ──────────────────────────────────────────
var searchTimer;
$('#search-input').on('input', function () {
    clearTimeout(searchTimer);
    var q = $(this).val().trim();
    if (q.length < 2) {
        $('#search-results').html('');
        return;
    }
    searchTimer = setTimeout(function () {
        $.get('api/search.php', { q: q }, function (data) {
            var html = '';
            if (data.surveys && data.surveys.length) {
                html += '<p><strong>Surveys</strong></p>';
                data.surveys.forEach(function (s) {
                    html += `<a href="survey_results.php?id=${s.survey_id}" class="search-result-item">${s.title}</a>`;
                });
            } else {
                html = '<p class="no-results">No results found.</p>';
            }
            $('#search-results').html(html);
        }, 'json');
    }, 300);
});

// Close search results on outside click
$(document).on('click', function (e) {
    if (!$(e.target).closest('#search-wrap').length) {
        $('#search-results').html('');
    }
});

// ── Survey form validation ───────────────────────────────
$('#survey-submit-form').on('submit', function (e) {
    var valid = true;
    $('.question-block').each(function () {
        var type = $(this).find('.question-type-select').val();
        var text = $(this).find('textarea').val().trim();
        if (!text) { valid = false; }
        if (type !== 'text') {
            var options = $(this).find('.options-list input');
            var filled = 0;
            options.each(function () { if ($(this).val().trim()) filled++; });
            if (filled < 2) { valid = false; }
        }
    });
    if (!valid) {
        alert('Please fill all question texts and add at least 2 options for choice questions.');
        e.preventDefault();
    }
});

// ── PayPal SDK loader ─────────────────────────────────────
function renderPayPalButton(planType, containerId, clientId) {
    if (typeof paypal === 'undefined') {
        console.error('PayPal SDK nuk u ngarkua. Kontrol CLIENT_ID në config.php.');
        return;
    }
    paypal.Buttons({
        createOrder: function (data, actions) {
            return fetch('api/paypal_create_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ plan: planType })
            }).then(function (r) { return r.json(); })
              .then(function (d) {
                  if (d.error) {
                      alert('PayPal gabim: ' + d.error);
                      throw new Error(d.error);
                  }
                  if (!d.id) {
                      alert('PayPal nuk ktheu ID porosie. Kontrol konfigurimin e PayPal.');
                      throw new Error('No order ID returned');
                  }
                  return d.id;
              });
        },
        onApprove: function (data, actions) {
            return fetch('api/paypal_capture_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ orderID: data.orderID, plan: planType })
            }).then(function (r) { return r.json(); })
              .then(function (d) {
                  if (d.success) {
                      window.location.href = 'premium.php?success=1';
                  } else {
                      alert('Pagesa dështoi: ' + (d.error || 'Gabim i panjohur'));
                  }
              });
        },
        onError: function (err) {
            console.error('PayPal error:', err);
            alert('Gabim PayPal. Kontrol konsolën e browser-it për detaje.');
        }
    }).render('#' + containerId);
}

// ── Password strength indicator ───────────────────
$('#password').on('input', function () {
    var val = $(this).val();
    var strength = 0;
    if (val.length >= 8) strength++;
    if (/[A-Z]/.test(val)) strength++;
    if (/[0-9]/.test(val)) strength++;
    if (/[^A-Za-z0-9]/.test(val)) strength++;
    var labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
    var colors = ['', '#dc2626', '#d97706', '#16a34a', '#5046e4'];
    var $bar = $('#pwd-strength-bar');
    var $lbl = $('#pwd-strength-label');
    if ($bar.length) {
        $bar.css({ width: (strength * 25) + '%', background: colors[strength] });
        $lbl.text(labels[strength]).css('color', colors[strength]);
    }
});

// ── Drag-and-drop question reordering ─────────────
$(document).on('mousedown', '.question-handle', function () {
    var $block = $(this).closest('.question-block');
    $block.addClass('dragging');
});
$(document).on('mouseup', function () {
    $('.question-block.dragging').removeClass('dragging');
});

// ── Character counter for textarea ────────────────
$(document).on('input', 'textarea[maxlength]', function () {
    var max = $(this).attr('maxlength');
    var len = $(this).val().length;
    var $counter = $(this).siblings('.char-counter');
    if ($counter.length) {
        $counter.text(len + ' / ' + max);
        $counter.toggleClass('text-danger', len > max * 0.9);
    }
});

// ── Copy survey link to clipboard ─────────────────
$(document).on('click', '.btn-copy-link', function () {
    var url = $(this).data('url');
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function () {
            var $btn = $(this);
            $btn.text('Copied!');
            setTimeout(function () { $btn.text('Copy Link'); }, 2000);
        }.bind(this));
    } else {
        var $tmp = $('<input>').val(url).appendTo('body').select();
        document.execCommand('copy');
        $tmp.remove();
    }
});

// ── Form submit loading spinner ───────────────────
$(document).on('submit', 'form.with-loader', function () {
    var $btn = $(this).find('[type="submit"]');
    $btn.prop('disabled', true).html(
        '<span class="spinner"></span> Saving...'
    );
});
