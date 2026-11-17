<?php
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.multiselect');
$voteUrl = $this->item->id
    ? Uri::root() . 'index.php?option=com_oskarazbalsas&view=vote&id=' . (int) $this->item->id
    : '';
$pageTitle = $this->item->id ? Text::_('COM_OSKARAZBALSAS_EDIT_VOTE') : Text::_('COM_OSKARAZBALSAS_NEW_VOTE');
$pageSubtitle = Text::_('COM_OSKARAZBALSAS_VOTE_FORM_SUBTITLE');
$processReminderQueue = Factory::getApplication()->getInput()->getBool('process_reminder_queue');
$assignedVoterCount = count($this->voters ?? []);
$mailBatchDelayMinutes = max(0, (int) ceil($assignedVoterCount / 200) - 1) * 5;
$formatLocalDate = static function (mixed $value, string $format = 'Y-m-d H:i:s'): string {
    $value = trim((string) $value);
    if ($value === '' || $value === '0000-00-00 00:00:00') {
        return '';
    }
    $date = Factory::getDate($value, 'UTC');
    $date->setTimezone(new \DateTimeZone((string) Factory::getConfig()->get('offset', 'UTC')));
    return $date->format($format, true);
};
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php if ($processReminderQueue): ?>
<div id="obalsas-reminder-queue" class="alert alert-info" role="status"
     data-url="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.processReminderQueue&format=json', false); ?>">
  <strong><?= Text::_('COM_OSKARAZBALSAS_REMINDER_QUEUE_PROCESSING'); ?></strong>
  <span id="obalsas-reminder-queue-status"><?= Text::_('COM_OSKARAZBALSAS_REMINDER_QUEUE_STARTING'); ?></span>
</div>
<?php endif; ?>

<form action="<?= Route::_('index.php?option=com_oskarazbalsas&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="vote-form" class="form-validate" enctype="multipart/form-data">
<?php if ($this->item->id): $status=(string)$this->item->state; ?>
<div class="ob-controlbar obalsas-control-panel"><div class="d-flex flex-wrap align-items-center gap-2"><strong><?= Text::_('COM_OSKARAZBALSAS_CURRENT_STATE'); ?>: <?= Text::_('COM_OSKARAZBALSAS_STATE_' . strtoupper($status)); ?></strong><span class="ms-auto"></span>
<?php if (in_array($status,['draft','ready'],true)): ?>
<button class="btn btn-warning ob-btn" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_TEST'); ?>')) obalsasSubmitTask('vote.startTest')"><?= Text::_('COM_OSKARAZBALSAS_START_TEST'); ?></button>
<button class="btn btn-danger ob-btn" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_START'); ?>')) obalsasSubmitTask('vote.startOfficial')"><?= Text::_('COM_OSKARAZBALSAS_START_OFFICIAL'); ?></button>
<?php elseif (in_array($status,['active','test'],true)): ?>
<button class="btn btn-outline-primary ob-btn" type="button" onclick="obalsasSubmitTask('vote.sendReminders')"><?= Text::_(!empty($this->item->link_voting) ? 'COM_OSKARAZBALSAS_SEND_ALL_PERSONAL_LINKS' : 'COM_OSKARAZBALSAS_SEND_ALL_REMINDERS'); ?></button>
<button class="btn btn-danger ob-btn" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_PAUSE'); ?>')) obalsasSubmitTask('vote.pauseVote')"><?= Text::_('COM_OSKARAZBALSAS_PAUSE'); ?></button>
<button class="btn btn-dark ob-btn" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_FINISH'); ?>')) obalsasSubmitTask('vote.finishVote')"><?= Text::_('COM_OSKARAZBALSAS_FINISH'); ?></button>
<?php elseif ($status==='paused'): ?>
<button class="btn btn-success ob-btn" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_RESUME'); ?>')) obalsasSubmitTask('vote.resumeVote')"><?= Text::_('COM_OSKARAZBALSAS_RESUME'); ?></button>
<button class="btn btn-dark ob-btn" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_FINISH'); ?>')) obalsasSubmitTask('vote.finishVote')"><?= Text::_('COM_OSKARAZBALSAS_FINISH'); ?></button>
<?php endif; ?>
</div></div><?php endif; ?>
  <?= HTMLHelper::_('uitab.startTabSet', 'voteTab', ['active' => 'details']); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'details', Text::_('COM_OSKARAZBALSAS_TAB_DETAILS')); ?>
  <div class="ob-panel ob-form-panel">
    <?= $this->form->renderFieldset('details'); ?>
  </div>
  <?= HTMLHelper::_('uitab.endTab'); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'organization', Text::_('COM_OSKARAZBALSAS_TAB_ORGANIZATION')); ?>
  <div class="ob-panel ob-form-panel">
    <p class="text-muted mb-4"><?= Text::_('COM_OSKARAZBALSAS_ORGANIZATION_TAB_DESC'); ?></p>
    <?= $this->form->renderFieldset('organization'); ?>
    <div class="mt-3">
      <button type="button" class="btn btn-outline-primary ob-btn" onclick="obalsasSubmitTask('vote.saveOrganization')">
        <?= Text::_('COM_OSKARAZBALSAS_ORGANIZATION_SAVE'); ?>
      </button>
      <div class="form-text"><?= Text::_('COM_OSKARAZBALSAS_ORGANIZATION_SAVE_HELP'); ?></div>
    </div>
  </div>
  <?= HTMLHelper::_('uitab.endTab'); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'email', Text::_('COM_OSKARAZBALSAS_TAB_EMAIL')); ?>
  <div class="ob-panel ob-form-panel">
    <p class="text-muted mb-3"><?= Text::_('COM_OSKARAZBALSAS_EMAIL_TEMPLATE_DESC'); ?></p>
    <div class="alert <?= $assignedVoterCount > 200 ? 'alert-warning' : 'alert-info'; ?> mb-3" role="note">
      <strong><?= Text::_('COM_OSKARAZBALSAS_MAIL_BATCH_NOTICE_TITLE'); ?></strong>
      <div>
        <?= $assignedVoterCount > 200
          ? Text::sprintf('COM_OSKARAZBALSAS_MAIL_BATCH_NOTICE_LARGE', $assignedVoterCount, $mailBatchDelayMinutes)
          : Text::sprintf('COM_OSKARAZBALSAS_MAIL_BATCH_NOTICE_STANDARD', $assignedVoterCount); ?>
      </div>
    </div>
    <div class="border rounded p-3 mb-3">
      <h3 class="h6 mb-3"><?= Text::_('COM_OSKARAZBALSAS_EMAIL_TEMPLATE_LIBRARY'); ?></h3>
      <div class="row g-3">
        <div class="col-md-6">
          <label for="obalsas-email-template-select" class="form-label"><?= Text::_('COM_OSKARAZBALSAS_EMAIL_TEMPLATE_SELECT'); ?></label>
          <select id="obalsas-email-template-select" class="form-select">
            <option value="">—</option>
            <?php foreach ($this->emailTemplates as $template): ?>
              <option value="<?= (int) $template->id; ?>" <?= (int) ($this->item->email_template_id ?? 0) === (int) $template->id ? 'selected' : ''; ?>><?= htmlspecialchars($template->name, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label for="obalsas-email-template-name" class="form-label"><?= Text::_('COM_OSKARAZBALSAS_EMAIL_TEMPLATE_NAME'); ?></label>
          <div class="input-group">
            <input type="text" class="form-control" id="obalsas-email-template-name" name="email_template_name">
            <button type="button" class="btn btn-outline-primary" id="obalsas-save-email-template">
              <?= Text::_('COM_OSKARAZBALSAS_EMAIL_TEMPLATE_SAVE'); ?>
            </button>
          </div>
          <div class="form-text"><?= Text::_('COM_OSKARAZBALSAS_EMAIL_TEMPLATE_SAVE_HELP'); ?></div>
        </div>
      </div>
    </div>
    <div class="obalsas-email-placeholders">
      <strong><?= Text::_('COM_OSKARAZBALSAS_EMAIL_PLACEHOLDERS'); ?></strong>
      <span class="small text-muted"><?= Text::_('COM_OSKARAZBALSAS_EMAIL_PLACEHOLDERS_HELP'); ?></span>
      <div class="d-flex flex-wrap gap-2 mt-2">
        <?php
        $emailPlaceholders = [
            '{voter_name}'       => 'COM_OSKARAZBALSAS_PLACEHOLDER_VOTER_NAME',
            '{vote_title}'       => 'COM_OSKARAZBALSAS_PLACEHOLDER_VOTE_TITLE',
            '{vote_url}'         => 'COM_OSKARAZBALSAS_PLACEHOLDER_VOTE_URL',
            '{organization_name}' => 'COM_OSKARAZBALSAS_PLACEHOLDER_ORGANIZATION',
            '{starts_at}'        => 'COM_OSKARAZBALSAS_PLACEHOLDER_STARTS_AT',
            '{ends_at}'          => 'COM_OSKARAZBALSAS_PLACEHOLDER_ENDS_AT',
            '{chairman}'         => 'COM_OSKARAZBALSAS_PLACEHOLDER_CHAIRMAN',
            '{secretary}'        => 'COM_OSKARAZBALSAS_PLACEHOLDER_SECRETARY',
            '{meeting_place}'    => 'COM_OSKARAZBALSAS_PLACEHOLDER_MEETING_PLACE',
        ];
        ?>
        <?php foreach ($emailPlaceholders as $placeholder => $labelKey): ?>
          <button
            type="button"
            class="obalsas-placeholder-button"
            data-placeholder="<?= htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8'); ?>"
            title="<?= htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8'); ?>"
          >
            <?= Text::_($labelKey); ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
    <div id="obalsas-email-fields">
      <?= $this->form->renderFieldset('email'); ?>
    </div>
  </div>
  <?= HTMLHelper::_('uitab.endTab'); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'questions', Text::_('COM_OSKARAZBALSAS_TAB_QUESTIONS')); ?>
  <div class="ob-panel ob-form-panel">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <div>
        <h3 class="h5 mb-1"><?= Text::_('COM_OSKARAZBALSAS_QUESTIONS'); ?></h3>
        <p class="text-muted mb-0"><?= Text::_('COM_OSKARAZBALSAS_QUESTIONS_DESC'); ?></p>
      </div>
      <button type="button" class="btn btn-primary ms-auto" id="obalsas-add-question"><?= Text::_('COM_OSKARAZBALSAS_ADD_QUESTION'); ?></button>
    </div>
    <div id="obalsas-questions">
      <?php foreach ($this->questions as $questionIndex => $question): ?>
        <div class="ob-question obalsas-question" data-question-index="<?= (int) $questionIndex; ?>" data-question-id="<?= (int) $question->id; ?>">
          <div class="ob-question__head d-flex align-items-center gap-2">
            <?php
            $questionTitle = trim((string) ($question->title ?? ''));
            $questionHeading = $questionTitle !== ''
                ? ($questionIndex + 1) . '. ' . $questionTitle
                : Text::sprintf('COM_OSKARAZBALSAS_QUESTION_FALLBACK', $questionIndex + 1);
            ?>
            <strong class="obalsas-question-number"><?= htmlspecialchars($questionHeading, ENT_QUOTES, 'UTF-8'); ?></strong>
            <?php $questionVotingState = (string) ($question->voting_state ?? 'waiting'); ?>
            <span class="badge bg-secondary"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_STATE_' . strtoupper($questionVotingState)); ?></span>
            <div class="ms-auto d-flex gap-2 obalsas-manual-question-controls">
              <?php if ($questionVotingState === 'waiting'): ?>
                <button type="button" class="btn btn-sm btn-success obalsas-question-task" data-task="vote.startQuestion" data-confirm="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_CONFIRM_QUESTION_START'), ENT_QUOTES, 'UTF-8'); ?>" data-question-id="<?= (int) $question->id; ?>"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_START'); ?></button>
              <?php elseif ($questionVotingState === 'active'): ?>
                <button type="button" class="btn btn-sm btn-warning obalsas-question-task" data-task="vote.pauseQuestion" data-confirm="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_CONFIRM_QUESTION_PAUSE'), ENT_QUOTES, 'UTF-8'); ?>" data-question-id="<?= (int) $question->id; ?>"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_PAUSE'); ?></button>
                <button type="button" class="btn btn-sm btn-dark obalsas-question-task" data-task="vote.finishQuestion" data-confirm="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_CONFIRM_QUESTION_FINISH'), ENT_QUOTES, 'UTF-8'); ?>" data-question-id="<?= (int) $question->id; ?>"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_FINISH'); ?></button>
              <?php elseif ($questionVotingState === 'paused'): ?>
                <button type="button" class="btn btn-sm btn-success obalsas-question-task" data-task="vote.resumeQuestion" data-confirm="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_CONFIRM_QUESTION_RESUME'), ENT_QUOTES, 'UTF-8'); ?>" data-question-id="<?= (int) $question->id; ?>"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_RESUME'); ?></button>
                <button type="button" class="btn btn-sm btn-dark obalsas-question-task" data-task="vote.finishQuestion" data-confirm="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_CONFIRM_QUESTION_FINISH'), ENT_QUOTES, 'UTF-8'); ?>" data-question-id="<?= (int) $question->id; ?>"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_FINISH'); ?></button>
              <?php endif; ?>
            </div>
            <?php if ($questionVotingState !== 'finished'): ?><button type="button" class="btn btn-sm btn-outline-danger obalsas-remove-question"><?= Text::_('COM_OSKARAZBALSAS_REMOVE_QUESTION'); ?></button><?php endif; ?>
          </div>
          <div class="ob-question__body">
            <div class="mb-3">
              <label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TITLE'); ?></label>
              <input type="text" class="form-control obalsas-question-title" name="questions[<?= (int) $questionIndex; ?>][title]" value="<?= htmlspecialchars($question->title, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><?= Text::_('JGLOBAL_DESCRIPTION'); ?></label>
              <textarea class="form-control obalsas-question-description" rows="3" name="questions[<?= (int) $questionIndex; ?>][description]"><?= htmlspecialchars((string) $question->description, ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-md-4">
                <label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE'); ?></label>
                <select class="form-select obalsas-question-type" name="questions[<?= (int) $questionIndex; ?>][question_type]">
                  <option value="single" <?= $question->question_type === 'single' ? 'selected' : ''; ?>><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_SINGLE'); ?></option>
                  <option value="multiple" <?= $question->question_type === 'multiple' ? 'selected' : ''; ?>><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_MULTIPLE'); ?></option>
                  <option value="candidate_election" <?= $question->question_type === 'candidate_election' ? 'selected' : ''; ?>><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_CANDIDATE_ELECTION'); ?></option>
                  <option value="candidate_ranking" <?= $question->question_type === 'candidate_ranking' ? 'selected' : ''; ?>><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_CANDIDATE_RANKING'); ?></option>
                </select>
                <div class="form-text obalsas-question-type-help"></div>
              </div>
              <div class="col-md-2">
                <label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_MIN_CHOICES'); ?></label>
                <input type="number" min="0" class="form-control obalsas-min" name="questions[<?= (int) $questionIndex; ?>][min_choices]" value="<?= (int) $question->min_choices; ?>">
              </div>
              <div class="col-md-2">
                <label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_MAX_CHOICES'); ?></label>
                <input type="number" min="1" class="form-control obalsas-max" name="questions[<?= (int) $questionIndex; ?>][max_choices]" value="<?= (int) $question->max_choices; ?>">
              </div>
              <div class="col-md-2 obalsas-seats-wrap <?= in_array($question->question_type, ['candidate_election', 'candidate_ranking'], true) ? '' : 'd-none'; ?>">
                <label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_SEATS_COUNT'); ?></label>
                <input type="number" min="0" class="form-control obalsas-seats" name="questions[<?= (int) $questionIndex; ?>][seats_count]" value="<?= max(0, (int) ($question->seats_count ?? 1)); ?>">
                <div class="form-text obalsas-seats-help"><?= Text::_($question->question_type === 'candidate_ranking' ? 'COM_OSKARAZBALSAS_RANKING_SEATS_COUNT_DESC' : 'COM_OSKARAZBALSAS_SEATS_COUNT_DESC'); ?></div>
              </div>
              <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-2">
                  <input type="checkbox" class="form-check-input obalsas-question-required" value="1" name="questions[<?= (int) $questionIndex; ?>][required]" id="question-required-<?= (int) $questionIndex; ?>" <?= $question->required ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="question-required-<?= (int) $questionIndex; ?>"><?= Text::_('COM_OSKARAZBALSAS_REQUIRED_QUESTION'); ?></label>
                </div>
              </div>
            </div>
            <div class="obalsas-candidate-picker-panel border rounded p-3 mb-3 <?= in_array($question->question_type, ['candidate_election', 'candidate_ranking'], true) ? '' : 'd-none'; ?>">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <div>
                  <strong><?= Text::_('COM_OSKARAZBALSAS_BULK_SELECT_CANDIDATES'); ?></strong>
                  <div class="form-text"><?= Text::_('COM_OSKARAZBALSAS_BULK_SELECT_CANDIDATES_DESC'); ?></div>
                </div>
                <div class="d-flex flex-wrap gap-2 ms-auto">
                  <button type="button" class="btn btn-sm btn-outline-primary obalsas-select-all-candidates"><?= Text::_('COM_OSKARAZBALSAS_SELECT_ALL_CANDIDATES'); ?></button>
                  <button type="button" class="btn btn-sm btn-outline-secondary obalsas-clear-candidate-selection"><?= Text::_('COM_OSKARAZBALSAS_CLEAR_CANDIDATE_SELECTION'); ?></button>
                  <button type="button" class="btn btn-sm btn-primary obalsas-add-selected-candidates"><?= Text::_('COM_OSKARAZBALSAS_ADD_SELECTED_CANDIDATES'); ?></button>
                </div>
              </div>
              <div class="row g-2 obalsas-candidate-picker-list">
                <?php foreach ($this->candidates as $candidate): ?>
                <?php $candidateName = trim($candidate->first_name . ' ' . $candidate->last_name); ?>
                <div class="col-md-4 col-lg-3">
                  <label class="form-check border rounded p-2 h-100">
                    <input type="checkbox" class="form-check-input obalsas-candidate-picker" value="<?= (int) $candidate->id; ?>" data-candidate-name="<?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="form-check-label"><?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8'); ?></span>
                  </label>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <strong><?= Text::_('COM_OSKARAZBALSAS_ANSWER_OPTIONS'); ?></strong>
              <button type="button" class="btn btn-sm btn-outline-secondary ms-auto obalsas-template-default"><?= Text::_('COM_OSKARAZBALSAS_TEMPLATE_FOR_AGAINST_ABSTAIN'); ?></button>
              <button type="button" class="btn btn-sm btn-outline-primary obalsas-add-option"><?= Text::_('COM_OSKARAZBALSAS_ADD_OPTION'); ?></button>
            </div>
            <div class="obalsas-options">
              <?php foreach ($question->options as $optionIndex => $option): ?>
              <div class="row g-2 align-items-end mb-2 obalsas-option" data-option-index="<?= (int) $optionIndex; ?>">
                <div class="col-md-5">
                  <label class="form-label small"><?= Text::_('COM_OSKARAZBALSAS_OPTION_TITLE'); ?></label>
                  <input type="text" class="form-control obalsas-option-title" name="questions[<?= (int) $questionIndex; ?>][options][<?= (int) $optionIndex; ?>][title]" value="<?= htmlspecialchars($option->title, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-5">
                  <label class="form-label small"><?= Text::_('COM_OSKARAZBALSAS_OPTION_CANDIDATE'); ?></label>
                  <select class="form-select obalsas-candidate-select" name="questions[<?= (int) $questionIndex; ?>][options][<?= (int) $optionIndex; ?>][candidate_id]">
                    <option value="0"><?= Text::_('COM_OSKARAZBALSAS_NO_CANDIDATE'); ?></option>
                    <?php foreach ($this->candidates as $candidate): ?>
                    <option value="<?= (int) $candidate->id; ?>" <?= (int) $option->candidate_id === (int) $candidate->id ? 'selected' : ''; ?>><?= htmlspecialchars(trim($candidate->first_name . ' ' . $candidate->last_name), ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100 obalsas-remove-option"><?= Text::_('COM_OSKARAZBALSAS_REMOVE'); ?></button></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="alert alert-info mb-0 <?= $this->questions ? 'd-none' : ''; ?>" id="obalsas-no-questions"><?= Text::_('COM_OSKARAZBALSAS_NO_QUESTIONS'); ?></div>
  </div>
  <?= HTMLHelper::_('uitab.endTab'); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'voters', Text::_('COM_OSKARAZBALSAS_TAB_VOTERS')); ?>
  <?php if ($this->item->id): ?>
  <div class="ob-panel ob-form-panel ob-panel--spaced">
    <h3 class="h5 mb-3"><?= Text::_('COM_OSKARAZBALSAS_VOTING_ENVIRONMENT'); ?></h3>
    <p class="mb-2"><?= Text::_('COM_OSKARAZBALSAS_VOTING_ENVIRONMENT_DESC'); ?></p>
    <div class="input-group">
      <input type="text" class="form-control" value="<?= htmlspecialchars($voteUrl, ENT_QUOTES, 'UTF-8'); ?>" readonly id="obalsas-vote-url">
      <a class="btn btn-outline-primary ob-btn" href="<?= htmlspecialchars($voteUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?= Text::_('COM_OSKARAZBALSAS_OPEN_VOTE'); ?></a>
    </div>
  </div>
  <?php endif; ?>
  <div class="ob-panel ob-form-panel ob-panel--spaced">
    <h3 class="h5 mb-1"><?= Text::_('COM_OSKARAZBALSAS_EMAIL_PREVIEW'); ?></h3>
    <p class="text-muted small"><?= Text::_('COM_OSKARAZBALSAS_EMAIL_PREVIEW_RECIPIENT'); ?></p>
    <div class="border rounded p-3">
      <div class="mb-3">
        <strong id="obalsas-email-preview-subject"></strong>
      </div>
      <div id="obalsas-email-preview-body"></div>
    </div>
  </div>
  <div class="ob-panel ob-form-panel ob-panel--spaced">
    <?php if (!$this->item->id): ?>
      <div class="alert alert-info"><?= Text::_('COM_OSKARAZBALSAS_SAVE_BEFORE_VOTERS'); ?></div>
    <?php endif; ?>
    <?= $this->form->renderFieldset('voters'); ?>
    <?php if ($this->item->id): ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
      <button type="button" class="btn btn-primary ob-btn" id="obalsas-add-voters">
        <?= Text::_('COM_OSKARAZBALSAS_ADD_SELECTED_VOTERS'); ?>
      </button>
      <span class="text-muted"><?= Text::_('COM_OSKARAZBALSAS_ADD_VOTERS_HELP'); ?></span>
    </div>
    <div class="border-top mt-4 pt-4">
      <h4 class="h6"><?= Text::_('COM_OSKARAZBALSAS_TEMPORARY_CARDS'); ?></h4>
      <p class="text-muted small"><?= Text::_('COM_OSKARAZBALSAS_TEMPORARY_CARDS_DESC'); ?></p>
      <button type="button" class="btn btn-outline-primary ob-btn" id="obalsas-generate-temporary-voters">
        <?= Text::_('COM_OSKARAZBALSAS_GENERATE_TEMPORARY_CARDS'); ?>
      </button>
    </div>
    <?php endif; ?>
  </div>
  <?php if ($this->item->id): ?>
  <div class="ob-panel ob-form-panel">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <h3 class="h5 mb-0"><?= Text::sprintf('COM_OSKARAZBALSAS_VOTERS_LIST_COUNT', count($this->voters)); ?></h3>
      <div class="d-flex flex-wrap gap-2 ms-auto">
        <?php if (!empty($this->item->link_voting)): ?>
        <button type="button" class="btn btn-sm btn-primary" onclick="obalsasSubmitTask('vote.sendReminders')">
          <?= Text::_('COM_OSKARAZBALSAS_SEND_ALL_PERSONAL_LINKS'); ?>
        </button>
        <?php endif; ?>
        <button type="button" class="btn btn-sm btn-outline-primary" id="obalsas-remind-selected">
          <?= Text::_('COM_OSKARAZBALSAS_SEND_SELECTED_REMINDERS'); ?>
        </button>
        <button type="button" class="btn btn-sm btn-outline-danger" id="obalsas-remove-selected">
          <?= Text::_('COM_OSKARAZBALSAS_REMOVE_SELECTED_VOTERS'); ?>
        </button>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th style="width:1%" class="text-center"><input type="checkbox" class="form-check-input" id="obalsas-check-all" aria-label="<?= Text::_('JGLOBAL_CHECK_ALL'); ?>"></th>
            <th><?= Text::_('COM_OSKARAZBALSAS_VOTER_NAME'); ?></th>
            <th><?= Text::_('JGLOBAL_EMAIL'); ?></th>
            <th><?= Text::_('COM_OSKARAZBALSAS_SOURCE'); ?></th>
            <th><?= Text::_('JSTATUS'); ?></th>
            <th><?= Text::_((string) ($this->item->visibility ?? '') === 'secret'
                ? 'COM_OSKARAZBALSAS_VOTED'
                : 'COM_OSKARAZBALSAS_VOTED_AT'); ?></th>
            <th class="text-end"><?= Text::_('COM_OSKARAZBALSAS_ACTIONS'); ?></th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$this->voters): ?><tr><td colspan="7" class="text-muted"><?= Text::_('COM_OSKARAZBALSAS_NO_VOTERS'); ?></td></tr><?php endif; ?>
        <?php foreach ($this->voters as $voter): ?>
          <tr>
            <td class="text-center">
              <?php if (!$voter->voted_at): ?>
                <input type="checkbox" class="form-check-input obalsas-voter-check" name="cid[]" value="<?= (int) $voter->id; ?>">
              <?php else: ?>—<?php endif; ?>
            </td>
            <td><?= htmlspecialchars($voter->name_snapshot, ENT_QUOTES, 'UTF-8'); ?></td>
            <td>
              <?php if ($voter->source_type === 'temporary'): ?>
                <code><?= htmlspecialchars((string) $voter->temporary_login, ENT_QUOTES, 'UTF-8'); ?></code>
              <?php else: ?>
                <?= htmlspecialchars((string) $voter->email_snapshot, ENT_QUOTES, 'UTF-8'); ?>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($voter->source_type, ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?= htmlspecialchars($voter->status, ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?= $voter->voted_at
                ? ((string) ($this->item->visibility ?? '') === 'secret'
                    ? Text::_('JYES')
                    : htmlspecialchars($formatLocalDate($voter->voted_at), ENT_QUOTES, 'UTF-8'))
                : '—'; ?></td>
            <td class="text-end text-nowrap">
              <?php if (!$voter->voted_at): ?>
              <button type="button" class="btn btn-sm btn-outline-primary" onclick="obalsasSubmitTask('vote.remindVoter', {voter_id: '<?= (int) $voter->id; ?>'});"><?= Text::_('COM_OSKARAZBALSAS_SEND_REMINDER'); ?></button>
              <button type="button" class="btn btn-sm btn-outline-danger" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_DELETE_VOTER'); ?>')) { obalsasSubmitTask('vote.deleteVoter', {voter_id: '<?= (int) $voter->id; ?>'}); }"><?= Text::_('COM_OSKARAZBALSAS_REMOVE_VOTER'); ?></button>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
  <?= HTMLHelper::_('uitab.endTab'); ?>
 <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'results', Text::_('COM_OSKARAZBALSAS_TAB_RESULTS')); ?>

<div class="ob-panel ob-form-panel">
    <?php
    $statistics = $this->statistics ?? (object) [
        'eligible'         => 0,
        'voted'            => 0,
        'not_voted'        => 0,
        'participation'    => 0,
        'quorum_required'  => false,
        'quorum_count'     => 0,
        'quorum_reached'   => false,
        'questions'        => [],
    ];

    $resultState = (string) ($this->item->state ?? 'draft');
    ?>
    <?php if ($resultState === 'finished'): ?>
        <div class="d-flex justify-content-end mb-3">
            <a
                class="btn btn-primary ob-btn"
                href="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.downloadProtocol&id=' . (int) $this->item->id . '&' . Session::getFormToken() . '=1'); ?>"
            >
                <?= Text::_('COM_OSKARAZBALSAS_DOWNLOAD_PROTOCOL'); ?>
            </a>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="text-muted small mb-1">
                    <?= Text::_('COM_OSKARAZBALSAS_RESULTS_STATUS'); ?>
                </div>

                <strong>
                    <?= Text::_('COM_OSKARAZBALSAS_STATE_' . strtoupper($resultState)); ?>
                </strong>
            </div>
        </div>

        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="text-muted small mb-1">
                    <?= Text::_('COM_OSKARAZBALSAS_RESULTS_QUORUM'); ?>
                </div>

                <?php if ($statistics->quorum_required): ?>
                    <?php if ($statistics->quorum_reached): ?>
                        <span class="badge bg-success">
                            <?= Text::_('COM_OSKARAZBALSAS_QUORUM_REACHED'); ?>
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger">
                            <?= Text::_('COM_OSKARAZBALSAS_QUORUM_NOT_REACHED'); ?>
                        </span>
                    <?php endif; ?>

                    <div class="mt-2">
                        <strong>
                            <?= (int) $statistics->voted; ?>
                            /
                            <?= (int) $statistics->quorum_count; ?>
                        </strong>
                    </div>
                <?php else: ?>
                    <strong>
                        <?= Text::_('COM_OSKARAZBALSAS_RESULTS_QUORUM_NOT_REQUIRED'); ?>
                    </strong>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="text-muted small mb-1">
                    <?= Text::_('COM_OSKARAZBALSAS_RESULTS_PARTICIPATION'); ?>
                </div>

                <strong>
                    <?= number_format((float) $statistics->participation, 2, ',', ' '); ?>%
                </strong>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="text-muted small mb-1">
                    <?= Text::_('COM_OSKARAZBALSAS_ELIGIBLE_VOTERS'); ?>
                </div>

                <strong class="fs-3">
                    <?= (int) $statistics->eligible; ?>
                </strong>
            </div>
        </div>

        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="text-muted small mb-1">
                    <?= Text::_('COM_OSKARAZBALSAS_ALREADY_VOTED'); ?>
                </div>

                <strong class="fs-3">
                    <?= (int) $statistics->voted; ?>
                </strong>
            </div>
        </div>

        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="text-muted small mb-1">
                    <?= Text::_('COM_OSKARAZBALSAS_NOT_VOTED'); ?>
                </div>

                <strong class="fs-3">
                    <?= (int) $statistics->not_voted; ?>
                </strong>
            </div>
        </div>
    </div>
</div>
<hr class="my-4">

<?php foreach ($statistics->questions as $question): ?>
<div class="card mb-4">

    <div class="card-header">
        <strong><?= htmlspecialchars($question->title, ENT_QUOTES, 'UTF-8'); ?></strong>
        <?php if (!empty($question->voting_started_at) || !empty($question->voting_finished_at)): ?>
        <div class="small text-muted mt-1">
            <?= Text::_('COM_OSKARAZBALSAS_QUESTION_VOTING_PERIOD'); ?>:
            <?= !empty($question->voting_started_at) ? HTMLHelper::_('date', $question->voting_started_at, 'Y-m-d H:i:s') : '—'; ?>
            –
            <?= !empty($question->voting_finished_at) ? HTMLHelper::_('date', $question->voting_finished_at, 'Y-m-d H:i:s') : '—'; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="card-body p-0">

        <table class="table table-striped table-hover mb-0">

            <thead>
                <tr>
                    <?php if (in_array((string) ($question->question_type ?? ''), ['candidate_election', 'candidate_ranking'], true)): ?>
                    <th width="80" class="text-center"><?= Text::_('COM_OSKARAZBALSAS_RANK'); ?></th>
                    <?php endif; ?>
                    <th><?= Text::_('COM_OSKARAZBALSAS_OPTION'); ?></th>
                    <th width="120" class="text-center"><?= Text::_('COM_OSKARAZBALSAS_VOTES'); ?></th>
                    <th width="140" class="text-center">%</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($question->results as $result): ?>

                <tr class="<?= !empty($result->winner) ? 'table-success' : ''; ?> <?= !empty($result->separator_before) ? 'border-top border-3' : ''; ?>">

                    <?php if (in_array((string) ($question->question_type ?? ''), ['candidate_election', 'candidate_ranking'], true)): ?>
                    <td class="text-center align-middle"><strong><?= (int) ($result->rank ?? 0); ?></strong></td>
                    <?php endif; ?>

                    <td>

                        <div class="d-flex align-items-center gap-2">

                            <span><?= htmlspecialchars($result->title, ENT_QUOTES, 'UTF-8'); ?></span>

                            <?php if (!empty($result->winner)): ?>
                                <span class="badge bg-success">
                                    <?= Text::_('COM_OSKARAZBALSAS_ELECTED'); ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($result->boundary_tie)): ?>
                                <span class="badge bg-warning text-dark"><?= Text::_('COM_OSKARAZBALSAS_BOUNDARY_TIE'); ?></span>
                            <?php endif; ?>

                        </div>

                        <div class="progress mt-2" style="height:8px;">
                            <div class="progress-bar<?= !empty($result->winner) ? ' bg-success' : ''; ?>" style="width:<?= (float) $result->percent; ?>%"></div>
                        </div>

                    </td>

                    <td class="text-center align-middle">
                        <strong><?= (int) $result->votes; ?> <?= (string) ($question->question_type ?? '') === 'candidate_ranking' ? Text::_('COM_OSKARAZBALSAS_POINTS_SHORT') : ''; ?></strong>
                    </td>

                    <td class="text-center align-middle">
                        <?= number_format((float) $result->percent, 2, ',', ' '); ?>%
                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

            <tfoot>

                <tr>
                    <?php if (in_array((string) ($question->question_type ?? ''), ['candidate_election', 'candidate_ranking'], true)): ?><th></th><?php endif; ?>

                    <th><?= Text::_('COM_OSKARAZBALSAS_TOTAL'); ?></th>

                    <th class="text-center">
                        <?= (int) $question->total_votes; ?>
                    </th>

                    <th></th>

                </tr>

            </tfoot>

        </table>

    </div>

</div>
<?php endforeach; ?>
<?= HTMLHelper::_('uitab.endTab'); ?>
  <?= HTMLHelper::_('uitab.endTabSet'); ?>
  <input type="hidden" name="task" value="">
  <input type="hidden" name="vote_id" value="<?= (int) $this->item->id; ?>">
  <input type="hidden" name="voter_id" value="0">
  <input type="hidden" name="question_id" value="0">
  <?= HTMLHelper::_('form.token'); ?>
</form>
<template id="obalsas-question-template">
  <div class="ob-question obalsas-question" data-question-index="__Q__" data-question-id="0">
    <div class="ob-question__head d-flex align-items-center gap-2"><strong class="obalsas-question-number"></strong><div class="ms-auto obalsas-manual-question-controls"><span class="small text-muted"><?= Text::_('COM_OSKARAZBALSAS_SAVE_BEFORE_ACTION'); ?></span></div><button type="button" class="btn btn-sm btn-outline-danger obalsas-remove-question"><?= Text::_('COM_OSKARAZBALSAS_REMOVE_QUESTION'); ?></button></div>
    <div class="ob-question__body">
      <div class="mb-3"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TITLE'); ?></label><input type="text" class="form-control obalsas-question-title" name="questions[__Q__][title]" required></div>
      <div class="mb-3"><label class="form-label"><?= Text::_('JGLOBAL_DESCRIPTION'); ?></label><textarea class="form-control obalsas-question-description" rows="3" name="questions[__Q__][description]"></textarea></div>
      <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE'); ?></label><select class="form-select obalsas-question-type" name="questions[__Q__][question_type]"><option value="single"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_SINGLE'); ?></option><option value="multiple"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_MULTIPLE'); ?></option><option value="candidate_election"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_CANDIDATE_ELECTION'); ?></option><option value="candidate_ranking"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_CANDIDATE_RANKING'); ?></option></select><div class="form-text obalsas-question-type-help"></div></div>
        <div class="col-md-2"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_MIN_CHOICES'); ?></label><input type="number" min="0" class="form-control obalsas-min" name="questions[__Q__][min_choices]" value="1"></div>
        <div class="col-md-2"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_MAX_CHOICES'); ?></label><input type="number" min="1" class="form-control obalsas-max" name="questions[__Q__][max_choices]" value="1"></div>
        <div class="col-md-2 obalsas-seats-wrap d-none"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_SEATS_COUNT'); ?></label><input type="number" min="0" class="form-control obalsas-seats" name="questions[__Q__][seats_count]" value="1"><div class="form-text obalsas-seats-help"><?= Text::_('COM_OSKARAZBALSAS_SEATS_COUNT_DESC'); ?></div></div>
        <div class="col-md-4 d-flex align-items-end"><div class="form-check mb-2"><input type="checkbox" class="form-check-input obalsas-question-required" value="1" name="questions[__Q__][required]" id="question-required-__Q__" checked><label class="form-check-label" for="question-required-__Q__"><?= Text::_('COM_OSKARAZBALSAS_REQUIRED_QUESTION'); ?></label></div></div>
      </div>
      <div class="obalsas-candidate-picker-panel border rounded p-3 mb-3 d-none">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <div><strong><?= Text::_('COM_OSKARAZBALSAS_BULK_SELECT_CANDIDATES'); ?></strong><div class="form-text"><?= Text::_('COM_OSKARAZBALSAS_BULK_SELECT_CANDIDATES_DESC'); ?></div></div>
          <div class="d-flex flex-wrap gap-2 ms-auto">
            <button type="button" class="btn btn-sm btn-outline-primary obalsas-select-all-candidates"><?= Text::_('COM_OSKARAZBALSAS_SELECT_ALL_CANDIDATES'); ?></button>
            <button type="button" class="btn btn-sm btn-outline-secondary obalsas-clear-candidate-selection"><?= Text::_('COM_OSKARAZBALSAS_CLEAR_CANDIDATE_SELECTION'); ?></button>
            <button type="button" class="btn btn-sm btn-primary obalsas-add-selected-candidates"><?= Text::_('COM_OSKARAZBALSAS_ADD_SELECTED_CANDIDATES'); ?></button>
          </div>
        </div>
        <div class="row g-2 obalsas-candidate-picker-list">
          <?php foreach ($this->candidates as $candidate): ?><?php $candidateName = trim($candidate->first_name . ' ' . $candidate->last_name); ?>
          <div class="col-md-4 col-lg-3"><label class="form-check border rounded p-2 h-100"><input type="checkbox" class="form-check-input obalsas-candidate-picker" value="<?= (int) $candidate->id; ?>" data-candidate-name="<?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8'); ?>"><span class="form-check-label"><?= htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8'); ?></span></label></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2"><strong><?= Text::_('COM_OSKARAZBALSAS_ANSWER_OPTIONS'); ?></strong><button type="button" class="btn btn-sm btn-outline-secondary ms-auto obalsas-template-default"><?= Text::_('COM_OSKARAZBALSAS_TEMPLATE_FOR_AGAINST_ABSTAIN'); ?></button><button type="button" class="btn btn-sm btn-outline-primary obalsas-add-option"><?= Text::_('COM_OSKARAZBALSAS_ADD_OPTION'); ?></button></div>
      <div class="obalsas-options"></div>
    </div>
  </div>
</template>
<template id="obalsas-option-template">
  <div class="row g-2 align-items-end mb-2 obalsas-option" data-option-index="__O__">
    <div class="col-md-5"><label class="form-label small"><?= Text::_('COM_OSKARAZBALSAS_OPTION_TITLE'); ?></label><input type="text" class="form-control obalsas-option-title" name="questions[__Q__][options][__O__][title]"></div>
    <div class="col-md-5"><label class="form-label small"><?= Text::_('COM_OSKARAZBALSAS_OPTION_CANDIDATE'); ?></label><select class="form-select obalsas-candidate-select" name="questions[__Q__][options][__O__][candidate_id]"><option value="0"><?= Text::_('COM_OSKARAZBALSAS_NO_CANDIDATE'); ?></option><?php foreach ($this->candidates as $candidate): ?><option value="<?= (int) $candidate->id; ?>"><?= htmlspecialchars(trim($candidate->first_name . ' ' . $candidate->last_name), ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100 obalsas-remove-option"><?= Text::_('COM_OSKARAZBALSAS_REMOVE'); ?></button></div>
  </div>
</template>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const questionsContainer = document.getElementById('obalsas-questions');
    const addQuestionButton = document.getElementById('obalsas-add-question');
    const noQuestions = document.getElementById('obalsas-no-questions');
    const questionTemplate = document.getElementById('obalsas-question-template');
    const optionTemplate = document.getElementById('obalsas-option-template');
    let nextQuestionIndex = Math.max(0, ...Array.from(document.querySelectorAll('.obalsas-question')).map(el => Number(el.dataset.questionIndex) + 1));

    const renumberQuestions = () => {
        const cards = Array.from(document.querySelectorAll('.obalsas-question'));
        cards.forEach((card, index) => {
            const label = card.querySelector('.obalsas-question-number');
            const title = card.querySelector('.obalsas-question-title')?.value.trim() ?? '';

            if (label) {
                label.textContent = title
                    ? `${index + 1}. ${title}`
                    : '<?= Text::_('COM_OSKARAZBALSAS_QUESTION_FALLBACK_JS'); ?>'.replace('%d', String(index + 1));
            }
        });
        if (noQuestions) noQuestions.classList.toggle('d-none', cards.length > 0);
    };

    const syncCandidatePicker = (card) => {
        const selectedIds = new Set(
            Array.from(card.querySelectorAll('.obalsas-candidate-select'))
                .map((select) => Number(select.value || 0))
                .filter((id) => id > 0)
        );

        card.querySelectorAll('.obalsas-candidate-picker').forEach((checkbox) => {
            const alreadyAdded = selectedIds.has(Number(checkbox.value));
            checkbox.checked = alreadyAdded;
            checkbox.disabled = alreadyAdded;
            checkbox.closest('label')?.classList.toggle('bg-light', alreadyAdded);
        });
    };

    const addOption = (card, title = '', candidateId = 0) => {
        candidateId = Number(candidateId || 0);

        if (candidateId > 0) {
            const duplicate = Array.from(card.querySelectorAll('.obalsas-candidate-select'))
                .some((select) => Number(select.value || 0) === candidateId);
            if (duplicate) return false;
        }

        const q = card.dataset.questionIndex;
        const options = card.querySelector('.obalsas-options');
        const o = Number(card.dataset.nextOptionIndex || 0);
        card.dataset.nextOptionIndex = String(o + 1);
        const wrapper = document.createElement('div');
        wrapper.innerHTML = optionTemplate.innerHTML.replaceAll('__Q__', q).replaceAll('__O__', o).trim();
        const row = wrapper.firstElementChild;
        row.querySelector('input[type="text"]').value = title;
        const candidateSelect = row.querySelector('.obalsas-candidate-select');
        if (candidateSelect && candidateId > 0) candidateSelect.value = String(candidateId);
        options.appendChild(row);
        syncCandidatePicker(card);
        return true;
    };

    const bindQuestion = (card) => {
        const existingCandidates = new Set();
        card.querySelectorAll('.obalsas-option').forEach((row) => {
            const candidateId = Number(row.querySelector('.obalsas-candidate-select')?.value || 0);
            if (candidateId > 0 && existingCandidates.has(candidateId)) {
                row.remove();
                return;
            }
            if (candidateId > 0) existingCandidates.add(candidateId);
        });
        const existingOptionIndexes = Array.from(card.querySelectorAll('.obalsas-option')).map(row => Number(row.dataset.optionIndex || -1));
        card.dataset.nextOptionIndex = String(existingOptionIndexes.length ? Math.max(...existingOptionIndexes) + 1 : 0);
        card.addEventListener('click', (event) => {
            if (event.target.closest('.obalsas-remove-question')) {
                if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_REMOVE_QUESTION'); ?>')) { card.remove(); renumberQuestions(); }
            }
            if (event.target.closest('.obalsas-add-option')) addOption(card);
            if (event.target.closest('.obalsas-remove-option')) {
                event.target.closest('.obalsas-option').remove();
                syncCandidatePicker(card);
            }
            if (event.target.closest('.obalsas-select-all-candidates')) {
                card.querySelectorAll('.obalsas-candidate-picker:not(:disabled)').forEach((checkbox) => {
                    checkbox.checked = true;
                });
            }
            if (event.target.closest('.obalsas-clear-candidate-selection')) {
                card.querySelectorAll('.obalsas-candidate-picker:not(:disabled)').forEach((checkbox) => {
                    checkbox.checked = false;
                });
            }
            if (event.target.closest('.obalsas-add-selected-candidates')) {
                const selected = Array.from(card.querySelectorAll('.obalsas-candidate-picker:checked:not(:disabled)'));
                if (!selected.length) {
                    alert('<?= Text::_('COM_OSKARAZBALSAS_SELECT_AT_LEAST_ONE_CANDIDATE'); ?>');
                    return;
                }
                selected.forEach((checkbox) => {
                    addOption(card, checkbox.dataset.candidateName || '', Number(checkbox.value));
                });
                syncCandidatePicker(card);
            }
            if (event.target.closest('.obalsas-template-default')) {
                const options = card.querySelector('.obalsas-options');
                options.innerHTML = '';
                ['<?= Text::_('COM_OSKARAZBALSAS_OPTION_FOR'); ?>', '<?= Text::_('COM_OSKARAZBALSAS_OPTION_AGAINST'); ?>', '<?= Text::_('COM_OSKARAZBALSAS_OPTION_ABSTAIN'); ?>'].forEach(title => addOption(card, title));
            }
        });
        const titleField = card.querySelector('.obalsas-question-title');
        if (titleField) titleField.addEventListener('input', renumberQuestions);

        const type = card.querySelector('.obalsas-question-type');
        const max = card.querySelector('.obalsas-max');
        const min = card.querySelector('.obalsas-min');
        const seats = card.querySelector('.obalsas-seats');
        const seatsWrap = card.querySelector('.obalsas-seats-wrap');
        const seatsHelp = card.querySelector('.obalsas-seats-help');
        const candidatePickerPanel = card.querySelector('.obalsas-candidate-picker-panel');
        const typeHelp = card.querySelector('.obalsas-question-type-help');
        const typeHelpTexts = {
            single: <?= json_encode(Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_SINGLE_DESC'), JSON_UNESCAPED_UNICODE); ?>,
            multiple: <?= json_encode(Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_MULTIPLE_DESC'), JSON_UNESCAPED_UNICODE); ?>,
            candidate_election: <?= json_encode(Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_CANDIDATE_ELECTION_DESC'), JSON_UNESCAPED_UNICODE); ?>,
            candidate_ranking: <?= json_encode(Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_CANDIDATE_RANKING_DESC'), JSON_UNESCAPED_UNICODE); ?>
        };
        const updateQuestionType = () => {
            const isSingle = type?.value === 'single';
            const isElection = ['candidate_election', 'candidate_ranking'].includes(type?.value);
            const isRanking = type?.value === 'candidate_ranking';
            seatsWrap?.classList.toggle('d-none', !isElection);
            candidatePickerPanel?.classList.toggle('d-none', !isElection);
            if (typeHelp) typeHelp.textContent = typeHelpTexts[type?.value] || '';
            if (seatsHelp) {
                seatsHelp.textContent = isRanking
                    ? <?= json_encode(Text::_('COM_OSKARAZBALSAS_RANKING_SEATS_COUNT_DESC'), JSON_UNESCAPED_UNICODE); ?>
                    : <?= json_encode(Text::_('COM_OSKARAZBALSAS_SEATS_COUNT_DESC'), JSON_UNESCAPED_UNICODE); ?>;
            }
            if (isSingle) {
                max.value = 1;
                if (Number(min.value) > 1) min.value = 1;
            } else if (isRanking) {
                if (Number(seats?.value || 0) < 1) seats.value = 1;
                max.value = Math.max(1, Number(seats.value));
                min.value = max.value;
            } else if (isElection && seats && Number(seats.value || 0) > 0) {
                max.value = Math.max(1, Number(seats.value || 1));
            }
            max.readOnly = isSingle || (isElection && Number(seats?.value || 0) > 0);
        };
        type?.addEventListener('change', updateQuestionType);
        seats?.addEventListener('input', updateQuestionType);
        card.addEventListener('change', (event) => {
            const select = event.target.closest?.('.obalsas-candidate-select');
            if (!select) return;

            const candidateId = Number(select.value || 0);
            if (candidateId > 0) {
                const duplicate = Array.from(card.querySelectorAll('.obalsas-candidate-select'))
                    .some((other) => other !== select && Number(other.value || 0) === candidateId);
                if (duplicate) {
                    alert('<?= Text::_('COM_OSKARAZBALSAS_CANDIDATE_ALREADY_ADDED'); ?>');
                    select.value = '0';
                } else {
                    const selectedOption = select.options[select.selectedIndex];
                    const title = select.closest('.obalsas-option')?.querySelector('.obalsas-option-title');
                    if (title && selectedOption && !title.value.trim()) {
                        title.value = selectedOption.textContent.trim();
                    }
                }
            }
            syncCandidatePicker(card);
        });
        updateQuestionType();
        syncCandidatePicker(card);
    };

    document.querySelectorAll('.obalsas-question').forEach(bindQuestion);
    if (addQuestionButton) addQuestionButton.addEventListener('click', () => {
        const q = nextQuestionIndex++;
        const wrapper = document.createElement('div');
        wrapper.innerHTML = questionTemplate.innerHTML.replaceAll('__Q__', q).trim();
        const card = wrapper.firstElementChild;
        questionsContainer.appendChild(card);
        bindQuestion(card);
        addOption(card, '<?= Text::_('COM_OSKARAZBALSAS_OPTION_FOR'); ?>'); addOption(card, '<?= Text::_('COM_OSKARAZBALSAS_OPTION_AGAINST'); ?>'); addOption(card, '<?= Text::_('COM_OSKARAZBALSAS_OPTION_ABSTAIN'); ?>');
        renumberQuestions();
    });
    renumberQuestions();
    const organizationData = <?= json_encode($this->organizations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const organizationSelect = document.getElementById('jform_organization_id');
    const organizationFields = {
        name: document.getElementById('jform_organization_name'),
        code: document.getElementById('jform_organization_code'),
        address: document.getElementById('jform_organization_address'),
        logo: document.getElementById('jform_organization_logo')
    };
    const applyOrganization = () => {
        if (!organizationSelect) return;
        const id = Number(organizationSelect.value || 0);
        const row = organizationData.find(item => Number(item.id) === id);
        if (row) {
            if (organizationFields.name) organizationFields.name.value = row.name || '';
            if (organizationFields.code) organizationFields.code.value = row.code || '';
            if (organizationFields.address) organizationFields.address.value = row.address || '';
            if (organizationFields.logo) organizationFields.logo.value = row.logo || '';
        } else if (id === 0) {
            Object.values(organizationFields).forEach(field => { if (field) field.value = ''; });
        }
    };
    if (organizationSelect) organizationSelect.addEventListener('change', applyOrganization);

    const form = document.getElementById('vote-form');
    const getJoomlaEmailEditor = () => window.Joomla?.editors?.instances?.jform_email_body || null;
    const getTinyEmailEditor = () => window.tinymce?.get?.('jform_email_body')
        || window.tinyMCE?.get?.('jform_email_body')
        || null;
    const readRichEmailBody = () => {
        const tinyEditor = getTinyEmailEditor();
        if (tinyEditor && typeof tinyEditor.getContent === 'function') {
            return tinyEditor.getContent();
        }
        if (window.WFEditor && typeof window.WFEditor.getContent === 'function') {
            return window.WFEditor.getContent('jform_email_body');
        }
        const joomlaEditor = getJoomlaEmailEditor();
        if (joomlaEditor && typeof joomlaEditor.getValue === 'function') {
            return joomlaEditor.getValue();
        }
        return document.getElementById('jform_email_body')?.value || '';
    };
    const syncEmailEditor = () => {
        const field = document.getElementById('jform_email_body');
        if (field) {
            field.value = readRichEmailBody();
        }
    };

    const serializeQuestions = () => {
        const hidden = document.getElementById('jform_questions_json');

        if (!hidden) return;

        const questions = Array.from(questionsContainer.querySelectorAll('.obalsas-question')).map((card) => {
            const options = Array.from(card.querySelectorAll('.obalsas-option')).map((row) => ({
                title: row.querySelector('.obalsas-option-title')?.value ?? '',
                candidate_id: row.querySelector('select[name$="[candidate_id]"]')?.value ?? '0'
            }));

            return {
                id: Number(card.dataset.questionId || 0),
                title: card.querySelector('.obalsas-question-title')?.value ?? '',
                description: card.querySelector('.obalsas-question-description')?.value ?? '',
                question_type: card.querySelector('.obalsas-question-type')?.value ?? 'single',
                seats_count: card.querySelector('.obalsas-seats')?.value ?? '1',
                min_choices: card.querySelector('.obalsas-min')?.value ?? '0',
                max_choices: card.querySelector('.obalsas-max')?.value ?? '1',
                required: card.querySelector('.obalsas-question-required')?.checked ? 1 : 0,
                options
            };
        });

        hidden.value = JSON.stringify(questions);
    };

    if (form) {
        form.addEventListener('submit', serializeQuestions);
        form.addEventListener('submit', syncEmailEditor);
        form.addEventListener('input', serializeQuestions);
        form.addEventListener('change', serializeQuestions);
    }

    // Joomla toolbar save uses form.submit(), which does not trigger the native submit event.
    // Keep the JSON field current and also serialize immediately before every Joomla task.
    serializeQuestions();
    if (window.Joomla) {
        const originalSubmitbutton = Joomla.submitbutton;
        Joomla.submitbutton = function(task) {
            serializeQuestions();
            syncEmailEditor();
            return originalSubmitbutton ? originalSubmitbutton.call(this, task) : Joomla.submitform(task, form);
        };
    }

    const updateVotingModeUi = () => {
        const selected = form?.querySelector('input[name="jform[voting_mode]"]:checked')?.value
            || form?.querySelector('select[name="jform[voting_mode]"]')?.value
            || 'automatic';
        document.querySelectorAll('.obalsas-manual-question-controls').forEach((controls) => {
            controls.classList.toggle('d-none', selected !== 'manual');
        });
    };
    form?.querySelectorAll('input[name="jform[voting_mode]"], select[name="jform[voting_mode]"]').forEach((field) => {
        field.addEventListener('change', updateVotingModeUi);
    });
    updateVotingModeUi();

    const addVotersButton = document.getElementById('obalsas-add-voters');

    if (addVotersButton) {
        addVotersButton.addEventListener('click', () => {
            const emailField = document.getElementById('jform_voters_text');
            const groupField = document.getElementById('jform_user_groups');
            const csvField = document.getElementById('jform_voters_csv');
            const hasEmails = emailField && emailField.value.trim() !== '';
            const hasGroups = groupField && Array.from(groupField.selectedOptions || []).length > 0;
            const hasCsv = csvField && csvField.files && csvField.files.length > 0;

            if (!hasEmails && !hasGroups && !hasCsv) {
                alert('<?= Text::_('COM_OSKARAZBALSAS_SELECT_VOTER_SOURCE'); ?>');
                return;
            }

            const taskField = form.querySelector('input[name="task"]');
            if (taskField) taskField.value = 'vote.addVoters';
            serializeQuestions();
            syncEmailEditor();
            form.noValidate = true;
            form.submit();
        });
    }

    document.getElementById('obalsas-generate-temporary-voters')?.addEventListener('click', () => {
        if (confirm(<?= json_encode(Text::_('COM_OSKARAZBALSAS_CONFIRM_GENERATE_TEMPORARY_CARDS'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>)) {
            Joomla.submitbutton('vote.generateTemporaryVoters');
        }
    });

    document.querySelectorAll('.obalsas-question-task').forEach((button) => {
        button.addEventListener('click', () => {
            const message = button.dataset.confirm || '<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_ACTION'); ?>';
            if (!confirm(message)) return;
            const taskField = form.querySelector('input[name="task"]');
            const questionField = form.querySelector('input[name="question_id"]');
            if (taskField) taskField.value = button.dataset.task || '';
            if (questionField) questionField.value = button.dataset.questionId || '0';
            serializeQuestions();
            syncEmailEditor();
            form.noValidate = true;
            form.submit();
        });
    });

    window.obalsasSubmitTask = (task, extra = {}) => {
        Object.entries(extra).forEach(([name, value]) => {
            const field = form.querySelector(`input[name="${name}"]`);
            if (field) field.value = value;
        });
        const taskField = form.querySelector('input[name="task"]');
        if (taskField) taskField.value = task;
        serializeQuestions();
        syncEmailEditor();
        form.noValidate = true;
        form.submit();
    };

    const checkAll = document.getElementById('obalsas-check-all');
    const checks = Array.from(document.querySelectorAll('.obalsas-voter-check'));
    const removeSelected = document.getElementById('obalsas-remove-selected');
    const remindSelected = document.getElementById('obalsas-remind-selected');

    if (checkAll) {
        checkAll.addEventListener('change', () => {
            checks.forEach((checkbox) => { checkbox.checked = checkAll.checked; });
        });
    }

    checks.forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            if (checkAll) {
                checkAll.checked = checks.length > 0 && checks.every((item) => item.checked);
                checkAll.indeterminate = checks.some((item) => item.checked) && !checkAll.checked;
            }
        });
    });

    if (remindSelected) {
        remindSelected.addEventListener('click', () => {
            const selected = checks.filter((checkbox) => checkbox.checked);

            if (!selected.length) {
                alert('<?= Text::_('COM_OSKARAZBALSAS_SELECT_VOTERS_TO_REMIND'); ?>');
                return;
            }

            if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_REMIND_SELECTED_VOTERS'); ?>')) {
                obalsasSubmitTask('vote.sendSelectedReminders');
            }
        });
    }

    if (removeSelected) {
        removeSelected.addEventListener('click', () => {
            const selected = checks.filter((checkbox) => checkbox.checked);

            if (!selected.length) {
                alert('<?= Text::_('COM_OSKARAZBALSAS_SELECT_VOTERS_TO_REMOVE'); ?>');
                return;
            }

            if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_DELETE_SELECTED_VOTERS'); ?>')) {
                obalsasSubmitTask('vote.deleteVoters');
            }
        });
    }

    const emailTemplates = <?= json_encode($this->emailTemplates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const emailTemplateSelect = document.getElementById('obalsas-email-template-select');
    const emailTemplateId = document.getElementById('jform_email_template_id');
    const emailTemplateName = document.getElementById('obalsas-email-template-name');
    const saveEmailTemplate = document.getElementById('obalsas-save-email-template');
    const emailSubject = document.getElementById('jform_email_subject');
    const emailBody = document.getElementById('jform_email_body');
    const emailFields = document.getElementById('obalsas-email-fields');
    const previewSubject = document.getElementById('obalsas-email-preview-subject');
    const previewBody = document.getElementById('obalsas-email-preview-body');
    const previewValues = {
        '{voter_name}': <?= json_encode((string) ($this->voters[0]->name_snapshot ?? Text::_('COM_OSKARAZBALSAS_VOTER_NAME')), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        '{vote_title}': <?= json_encode((string) ($this->item->title ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        '{vote_url}': <?= json_encode($voteUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        '{organization_name}': <?= json_encode((string) ($this->item->organization_name ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        '{starts_at}': <?= json_encode($formatLocalDate($this->item->starts_at ?? null), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        '{ends_at}': <?= json_encode($formatLocalDate($this->item->ends_at ?? null), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        '{chairman}': <?= json_encode((string) ($this->item->chairman ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        '{secretary}': <?= json_encode((string) ($this->item->secretary ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        '{meeting_place}': <?= json_encode((string) ($this->item->meeting_place ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
    };
    if (saveEmailTemplate) {
        saveEmailTemplate.addEventListener('click', () => {
            syncEmailEditor();
            obalsasSubmitTask('vote.saveEmailTemplate');
        });
    }
    const defaultEmailSubject = <?= json_encode(Text::sprintf('COM_OSKARAZBALSAS_REMINDER_SUBJECT', (string) ($this->item->title ?? '')), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const defaultEmailBody = <?= json_encode(
        '<p>Sveiki {voter_name},</p>'
        . '<p>Pranešame, kad Jūs pridėtas prie balsavimo <strong>{vote_title}</strong> dalyvių.</p>'
        . '<p>Balsavimo pradžia: {starts_at}<br>Balsavimo pabaiga: {ends_at}</p>'
        . '<p>Prisijungti prie balsavimo galite čia:<br><a href="{vote_url}">{vote_url}</a></p>',
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ); ?>;
    const isLegacyDefaultEmailBody = (body) => {
        const value = String(body || '').trim();
        return value !== ''
            && !/<(?:p|div|br|table|ul|ol)\b/i.test(value)
            && value.includes('{voter_name}')
            && value.includes('{vote_title}')
            && value.includes('{vote_url}')
            && value.includes('{starts_at}')
            && value.includes('{ends_at}');
    };
    const getEmailEditor = getJoomlaEmailEditor;
    let placeholderTarget = 'body';
    const getEmailBodyValue = () => {
        return readRichEmailBody();
    };
    const setEmailBodyValue = (value) => {
        const tinyEditor = getTinyEmailEditor();
        if (tinyEditor && typeof tinyEditor.setContent === 'function') {
            tinyEditor.setContent(value);
        } else if (window.WFEditor && typeof window.WFEditor.setContent === 'function') {
            window.WFEditor.setContent('jform_email_body', value);
        } else {
            const editor = getEmailEditor();
            if (editor && typeof editor.setValue === 'function') {
                editor.setValue(value);
            } else if (emailBody) {
                emailBody.value = value;
            }
        }
        if (emailBody) emailBody.value = value;
        emailBody?.dispatchEvent(new Event('input', {bubbles: true}));
    };
    const insertEmailPlaceholder = (placeholder) => {
        if (placeholderTarget === 'subject' && emailSubject) {
            const start = emailSubject.selectionStart ?? emailSubject.value.length;
            const end = emailSubject.selectionEnd ?? start;
            emailSubject.setRangeText(placeholder, start, end, 'end');
            emailSubject.dispatchEvent(new Event('input', {bubbles: true}));
            emailSubject.focus();
            renderEmailPreview();
            return;
        }

        const tinyEditor = getTinyEmailEditor();
        const editor = getEmailEditor();
        if (tinyEditor && typeof tinyEditor.insertContent === 'function') {
            tinyEditor.insertContent(placeholder);
        } else if (window.WFEditor && typeof window.WFEditor.insert === 'function') {
            window.WFEditor.insert('jform_email_body', placeholder);
        } else if (editor && typeof editor.replaceSelection === 'function') {
            editor.replaceSelection(placeholder);
        } else if (editor && typeof editor.getValue === 'function' && typeof editor.setValue === 'function') {
            editor.setValue(editor.getValue() + placeholder);
        } else if (emailBody && typeof emailBody.setRangeText === 'function') {
            const start = emailBody.selectionStart ?? emailBody.value.length;
            const end = emailBody.selectionEnd ?? start;
            emailBody.setRangeText(placeholder, start, end, 'end');
        } else if (emailBody) {
            emailBody.value += placeholder;
        }
        emailBody?.dispatchEvent(new Event('input', {bubbles: true}));
        renderEmailPreview();
    };
    const escapeEmailPreviewValue = (value) => String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const renderEmailPreview = () => {
        let subject = emailSubject?.value.trim() || defaultEmailSubject;
        let body = getEmailBodyValue().trim() || defaultEmailBody;
        Object.entries(previewValues).forEach(([placeholder, value]) => {
            subject = subject.split(placeholder).join(value);
            body = body.split(placeholder).join(escapeEmailPreviewValue(value));
        });
        if (!/<[a-z][\s\S]*>/i.test(body)) {
            body = body.replace(/\r?\n/g, '<br>');
        }
        if (previewSubject) previewSubject.textContent = subject;
        if (previewBody) previewBody.innerHTML = body;
    };

    let activeEmailTemplate = emailTemplates.find(
        (item) => Number(item.id) === Number(emailTemplateSelect?.value || 0)
    ) || null;
    const applyEmailTemplate = (template) => {
        activeEmailTemplate = template || null;
        if (!template) {
            if (emailTemplateName) emailTemplateName.value = '';
            return;
        }
        if (emailSubject) emailSubject.value = template.subject || '';
        setEmailBodyValue(template.body || '');
        if (emailTemplateName) emailTemplateName.value = template.name || '';
        renderEmailPreview();
    };

    if (emailTemplateSelect) {
        if (emailTemplateId) {
            emailTemplateId.value = emailTemplateSelect.value || '0';
        }
        if (activeEmailTemplate) {
            applyEmailTemplate(activeEmailTemplate);
        }
        emailTemplateSelect.addEventListener('change', () => {
            const template = emailTemplates.find((item) => Number(item.id) === Number(emailTemplateSelect.value));
            if (emailTemplateId) emailTemplateId.value = emailTemplateSelect.value || '0';
            applyEmailTemplate(template || null);
        });
    }

    emailSubject?.addEventListener('input', renderEmailPreview);
    emailSubject?.addEventListener('focus', () => { placeholderTarget = 'subject'; });
    emailSubject?.addEventListener('mousedown', () => { placeholderTarget = 'subject'; });
    emailSubject?.addEventListener('blur', () => { placeholderTarget = 'body'; });
    emailBody?.addEventListener('input', renderEmailPreview);
    emailBody?.addEventListener('focus', () => { placeholderTarget = 'body'; });
    // JCE is rendered in an iframe and does not always bubble its focus event.
    // Any interaction inside the email field area, except the subject input
    // itself, therefore explicitly selects the message body as the target.
    emailFields?.addEventListener('pointerdown', (event) => {
        if (event.target !== emailSubject) {
            placeholderTarget = 'body';
        }
    }, true);
    document.querySelectorAll('.obalsas-placeholder-button').forEach((button) => {
        // Keep the current JCE/TinyMCE selection when the placeholder button
        // is pressed. Otherwise the browser moves focus away from the editor.
        button.addEventListener('mousedown', (event) => event.preventDefault());
        button.addEventListener('click', () => insertEmailPlaceholder(button.dataset.placeholder || ''));
    });
    const bindEmailEditorIframeFocus = () => {
        const iframe = document.getElementById('jform_email_body_ifr')
            || document.querySelector('iframe[id*="jform_email_body"], iframe[title*="jform_email_body"]');
        if (!iframe || iframe.dataset.obalsasFocusBound === '1') return;

        const markBodyActive = () => { placeholderTarget = 'body'; };
        const bindInnerFocus = () => {
            try {
                iframe.contentWindow?.addEventListener('focus', markBodyActive);
                iframe.contentDocument?.addEventListener('mousedown', markBodyActive);
                iframe.contentDocument?.addEventListener('mouseup', markBodyActive);
                iframe.contentDocument?.addEventListener('keyup', markBodyActive);
            } catch (error) {
                // The TinyMCE/JCE API focus handler remains as fallback.
            }
        };
        iframe.dataset.obalsasFocusBound = '1';
        iframe.addEventListener('load', bindInnerFocus);
        iframe.addEventListener('focus', markBodyActive);
        bindInnerFocus();
    };
    let emailEditorAttached = false;
    const attachEditorPreview = (force = false) => {
        const tinyEditor = getTinyEmailEditor();
        const editor = getEmailEditor();
        const iframe = document.getElementById('jform_email_body_ifr')
            || document.querySelector('iframe[id*="jform_email_body"], iframe[title*="jform_email_body"]');
        const editorReady = Boolean(tinyEditor || editor || (window.WFEditor && iframe));

        if (emailEditorAttached || (!editorReady && !force)) {
            return;
        }

        if (activeEmailTemplate) {
            // JCE/TinyMCE may initialise after the underlying textarea. Reapply
            // the selected library template to the live editor once it is ready.
            setEmailBodyValue(activeEmailTemplate.body || '');
        } else {
            const currentEmailBody = readRichEmailBody();
            if (!currentEmailBody.trim() || isLegacyDefaultEmailBody(currentEmailBody)) {
                setEmailBodyValue(defaultEmailBody);
            }
        }
        if (tinyEditor && typeof tinyEditor.on === 'function') {
            tinyEditor.on('change keyup', renderEmailPreview);
            tinyEditor.on('focus', () => { placeholderTarget = 'body'; });
        }
        if (editor && typeof editor.on === 'function') {
            editor.on('change', renderEmailPreview);
            editor.on('focus', () => { placeholderTarget = 'body'; });
        }
        emailEditorAttached = true;
        bindEmailEditorIframeFocus();
        renderEmailPreview();
    };
    window.setTimeout(attachEditorPreview, 0);
    window.setTimeout(attachEditorPreview, 250);
    window.setTimeout(attachEditorPreview, 750);
    window.setTimeout(() => attachEditorPreview(true), 1500);
    window.setTimeout(bindEmailEditorIframeFocus, 500);
    window.setTimeout(bindEmailEditorIframeFocus, 1500);
    renderEmailPreview();

    const reminderQueue = document.getElementById('obalsas-reminder-queue');
    if (reminderQueue) {
        const status = document.getElementById('obalsas-reminder-queue-status');
        const tokenName = <?= json_encode(Session::getFormToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        let totalSent = 0;
        let totalFailed = 0;
        let countdownTimer = null;
        const scheduleNextBatch = (seconds, remaining) => {
            let secondsLeft = Math.max(1, Number(seconds || 300));
            const updateCountdown = () => {
                const minutes = Math.floor(secondsLeft / 60);
                const secs = String(secondsLeft % 60).padStart(2, '0');
                status.textContent = <?= json_encode(Text::_('COM_OSKARAZBALSAS_REMINDER_QUEUE_WAITING'), JSON_UNESCAPED_UNICODE); ?>
                    .replace('%1$d', String(remaining))
                    .replace('%2$s', `${minutes}:${secs}`);
                if (secondsLeft <= 0) {
                    window.clearInterval(countdownTimer);
                    countdownTimer = null;
                    processBatch();
                    return;
                }
                secondsLeft--;
            };
            updateCountdown();
            countdownTimer = window.setInterval(updateCountdown, 1000);
        };
        const processBatch = async () => {
            const body = new URLSearchParams();
            body.set('vote_id', <?= (int) $this->item->id; ?>);
            body.set('batch_size', '200');
            body.set(tokenName, '1');
            try {
                const response = await fetch(reminderQueue.dataset.url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
                    body: body.toString()
                });
                const payload = await response.json();
                if (!response.ok || payload.success === false) {
                    throw new Error(payload.message || '<?= Text::_('COM_OSKARAZBALSAS_REMINDER_QUEUE_FAILED'); ?>');
                }
                const data = payload.data || {};
                totalSent += Number(data.sent || 0);
                totalFailed += Number(data.failed || 0);
                const remaining = Number(data.remaining || 0);
                const retryAfter = Number(data.retry_after || 0);
                status.textContent = <?= json_encode(Text::_('COM_OSKARAZBALSAS_REMINDER_QUEUE_PROGRESS'), JSON_UNESCAPED_UNICODE); ?>
                    .replace('%1$d', String(totalSent))
                    .replace('%2$d', String(totalFailed))
                    .replace('%3$d', String(remaining));
                if (remaining > 0) {
                    scheduleNextBatch(retryAfter || 300, remaining);
                } else {
                    reminderQueue.classList.remove('alert-info');
                    reminderQueue.classList.add(totalFailed > 0 ? 'alert-warning' : 'alert-success');
                }
            } catch (error) {
                reminderQueue.classList.remove('alert-info');
                reminderQueue.classList.add('alert-danger');
                status.textContent = error.message || '<?= Text::_('COM_OSKARAZBALSAS_REMINDER_QUEUE_FAILED'); ?>';
            }
        };
        processBatch();
    }
});

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
