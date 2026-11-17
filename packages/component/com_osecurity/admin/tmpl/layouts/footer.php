<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
?>
  </main>
  <footer class="osec-footer">
    <div><strong>oSecurity</strong><span><?= Text::_('COM_OSECURITY_FOOTER_DESCRIPTION'); ?></span></div>
    <div class="osec-footer__meta">
      <span><?= Text::_('COM_OSECURITY_LAST_SCAN'); ?>: <?= htmlspecialchars((string) ($this->scanState['updatedAt'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span>
      <span>© 2026 <a href="https://oskaraz.lt" target="_blank" rel="noopener">Oskaraz</a> / <a href="https://sprendimokodas.lt" target="_blank" rel="noopener">Sprendimo Kodas</a></span>
    </div>
  </footer>
</div>
