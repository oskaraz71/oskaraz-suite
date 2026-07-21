<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Model;
defined('_JEXEC') or die;
use Joomla\CMS\Factory; use Joomla\CMS\MVC\Model\AdminModel; use Joomla\CMS\Table\Table;
final class CandidateModel extends AdminModel { public function getTable($name='Candidate',$prefix='Administrator',$options=[]):Table{return parent::getTable($name,$prefix,$options);} public function getForm($data=[],$loadData=true){return $this->loadForm('com_oskarazbalsas.candidate','candidate',['control'=>'jform','load_data'=>$loadData])?:false;} protected function loadFormData(){ $app=Factory::getApplication(); return $app->getUserState('com_oskarazbalsas.edit.candidate.data',[]) ?: $this->getItem(); } protected function prepareTable($table):void{$d=Factory::getDate()->toSql();$u=(int)Factory::getApplication()->getIdentity()->id;if(empty($table->id)){$table->created=$d;$table->created_by=$u;}else{$table->modified=$d;$table->modified_by=$u;}}}
