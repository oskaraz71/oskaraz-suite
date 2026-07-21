<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;

final class VoteTable extends Table
{
    public function __construct(DatabaseDriver $db)
    {
        parent::__construct('#__oskarazbalsas_votes', 'id', $db);
    }

    public function check(): bool
    {
        if (trim((string) $this->title) === '') {
            $this->setError('COM_OSKARAZBALSAS_ERROR_TITLE_REQUIRED');
            return false;
        }

        if (trim((string) $this->alias) === '') {
            $this->alias = Factory::getApplication()->getInput()->getString('jform[alias]', '');
        }

        return parent::check();
    }
}
