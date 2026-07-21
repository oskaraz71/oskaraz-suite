<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Table;
defined('_JEXEC') or die;
use Joomla\CMS\Table\Table; use Joomla\Database\DatabaseDriver;
final class CandidateTable extends Table { public function __construct(DatabaseDriver $db){parent::__construct('#__oskarazbalsas_candidates','id',$db);} public function check(): bool { if(trim((string)$this->first_name)===''||trim((string)$this->last_name)===''){ $this->setError('COM_OSKARAZBALSAS_ERROR_CANDIDATE_NAME_REQUIRED'); return false;} return parent::check();}}
