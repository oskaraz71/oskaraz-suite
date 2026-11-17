<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

namespace Oskaraz\Component\OskarazBalsas\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    public array $stats = [];
    public array $recentVotes = [];

    public function display($tpl = null): void
    {
        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->registerAndUseStyle(
                'com_oskarazbalsas.admin',
                'media/com_oskarazbalsas/css/admin.css'
            );

        $db = Factory::getContainer()->get('DatabaseDriver');

        $rows = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('state'), 'COUNT(*) AS total'])
                ->from($db->quoteName('#__oskarazbalsas_votes'))
                ->group($db->quoteName('state'))
        )->loadAssocList('state', 'total');

        $this->stats = [
            'active'     => (int) ($rows['active'] ?? 0),
            'scheduled'  => (int) (($rows['ready'] ?? 0) + ($rows['draft'] ?? 0)),
            'finished'   => (int) ($rows['finished'] ?? 0),
            'candidates' => (int) $db->setQuery(
                $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName('#__oskarazbalsas_candidates'))
            )->loadResult(),
            'voters'     => (int) $db->setQuery(
                $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName('#__oskarazbalsas_voters'))
            )->loadResult(),
        ];

        $this->recentVotes = $db->setQuery(
            $db->getQuery(true)
                ->select([
                    $db->quoteName('id'),
                    $db->quoteName('title'),
                    $db->quoteName('state'),
                    $db->quoteName('starts_at'),
                    $db->quoteName('ends_at'),
                ])
                ->from($db->quoteName('#__oskarazbalsas_votes'))
                ->order($db->quoteName('id') . ' DESC'),
            0,
            5
        )->loadObjectList();

        Factory::getDocument()->setTitle(Text::_('COM_OSKARAZBALSAS_DASHBOARD_TITLE'));
        ToolbarHelper::title(Text::_('COM_OSKARAZBALSAS_DASHBOARD_TITLE'), 'check-circle');

        $user = Factory::getApplication()->getIdentity();

        if ($user->authorise('core.admin', 'com_oskarazbalsas')
            || $user->authorise('core.options', 'com_oskarazbalsas')) {
            ToolbarHelper::preferences('com_oskarazbalsas');
        }

        parent::display($tpl);
    }
}
