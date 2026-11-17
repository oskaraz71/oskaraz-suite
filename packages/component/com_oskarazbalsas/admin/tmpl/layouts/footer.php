<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
?>
  </main>
  <footer class="ob-footer">
    <div>
      <strong><?= Text::_('COM_OSKARAZBALSAS'); ?></strong>
      <span><?= Text::_('COM_OSKARAZBALSAS_FOOTER_DESCRIPTION'); ?></span>
    </div>
    <div class="ob-footer__meta">
      <span><?= Text::_('COM_OSKARAZBALSAS_VERSION'); ?> <?= htmlspecialchars($componentVersion ?? '0.0.0', ENT_QUOTES, 'UTF-8'); ?></span>
      <span>© 2026 <a href="https://oskaraz.lt" target="_blank" rel="noopener">Oskaraz</a> / <a href="https://sprendimokodas.lt" target="_blank" rel="noopener">Sprendimo Kodas</a></span>
    </div>
  </footer>
</div>
