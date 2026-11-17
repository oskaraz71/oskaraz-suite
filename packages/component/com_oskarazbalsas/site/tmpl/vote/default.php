<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

$user = Factory::getApplication()->getIdentity();
$safeHtml = InputFilter::getInstance([], [], 1, 1);
$temporaryAuthenticated = !empty($this->item)
    && (int) Factory::getApplication()->getSession()->get(
        'temporary_voter.' . (int) $this->item->id,
        0,
        'com_oskarazbalsas'
    ) > 0;
?>
<div class="obalsas-site obalsas-vote">

    <?php if ($this->submissionError !== ''): ?>
        <div class="alert alert-danger obalsas-vote-error" role="alert">
            <strong><?= Text::_('COM_OSKARAZBALSAS_VOTE_NOT_ACCEPTED'); ?></strong>
            <span><?= htmlspecialchars($this->submissionError, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$this->item): ?>
        <div class="alert alert-warning"><?= Text::_('COM_OSKARAZBALSAS_VOTE_NOT_AVAILABLE'); ?></div>

    <?php elseif ($user->guest && !$this->eligible): ?>
        <div class="obalsas-vote-header">
            <h1><?= htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1>
        </div>
        <div class="alert alert-info"><?= Text::_('COM_OSKARAZBALSAS_LOGIN_REQUIRED'); ?></div>
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="border rounded p-4 h-100">
                    <h2 class="h4"><?= Text::_('COM_OSKARAZBALSAS_JOOMLA_LOGIN'); ?></h2>
                    <p><?= Text::_('COM_OSKARAZBALSAS_JOOMLA_LOGIN_DESC'); ?></p>
                    <a class="btn btn-primary" href="<?= Route::_('index.php?option=com_users&view=login&return=' . base64_encode((string) Uri::getInstance())); ?>">
                        <?= Text::_('JLOGIN'); ?>
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <form class="border rounded p-4 h-100" action="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.temporaryLogin'); ?>" method="post">
                    <h2 class="h4"><?= Text::_('COM_OSKARAZBALSAS_TEMPORARY_LOGIN_TITLE'); ?></h2>
                    <p><?= Text::_('COM_OSKARAZBALSAS_TEMPORARY_LOGIN_DESC'); ?></p>
                    <div class="mb-3">
                        <label class="form-label" for="temporary-login"><?= Text::_('COM_OSKARAZBALSAS_TEMPORARY_LOGIN'); ?></label>
                        <input class="form-control" id="temporary-login" name="temporary_login" autocomplete="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="temporary-password"><?= Text::_('JGLOBAL_PASSWORD'); ?></label>
                        <input class="form-control" type="password" id="temporary-password" name="temporary_password" autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-primary" type="submit"><?= Text::_('JLOGIN'); ?></button>
                    <input type="hidden" name="vote_id" value="<?= (int) $this->item->id; ?>">
                    <?= HTMLHelper::_('form.token'); ?>
                </form>
            </div>
        </div>

    <?php elseif (!$this->eligible): ?>
        <div class="obalsas-vote-header">
            <h1><?= htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1>
        </div>
        <div class="alert alert-danger"><?= Text::_('COM_OSKARAZBALSAS_NOT_ELIGIBLE'); ?></div>

    <?php elseif ($this->canViewResults && ($this->item->state === 'finished' || $this->hasVoted || $this->justSubmitted || $this->item->results_mode === 'immediate')): ?>
        <div class="obalsas-vote-header">
            <div>
                <h1><?= htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1>
                <?php if (!empty($this->item->description)): ?>
                    <div class="obalsas-vote-description"><?= $safeHtml->clean((string) $this->item->description, 'html'); ?></div>
                <?php endif; ?>
            </div>
            <span class="obalsas-state obalsas-state-<?= htmlspecialchars($this->item->state, ENT_QUOTES, 'UTF-8'); ?>">
                <?= Text::_('COM_OSKARAZBALSAS_STATE_' . strtoupper($this->item->state)); ?>
            </span>
        </div>

        <?php if ($this->justSubmitted): ?>
            <div class="alert alert-success obalsas-vote-success" role="status">
                <strong><?= Text::_('COM_OSKARAZBALSAS_VOTE_SUBMITTED'); ?></strong>
            </div>
        <?php endif; ?>

        <section class="obalsas-results">
            <h2><?= Text::_('COM_OSKARAZBALSAS_RESULTS_TITLE'); ?></h2>
            <div class="obalsas-results-summary">
                <div><span><?= Text::_('COM_OSKARAZBALSAS_RESULTS_ELIGIBLE'); ?></span><strong><?= (int) $this->statistics->eligible; ?></strong></div>
                <div><span><?= Text::_('COM_OSKARAZBALSAS_RESULTS_VOTED'); ?></span><strong><?= (int) $this->statistics->voted; ?></strong></div>
                <div><span><?= Text::_('COM_OSKARAZBALSAS_RESULTS_NOT_VOTED'); ?></span><strong><?= (int) $this->statistics->not_voted; ?></strong></div>
                <div><span><?= Text::_('COM_OSKARAZBALSAS_RESULTS_PARTICIPATION'); ?></span><strong><?= number_format((float) $this->statistics->participation, 2, ',', ' '); ?>%</strong></div>
            </div>

            <?php foreach ($this->statistics->questions as $question): ?>
                <div class="obalsas-result-question">
                    <h3><?= htmlspecialchars($question->title, ENT_QUOTES, 'UTF-8'); ?></h3>
                    <?php if (!empty($question->voting_started_at) || !empty($question->voting_finished_at)): ?>
                    <p class="obalsas-muted">
                        <?= Text::_('COM_OSKARAZBALSAS_QUESTION_VOTING_PERIOD'); ?>:
                        <?= !empty($question->voting_started_at) ? HTMLHelper::_('date', $question->voting_started_at, 'Y-m-d H:i:s') : '—'; ?>
                        –
                        <?= !empty($question->voting_finished_at) ? HTMLHelper::_('date', $question->voting_finished_at, 'Y-m-d H:i:s') : '—'; ?>
                    </p>
                    <?php endif; ?>
                    <?php foreach ($question->results as $result): ?>
                        <?php if (!empty($result->separator_before)): ?>
                            <div class="border-top border-3 my-3"></div>
                        <?php endif; ?>
                        <div class="obalsas-result-row">
                            <div class="obalsas-result-label">
                                <span>
                                    <?php if (in_array((string) ($question->question_type ?? ''), ['candidate_election', 'candidate_ranking'], true)): ?>
                                        <strong><?= (int) ($result->rank ?? 0); ?>.</strong>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($result->title, ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if (!empty($result->winner)): ?>
                                        <span class="badge bg-success"><?= Text::_('COM_OSKARAZBALSAS_ELECTED'); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($result->boundary_tie)): ?>
                                        <span class="badge bg-warning text-dark"><?= Text::_('COM_OSKARAZBALSAS_BOUNDARY_TIE'); ?></span>
                                    <?php endif; ?>
                                </span>
                                <strong><?= (int) $result->votes; ?> <?= (string) ($question->question_type ?? '') === 'candidate_ranking' ? Text::_('COM_OSKARAZBALSAS_POINTS_SHORT') : ''; ?> (<?= number_format((float) $result->percent, 2, ',', ' '); ?>%)</strong>
                            </div>
                            <div class="obalsas-result-track"><span style="width: <?= min(100, max(0, (float) $result->percent)); ?>%"></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <?php if ($this->statistics->quorum_required): ?>
                <div class="alert <?= $this->statistics->quorum_reached ? 'alert-success' : 'alert-danger'; ?>">
                    <?= Text::_($this->statistics->quorum_reached
                        ? 'COM_OSKARAZBALSAS_QUORUM_LEGAL'
                        : 'COM_OSKARAZBALSAS_QUORUM_INVALID'); ?>
                </div>
            <?php endif; ?>
        </section>

        <a class="btn btn-outline-primary" href="<?= Route::_('index.php?option=com_oskarazbalsas&view=votes'); ?>">
            <?= Text::_('COM_OSKARAZBALSAS_BACK_TO_VOTES'); ?>
        </a>

    <?php elseif ($this->hasVoted && $this->item->voting_mode === 'automatic'): ?>
        <div class="obalsas-vote-header"><h1><?= htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1></div>
        <?php if ($this->justSubmitted): ?>
            <div class="alert alert-success obalsas-vote-success" role="status">
                <strong><?= Text::_('COM_OSKARAZBALSAS_VOTE_SUBMITTED'); ?></strong>
            </div>
        <?php endif; ?>
        <div class="alert alert-info"><?= Text::_('COM_OSKARAZBALSAS_RESULTS_NOT_AVAILABLE'); ?></div>
        <a class="btn btn-outline-primary" href="<?= Route::_('index.php?option=com_oskarazbalsas&view=votes'); ?>"><?= Text::_('COM_OSKARAZBALSAS_BACK_TO_VOTES'); ?></a>

    <?php else: ?>
        <div class="obalsas-vote-header">
            <div>
                <h1><?= htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1>
                <?php if (!empty($this->item->description)): ?>
                    <div class="obalsas-vote-description"><?= $safeHtml->clean((string) $this->item->description, 'html'); ?></div>
                <?php endif; ?>
            </div>
            <span class="obalsas-state obalsas-state-<?= htmlspecialchars($this->item->state, ENT_QUOTES, 'UTF-8'); ?>">
                <?= Text::_('COM_OSKARAZBALSAS_STATE_' . strtoupper($this->item->state)); ?>
            </span>
        </div>

        <?php if ($this->item->voting_mode === 'manual' && $this->justSubmitted): ?>
            <div class="alert alert-success obalsas-vote-success" role="status">
                <strong><?= Text::_('COM_OSKARAZBALSAS_VOTE_SUBMITTED'); ?></strong>
            </div>
            <p class="obalsas-manual-refresh"><?= Text::_('COM_OSKARAZBALSAS_MANUAL_WAIT_NEXT_QUESTION'); ?></p>
            <a class="btn btn-outline-primary" href="<?= Route::_('index.php?option=com_oskarazbalsas&view=vote&id=' . (int) $this->item->id); ?>">
                <?= Text::_('COM_OSKARAZBALSAS_REFRESH'); ?>
            </a>
        <?php elseif ($this->item->voting_mode === 'manual' && !$this->questions): ?>
            <div class="alert alert-info"><?= Text::_('COM_OSKARAZBALSAS_MANUAL_WAITING_FOR_QUESTION'); ?></div>
        <?php elseif ($this->item->voting_mode === 'manual' && $this->hasVoted): ?>
            <div class="alert alert-success obalsas-vote-success" role="status">
                <strong><?= Text::_('COM_OSKARAZBALSAS_ALREADY_VOTED'); ?></strong>
            </div>
            <p class="obalsas-manual-refresh"><?= Text::_('COM_OSKARAZBALSAS_MANUAL_WAIT_NEXT_QUESTION'); ?></p>
            <a class="btn btn-outline-primary" href="<?= Route::_('index.php?option=com_oskarazbalsas&view=vote&id=' . (int) $this->item->id); ?>">
                <?= Text::_('COM_OSKARAZBALSAS_REFRESH'); ?>
            </a>
        <?php elseif (!$this->canVote): ?>
            <div class="alert alert-warning"><?= Text::_('COM_OSKARAZBALSAS_VOTE_NOT_OPEN'); ?></div>
        <?php elseif (!$this->questions): ?>
            <div class="alert alert-warning"><?= Text::_('COM_OSKARAZBALSAS_NO_QUESTIONS'); ?></div>
        <?php else: ?>
            <form
                action="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.submit'); ?>"
                method="post"
                class="obalsas-ballot"
                data-confirm-message="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_CONFIRM_VOTE_SUBMISSION'), ENT_QUOTES, 'UTF-8'); ?>"
                data-selection-required-message="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_SELECTION_REQUIRED_BEFORE_SUBMIT'), ENT_QUOTES, 'UTF-8'); ?>"
                data-ranking-required-message="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_RANKING_REQUIRED_BEFORE_SUBMIT'), ENT_QUOTES, 'UTF-8'); ?>"
            >
                <div class="obalsas-mobile-active-progress" aria-live="polite" aria-hidden="true">
                    <span class="obalsas-mobile-active-title"></span>
                    <strong>
                        <span class="visually-hidden"><?= Text::_('COM_OSKARAZBALSAS_MOBILE_SELECTION_PROGRESS'); ?></span>
                        <span class="obalsas-mobile-active-count">0</span> /
                        <span class="obalsas-mobile-active-maximum">0</span>
                    </strong>
                </div>
                <?php foreach ($this->questions as $index => $question): ?>
                    <?php
                    $questionNumber = $index + 1;
                    $isRanking = $question->question_type === 'candidate_ranking';
                    $inputType = in_array($question->question_type, ['multiple', 'candidate_election'], true) ? 'checkbox' : ($isRanking ? 'ranking' : 'radio');
                    $inputName = 'answers[' . (int) $question->id . ']' . ($inputType === 'checkbox' ? '[]' : '');
                    ?>
                    <section
                        class="obalsas-question"
                        data-mobile-title="<?= htmlspecialchars($questionNumber . '. ' . $question->title, ENT_QUOTES, 'UTF-8'); ?>"
                        data-mobile-maximum="<?= $isRanking ? max(1, (int) $question->seats_count) : ($inputType === 'checkbox' ? max(1, (int) $question->max_choices) : 1); ?>"
                        <?= $inputType === 'checkbox'
                            ? 'data-obalsas-multi-question data-min="' . (int) $question->min_choices
                                . '" data-max="' . (int) $question->max_choices . '"'
                            : ($isRanking
                                ? 'data-obalsas-ranking-question data-required-ranks="' . max(1, (int) $question->seats_count) . '"'
                                : ''); ?>
                    >
                        <div class="obalsas-question-heading">
                            <h2><?= $questionNumber; ?>. <?= htmlspecialchars($question->title, ENT_QUOTES, 'UTF-8'); ?></h2>
                            <?php if ((int) $question->required === 1): ?>
                                <span class="obalsas-required"><?= Text::_('COM_OSKARAZBALSAS_REQUIRED'); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($question->description)): ?>
                            <div class="obalsas-question-description"><?= $safeHtml->clean((string) $question->description, 'html'); ?></div>
                        <?php endif; ?>

                        <?php if ($isRanking): ?>
                            <div class="obalsas-ranking-status" aria-live="polite">
                                <strong><?= Text::_('COM_OSKARAZBALSAS_RANKING_PROGRESS'); ?>:
                                    <span class="obalsas-ranking-count">0</span> / <?= max(1, (int) $question->seats_count); ?>
                                </strong>
                                <span><?= Text::sprintf('COM_OSKARAZBALSAS_RANKING_POINTS_HELP', max(1, (int) $question->seats_count)); ?></span>
                            </div>
                        <?php elseif (in_array($question->question_type, ['multiple', 'candidate_election'], true)): ?>
                            <p class="obalsas-choice-help">
                                <?= Text::sprintf(
                                    'COM_OSKARAZBALSAS_CHOOSE_RANGE',
                                    (int) $question->min_choices,
                                    (int) $question->max_choices
                                ); ?>
                            </p>
                            <p class="obalsas-selection-counter" aria-live="polite">
                                <?= Text::sprintf(
                                    'COM_OSKARAZBALSAS_SELECTED_OF_ALLOWED',
                                    0,
                                    (int) $question->max_choices
                                ); ?>
                            </p>
                        <?php else: ?>
                            <p class="obalsas-choice-help"><?= Text::_('COM_OSKARAZBALSAS_CHOOSE_ONE'); ?></p>
                        <?php endif; ?>

                        <div class="obalsas-options">
                            <?php foreach ($question->options as $option): ?>
                                <label class="obalsas-option">
                                    <?php if (!$isRanking): ?>
                                    <input
                                        type="<?= $inputType; ?>"
                                        name="<?= $inputName; ?>"
                                        value="<?= (int) $option->id; ?>"
                                        <?= (int) $question->required === 1 && $inputType === 'radio' ? 'required' : ''; ?>
                                    >
                                    <?php endif; ?>
                                    <span class="obalsas-option-content">
                                        <?php if ((int) $option->show_photo === 1 && !empty($option->candidate_photo_snapshot)): ?>
                                            <img
                                                class="obalsas-candidate-photo"
                                                src="<?= htmlspecialchars(Uri::root() . ltrim($option->candidate_photo_snapshot, '/'), ENT_QUOTES, 'UTF-8'); ?>"
                                                alt="<?= htmlspecialchars($option->candidate_name_snapshot ?: $option->title, ENT_QUOTES, 'UTF-8'); ?>"
                                            >
                                        <?php endif; ?>
                                        <span>
                                            <strong><?= htmlspecialchars($option->title, ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <?php if ((int) $option->show_description === 1 && !empty($option->candidate_description_snapshot)): ?>
                                                <span class="obalsas-option-description"><?= $safeHtml->clean((string) $option->candidate_description_snapshot, 'html'); ?></span>
                                            <?php endif; ?>
                                            <?php if ((int) $option->show_email === 1 && !empty($option->candidate_email_snapshot)): ?>
                                                <span class="obalsas-option-meta"><?= htmlspecialchars($option->candidate_email_snapshot, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endif; ?>
                                            <?php if ((int) $option->show_phone === 1 && !empty($option->candidate_phone_snapshot)): ?>
                                                <span class="obalsas-option-meta"><?= htmlspecialchars($option->candidate_phone_snapshot, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </span>
                                    <?php if ($isRanking): ?>
                                    <select
                                        class="form-select obalsas-rank-select"
                                        name="answers[<?= (int) $question->id; ?>][<?= (int) $option->id; ?>]"
                                        aria-label="<?= htmlspecialchars($option->title, ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <option value="0"><?= Text::_('COM_OSKARAZBALSAS_NOT_RANKED'); ?></option>
                                        <?php for ($position = 1; $position <= max(1, (int) $question->seats_count); $position++): ?>
                                        <option value="<?= $position; ?>"><?= Text::sprintf('COM_OSKARAZBALSAS_RANK_POSITION_WITH_POINTS', $position, max(1, (int) $question->seats_count) - $position + 1); ?></option>
                                        <?php endfor; ?>
                                    </select>
                                    <?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>

                <div class="obalsas-submit-bar">
                    <div>
                        <strong><?= Text::_('COM_OSKARAZBALSAS_CONFIRM_BEFORE_SUBMIT'); ?></strong>
                        <div><?= Text::_($this->item->voting_mode === 'manual' ? 'COM_OSKARAZBALSAS_MANUAL_SUBMIT_IRREVERSIBLE' : 'COM_OSKARAZBALSAS_SUBMIT_IRREVERSIBLE'); ?></div>
                    </div>
                    <button
                        type="submit"
                        class="btn btn-primary btn-lg"
                        data-submitting-label="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_VOTE_SUBMITTING'), ENT_QUOTES, 'UTF-8'); ?>"
                    >
                        <?= Text::_('COM_OSKARAZBALSAS_VOTE_NOW'); ?>
                    </button>
                </div>

                <input type="hidden" name="vote_id" value="<?= (int) $this->item->id; ?>">
                <?= HTMLHelper::_('form.token'); ?>
            </form>
            <div
                class="obalsas-confirm-overlay"
                aria-hidden="true"
                data-empty-selection="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_NO_SELECTION'), ENT_QUOTES, 'UTF-8'); ?>"
            >
                <div class="obalsas-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="obalsas-confirm-title">
                    <h2 id="obalsas-confirm-title"><?= Text::_('COM_OSKARAZBALSAS_CONFIRM_SELECTION_TITLE'); ?></h2>
                    <p><?= Text::_('COM_OSKARAZBALSAS_CONFIRM_SELECTION_DESC'); ?></p>
                    <div class="obalsas-confirm-summary"></div>
                    <div class="obalsas-confirm-actions">
                        <button type="button" class="btn btn-outline-secondary obalsas-confirm-change">
                            <?= Text::_('COM_OSKARAZBALSAS_CHANGE_SELECTIONS'); ?>
                        </button>
                        <button type="button" class="btn btn-success obalsas-confirm-submit">
                            <?= Text::_('COM_OSKARAZBALSAS_CONFIRM_VOTE'); ?>
                        </button>
                    </div>
                </div>
            </div>
            <div
                class="obalsas-too-many-overlay"
                id="obalsas-too-many-overlay"
                role="alert"
                aria-live="assertive"
                aria-hidden="true"
                data-counter-template="<?= htmlspecialchars(Text::_('COM_OSKARAZBALSAS_SELECTED_OF_ALLOWED_JS'), ENT_QUOTES, 'UTF-8'); ?>"
            >
                <div class="obalsas-too-many-message">
                    <strong><?= Text::_('COM_OSKARAZBALSAS_TOO_MANY_SELECTIONS'); ?></strong>
                    <span><?= Text::_('COM_OSKARAZBALSAS_TOO_MANY_SELECTIONS_DESC'); ?></span>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($temporaryAuthenticated): ?>
        <div class="mt-4">
            <a class="btn btn-sm btn-outline-secondary" href="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.temporaryLogout&id=' . (int) $this->item->id . '&' . Session::getFormToken() . '=1'); ?>">
                <?= Text::_('JLOGOUT'); ?>
            </a>
        </div>
    <?php endif; ?>
</div>
