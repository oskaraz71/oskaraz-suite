<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Model;
defined('_JEXEC') or die;
use Joomla\CMS\MVC\Model\ListModel; use Joomla\Database\QueryInterface;
final class CandidatesModel extends ListModel { protected function getListQuery():QueryInterface{$db=$this->getDatabase();return $db->getQuery(true)->select('*')->from($db->quoteName('#__oskarazbalsas_candidates'))->order($db->quoteName('last_name').' ASC, '.$db->quoteName('first_name').' ASC');}}
