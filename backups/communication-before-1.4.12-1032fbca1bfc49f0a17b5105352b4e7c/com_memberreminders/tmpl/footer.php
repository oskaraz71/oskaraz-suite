<?php
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
?>
<hr>
<div class="text-center text-muted small mt-4 mb-2">
    <strong><?php echo Text::_('COM_MEMBERREMINDERS'); ?> v<?php echo htmlspecialchars((string) ($componentVersion ?? '1.4.7'), ENT_QUOTES, 'UTF-8'); ?></strong><br>
    <?php echo Text::_('COM_MEMBERREMINDERS_FOOTER_CREATED_BY'); ?>
    <a href="https://www.oskaraz.lt/" target="_blank" rel="noopener noreferrer">Oskaraz</a>
    |
    <a href="https://sprendimokodas.lt/" target="_blank" rel="noopener noreferrer">Sprendimo Kodas</a>
</div>
