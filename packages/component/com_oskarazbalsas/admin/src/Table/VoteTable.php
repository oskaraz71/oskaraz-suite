<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Registry\Registry;
use Joomla\Database\DatabaseDriver;

final class VoteTable extends Table
{
    public function __construct(DatabaseDriver $db)
    {
        parent::__construct('#__oskarazbalsas_votes', 'id', $db);
    }

    public function bind($src, $ignore = ''): bool
    {
        if ($src instanceof Registry) {
            $src = $src->toArray();
        } elseif (is_object($src)) {
            $src = get_object_vars($src);
        }

        if (is_array($src)) {
            foreach (['starts_at', 'ends_at'] as $dateField) {
                if (!array_key_exists($dateField, $src)
                    || trim((string) $src[$dateField]) === ''
                    || in_array((string) $src[$dateField], ['0000-00-00', '0000-00-00 00:00:00'], true)) {
                    $src[$dateField] = null;
                }
            }
        }

        return parent::bind($src, $ignore);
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

        $allowedVisibility = ['secret', 'open'];
        $allowedVotingModes = ['automatic', 'manual'];
        $allowedResultsModes = ['after_close', 'voters_voted', 'eligible', 'immediate'];

        if (!in_array((string) $this->visibility, $allowedVisibility, true)) {
            $this->visibility = 'secret';
        }

        if (!in_array((string) $this->voting_mode, $allowedVotingModes, true)) {
            $this->voting_mode = 'automatic';
        }

        if (!in_array((string) $this->results_mode, $allowedResultsModes, true)) {
            $this->results_mode = 'after_close';
        }

        return parent::check();
    }
}
