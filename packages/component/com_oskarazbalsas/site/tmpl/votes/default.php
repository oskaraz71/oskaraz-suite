<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$user = Factory::getApplication()->getIdentity();
?>
<div class="obalsas-site obalsas-votes">
    <div class="obalsas-page-header">
        <div>
            <h1><?= Text::_('COM_OSKARAZBALSAS_MY_VOTES'); ?></h1>
            <p><?= Text::_('COM_OSKARAZBALSAS_MY_VOTES_DESC'); ?></p>
        </div>
    </div>

    <?php if ($user->guest): ?>
        <div class="alert alert-info"><?= Text::_('COM_OSKARAZBALSAS_LOGIN_REQUIRED'); ?></div>
    <?php elseif (!$this->items): ?>
        <div class="alert alert-secondary"><?= Text::_('COM_OSKARAZBALSAS_NO_VOTES_AVAILABLE'); ?></div>
    <?php else: ?>
        <div class="obalsas-vote-list">
            <?php foreach ($this->items as $item): ?>
                <?php $eligible = !empty($item->voter_id); ?>
                <article class="obalsas-vote-card">
                    <div class="obalsas-vote-card-main">
                        <div>
                            <h2><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8'); ?></h2>
                            <?php if (!empty($item->description)): ?>
                                <div class="obalsas-vote-card-description">
                                    <?= strip_tags($item->description); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <span class="obalsas-state obalsas-state-<?= htmlspecialchars($item->state, ENT_QUOTES, 'UTF-8'); ?>">
                            <?= Text::_('COM_OSKARAZBALSAS_STATE_' . strtoupper($item->state)); ?>
                        </span>
                    </div>

                    <div class="obalsas-vote-card-footer">
                        <div>
                            <?php if (!$eligible): ?>
                                <span class="obalsas-muted"><?= Text::_('COM_OSKARAZBALSAS_NOT_ELIGIBLE_SHORT'); ?></span>
                            <?php elseif ($item->state === 'finished'): ?>
                                <span class="obalsas-muted"><?= Text::_('COM_OSKARAZBALSAS_VOTE_FINISHED_STATUS'); ?></span>
                            <?php elseif (!empty($item->voted_at)): ?>
                                <span class="obalsas-complete"><?= Text::_('COM_OSKARAZBALSAS_VOTED'); ?></span>
                            <?php else: ?>
                                <span class="obalsas-open"><?= Text::_('COM_OSKARAZBALSAS_AWAITING_YOUR_VOTE'); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if ($eligible): ?>
                            <a class="btn btn-primary" href="<?= Route::_('index.php?option=com_oskarazbalsas&view=vote&id=' . (int) $item->id); ?>">
                                <?= ($item->state === 'finished' || !empty($item->voted_at))
                                    ? Text::_('COM_OSKARAZBALSAS_VIEW_VOTE')
                                    : Text::_('COM_OSKARAZBALSAS_VOTE_NOW'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
