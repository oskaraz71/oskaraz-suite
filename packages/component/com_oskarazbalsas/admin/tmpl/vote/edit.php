<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.multiselect');
$voteUrl = $this->item->id
    ? Uri::root() . 'index.php?option=com_oskarazbalsas&view=vote&id=' . (int) $this->item->id
    : '';
?>
<form action="<?= Route::_('index.php?option=com_oskarazbalsas&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="vote-form" class="form-validate" enctype="multipart/form-data">
<?php if ($this->item->id): $status=(string)$this->item->state; ?>
<div class="card p-3 mb-4 obalsas-control-panel"><div class="d-flex flex-wrap align-items-center gap-2"><strong><?= Text::_('COM_OSKARAZBALSAS_CURRENT_STATE'); ?>: <?= htmlspecialchars(strtoupper($status),ENT_QUOTES,'UTF-8'); ?></strong><span class="ms-auto"></span>
<?php if (in_array($status,['draft','ready'],true)): ?>
<button class="btn btn-warning" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_TEST'); ?>')) obalsasSubmitTask('vote.startTest')"><?= Text::_('COM_OSKARAZBALSAS_START_TEST'); ?></button>
<button class="btn btn-danger" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_START'); ?>')) obalsasSubmitTask('vote.startOfficial')"><?= Text::_('COM_OSKARAZBALSAS_START_OFFICIAL'); ?></button>
<?php elseif (in_array($status,['active','test'],true)): ?>
<button class="btn btn-outline-primary" type="button" onclick="obalsasSubmitTask('vote.sendReminders')"><?= Text::_('COM_OSKARAZBALSAS_SEND_ALL_REMINDERS'); ?></button>
<button class="btn btn-danger" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_PAUSE'); ?>')) obalsasSubmitTask('vote.pauseVote')"><?= Text::_('COM_OSKARAZBALSAS_PAUSE'); ?></button>
<button class="btn btn-dark" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_FINISH'); ?>')) obalsasSubmitTask('vote.finishVote')"><?= Text::_('COM_OSKARAZBALSAS_FINISH'); ?></button>
<?php elseif ($status==='paused'): ?>
<button class="btn btn-success" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_RESUME'); ?>')) obalsasSubmitTask('vote.resumeVote')"><?= Text::_('COM_OSKARAZBALSAS_RESUME'); ?></button>
<button class="btn btn-dark" type="button" onclick="if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_FINISH'); ?>')) obalsasSubmitTask('vote.finishVote')"><?= Text::_('COM_OSKARAZBALSAS_FINISH'); ?></button>
<?php endif; ?>
</div></div><?php endif; ?>
  <?= HTMLHelper::_('uitab.startTabSet', 'voteTab', ['active' => 'details']); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'details', Text::_('COM_OSKARAZBALSAS_TAB_DETAILS')); ?>
  <div class="card p-4"><?= $this->form->renderFieldset('details'); ?></div>
  <?= HTMLHelper::_('uitab.endTab'); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'questions', Text::_('COM_OSKARAZBALSAS_TAB_QUESTIONS')); ?>
  <div class="card p-4">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <div>
        <h3 class="h5 mb-1"><?= Text::_('COM_OSKARAZBALSAS_QUESTIONS'); ?></h3>
        <p class="text-muted mb-0"><?= Text::_('COM_OSKARAZBALSAS_QUESTIONS_DESC'); ?></p>
      </div>
      <button type="button" class="btn btn-primary ms-auto" id="obalsas-add-question"><?= Text::_('COM_OSKARAZBALSAS_ADD_QUESTION'); ?></button>
    </div>
    <div id="obalsas-questions">
      <?php foreach ($this->questions as $questionIndex => $question): ?>
        <div class="card border mb-3 obalsas-question" data-question-index="<?= (int) $questionIndex; ?>" data-question-id="<?= (int) $question->id; ?>">
          <div class="card-header d-flex align-items-center gap-2">
            <strong class="obalsas-question-number"><?= Text::sprintf('COM_OSKARAZBALSAS_QUESTION_NUMBER', $questionIndex + 1); ?></strong>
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
          <div class="card-body">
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
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_MIN_CHOICES'); ?></label>
                <input type="number" min="0" class="form-control obalsas-min" name="questions[<?= (int) $questionIndex; ?>][min_choices]" value="<?= (int) $question->min_choices; ?>">
              </div>
              <div class="col-md-2">
                <label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_MAX_CHOICES'); ?></label>
                <input type="number" min="1" class="form-control obalsas-max" name="questions[<?= (int) $questionIndex; ?>][max_choices]" value="<?= (int) $question->max_choices; ?>">
              </div>
              <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-2">
                  <input type="checkbox" class="form-check-input obalsas-question-required" value="1" name="questions[<?= (int) $questionIndex; ?>][required]" id="question-required-<?= (int) $questionIndex; ?>" <?= $question->required ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="question-required-<?= (int) $questionIndex; ?>"><?= Text::_('COM_OSKARAZBALSAS_REQUIRED_QUESTION'); ?></label>
                </div>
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
  <div class="card p-4 mb-4">
    <h3 class="h5 mb-3"><?= Text::_('COM_OSKARAZBALSAS_VOTING_ENVIRONMENT'); ?></h3>
    <p class="mb-2"><?= Text::_('COM_OSKARAZBALSAS_VOTING_ENVIRONMENT_DESC'); ?></p>
    <div class="input-group">
      <input type="text" class="form-control" value="<?= htmlspecialchars($voteUrl, ENT_QUOTES, 'UTF-8'); ?>" readonly id="obalsas-vote-url">
      <a class="btn btn-outline-primary" href="<?= htmlspecialchars($voteUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?= Text::_('COM_OSKARAZBALSAS_OPEN_VOTE'); ?></a>
    </div>
  </div>
  <?php endif; ?>
  <div class="card p-4 mb-4">
    <?php if (!$this->item->id): ?>
      <div class="alert alert-info"><?= Text::_('COM_OSKARAZBALSAS_SAVE_BEFORE_VOTERS'); ?></div>
    <?php endif; ?>
    <?= $this->form->renderFieldset('voters'); ?>
    <?php if ($this->item->id): ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
      <button type="button" class="btn btn-primary" id="obalsas-add-voters">
        <?= Text::_('COM_OSKARAZBALSAS_ADD_SELECTED_VOTERS'); ?>
      </button>
      <span class="text-muted"><?= Text::_('COM_OSKARAZBALSAS_ADD_VOTERS_HELP'); ?></span>
    </div>
    <?php endif; ?>
  </div>
  <?php if ($this->item->id): ?>
  <div class="card p-4">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <h3 class="h5 mb-0"><?= Text::sprintf('COM_OSKARAZBALSAS_VOTERS_LIST_COUNT', count($this->voters)); ?></h3>
      <button type="button" class="btn btn-sm btn-outline-danger ms-auto" id="obalsas-remove-selected">
        <?= Text::_('COM_OSKARAZBALSAS_REMOVE_SELECTED_VOTERS'); ?>
      </button>
    </div>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th style="width:1%" class="text-center"><input type="checkbox" class="form-check-input" id="obalsas-check-all" aria-label="<?= Text::_('JGLOBAL_CHECK_ALL'); ?>"></th>
            <th><?= Text::_('JGLOBAL_NAME'); ?></th>
            <th><?= Text::_('JGLOBAL_EMAIL'); ?></th>
            <th><?= Text::_('COM_OSKARAZBALSAS_SOURCE'); ?></th>
            <th><?= Text::_('JSTATUS'); ?></th>
            <th><?= Text::_('COM_OSKARAZBALSAS_VOTED_AT'); ?></th>
            <th class="text-end"><?= Text::_('JACTIONS'); ?></th>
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
            <td><?= htmlspecialchars($voter->email_snapshot, ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?= htmlspecialchars($voter->source_type, ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?= htmlspecialchars($voter->status, ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?= $voter->voted_at ?: '—'; ?></td>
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
  <?= HTMLHelper::_('uitab.endTabSet'); ?>
  <input type="hidden" name="task" value="">
  <input type="hidden" name="vote_id" value="<?= (int) $this->item->id; ?>">
  <input type="hidden" name="voter_id" value="0">
  <input type="hidden" name="question_id" value="0">
  <?= HTMLHelper::_('form.token'); ?>
</form>
<template id="obalsas-question-template">
  <div class="card border mb-3 obalsas-question" data-question-index="__Q__" data-question-id="0">
    <div class="card-header d-flex align-items-center gap-2"><strong class="obalsas-question-number"></strong><div class="ms-auto obalsas-manual-question-controls"><span class="small text-muted"><?= Text::_('COM_OSKARAZBALSAS_SAVE_BEFORE_ACTION'); ?></span></div><button type="button" class="btn btn-sm btn-outline-danger obalsas-remove-question"><?= Text::_('COM_OSKARAZBALSAS_REMOVE_QUESTION'); ?></button></div>
    <div class="card-body">
      <div class="mb-3"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TITLE'); ?></label><input type="text" class="form-control obalsas-question-title" name="questions[__Q__][title]" required></div>
      <div class="mb-3"><label class="form-label"><?= Text::_('JGLOBAL_DESCRIPTION'); ?></label><textarea class="form-control obalsas-question-description" rows="3" name="questions[__Q__][description]"></textarea></div>
      <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE'); ?></label><select class="form-select obalsas-question-type" name="questions[__Q__][question_type]"><option value="single"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_SINGLE'); ?></option><option value="multiple"><?= Text::_('COM_OSKARAZBALSAS_QUESTION_TYPE_MULTIPLE'); ?></option></select></div>
        <div class="col-md-2"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_MIN_CHOICES'); ?></label><input type="number" min="0" class="form-control obalsas-min" name="questions[__Q__][min_choices]" value="1"></div>
        <div class="col-md-2"><label class="form-label"><?= Text::_('COM_OSKARAZBALSAS_MAX_CHOICES'); ?></label><input type="number" min="1" class="form-control obalsas-max" name="questions[__Q__][max_choices]" value="1"></div>
        <div class="col-md-4 d-flex align-items-end"><div class="form-check mb-2"><input type="checkbox" class="form-check-input obalsas-question-required" value="1" name="questions[__Q__][required]" id="question-required-__Q__" checked><label class="form-check-label" for="question-required-__Q__"><?= Text::_('COM_OSKARAZBALSAS_REQUIRED_QUESTION'); ?></label></div></div>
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
            if (label) label.textContent = '<?= Text::_('COM_OSKARAZBALSAS_QUESTION'); ?> ' + (index + 1);
        });
        if (noQuestions) noQuestions.classList.toggle('d-none', cards.length > 0);
    };

    const addOption = (card, title = '') => {
        const q = card.dataset.questionIndex;
        const options = card.querySelector('.obalsas-options');
        const o = Number(card.dataset.nextOptionIndex || 0);
        card.dataset.nextOptionIndex = String(o + 1);
        const wrapper = document.createElement('div');
        wrapper.innerHTML = optionTemplate.innerHTML.replaceAll('__Q__', q).replaceAll('__O__', o).trim();
        const row = wrapper.firstElementChild;
        row.querySelector('input[type="text"]').value = title;
        options.appendChild(row);
    };

    const bindQuestion = (card) => {
        const existingOptionIndexes = Array.from(card.querySelectorAll('.obalsas-option')).map(row => Number(row.dataset.optionIndex || -1));
        card.dataset.nextOptionIndex = String(existingOptionIndexes.length ? Math.max(...existingOptionIndexes) + 1 : 0);
        card.addEventListener('click', (event) => {
            if (event.target.closest('.obalsas-remove-question')) {
                if (confirm('<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_REMOVE_QUESTION'); ?>')) { card.remove(); renumberQuestions(); }
            }
            if (event.target.closest('.obalsas-add-option')) addOption(card);
            if (event.target.closest('.obalsas-remove-option')) event.target.closest('.obalsas-option').remove();
            if (event.target.closest('.obalsas-template-default')) {
                const options = card.querySelector('.obalsas-options');
                options.innerHTML = '';
                ['Už', 'Prieš', 'Susilaikau'].forEach(title => addOption(card, title));
            }
        });
        const type = card.querySelector('.obalsas-question-type');
        const max = card.querySelector('.obalsas-max');
        const min = card.querySelector('.obalsas-min');
        if (type) type.addEventListener('change', () => {
            if (type.value === 'single') { max.value = 1; if (Number(min.value) > 1) min.value = 1; max.readOnly = true; }
            else max.readOnly = false;
        });
        if (type && type.value === 'single') max.readOnly = true;
    };

    document.querySelectorAll('.obalsas-question').forEach(bindQuestion);
    if (addQuestionButton) addQuestionButton.addEventListener('click', () => {
        const q = nextQuestionIndex++;
        const wrapper = document.createElement('div');
        wrapper.innerHTML = questionTemplate.innerHTML.replaceAll('__Q__', q).trim();
        const card = wrapper.firstElementChild;
        questionsContainer.appendChild(card);
        bindQuestion(card);
        addOption(card, 'Už'); addOption(card, 'Prieš'); addOption(card, 'Susilaikau');
        renumberQuestions();
    });
    renumberQuestions();
    const form = document.getElementById('vote-form');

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
            form.noValidate = true;
            form.submit();
        });
    }

    document.querySelectorAll('.obalsas-question-task').forEach((button) => {
        button.addEventListener('click', () => {
            const message = button.dataset.confirm || '<?= Text::_('COM_OSKARAZBALSAS_CONFIRM_ACTION'); ?>';
            if (!confirm(message)) return;
            const taskField = form.querySelector('input[name="task"]');
            const questionField = form.querySelector('input[name="question_id"]');
            if (taskField) taskField.value = button.dataset.task || '';
            if (questionField) questionField.value = button.dataset.questionId || '0';
            serializeQuestions();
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
        form.noValidate = true;
        form.submit();
    };

    const checkAll = document.getElementById('obalsas-check-all');
    const checks = Array.from(document.querySelectorAll('.obalsas-voter-check'));
    const removeSelected = document.getElementById('obalsas-remove-selected');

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
});
</script>
