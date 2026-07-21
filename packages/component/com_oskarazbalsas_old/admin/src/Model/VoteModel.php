<?php
namespace Oskaraz\Component\OskarazEbalsas\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\CMS\UCM\UCMType;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\ParameterType;

final class VoteModel extends AdminModel
{
    public function getTable($name = 'Vote', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_oskarazebalsas.vote', 'vote', ['control' => 'jform', 'load_data' => $loadData]);
        return $form ?: false;
    }

    protected function loadFormData()
    {
        $app = Factory::getApplication();
        $data = $app->getUserState('com_oskarazebalsas.edit.vote.data', []);
        if (!$data) {
            $data = $this->getItem();
            if (!empty($data->id)) {
                $db = $this->getDatabase();
                $query = $db->getQuery(true)
                    ->select($db->quoteName('title'))
                    ->from($db->quoteName('#__oskarazebalsas_options'))
                    ->where($db->quoteName('vote_id') . ' = :voteId')
                    ->bind(':voteId', $data->id, ParameterType::INTEGER)
                    ->order($db->quoteName('ordering') . ' ASC');
                $data->options_text = implode("\n", $db->setQuery($query)->loadColumn());
            }
        }
        return $data;
    }

    protected function prepareTable($table): void
    {
        $date = Factory::getDate()->toSql();
        $userId = (int) Factory::getApplication()->getIdentity()->id;
        if (empty($table->id)) {
            $table->created = $date;
            $table->created_by = $userId;
        } else {
            $table->modified = $date;
            $table->modified_by = $userId;
        }
    }

    public function save($data): bool
    {
        $optionsText = (string) ($data['options_text'] ?? '');
        unset($data['options_text']);

        if (!parent::save($data)) {
            return false;
        }

        $voteId = (int) $this->getState($this->getName() . '.id');
        $options = array_values(array_filter(array_map('trim', preg_split('/\R/u', $optionsText) ?: []), static fn($v) => $v !== ''));
        $db = $this->getDatabase();
        $db->transactionStart();
        try {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__oskarazebalsas_options'))
                ->where($db->quoteName('vote_id') . ' = :voteId')
                ->bind(':voteId', $voteId, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            foreach ($options as $ordering => $title) {
                $object = (object) [
                    'vote_id' => $voteId,
                    'title' => $title,
                    'ordering' => $ordering + 1,
                    'state' => 1,
                ];
                $db->insertObject('#__oskarazebalsas_options', $object);
            }
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            $this->setError($e->getMessage());
            return false;
        }
        return true;
    }
}
