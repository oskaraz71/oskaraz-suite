<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\CMS\Factory;

final class OrganizationlistField extends ListField
{
    protected $type = 'Organizationlist';

    protected function getOptions(): array
    {
        $options = [HTMLHelper::_('select.option', 0, Text::_('COM_OSKARAZBALSAS_ORGANIZATION_NEW'))];
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $rows = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('name')])
                ->from($db->quoteName('#__oskarazbalsas_organizations'))
                ->where($db->quoteName('state') . ' = 1')
                ->order($db->quoteName('name') . ' ASC')
        )->loadObjectList() ?: [];
        foreach ($rows as $row) {
            $options[] = HTMLHelper::_('select.option', (int) $row->id, (string) $row->name);
        }
        return array_merge(parent::getOptions(), $options);
    }
}
