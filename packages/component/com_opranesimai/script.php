<?php
defined('_JEXEC') or die;
class com_opranesimaiInstallerScript {
 public function postflight($type,$parent): void {
  if($type==='uninstall'){return;}
  $db=\Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
  foreach (['0.3.0','0.3.2'] as $version) {
  $sql=file_get_contents(JPATH_ADMINISTRATOR.'/components/com_opranesimai/sql/updates/mysql/'.$version.'.sql');
  if($sql===false){throw new \RuntimeException('Nerastas oPranešimų schemos atnaujinimas.');}
  $db->setQuery($sql)->execute();
  }
 }
 public function preflight($type,$parent): bool {
  if($type==='uninstall'){return true;}
  if(version_compare(PHP_VERSION,'8.2.0','<')||version_compare(JVERSION,'5.3.0','<')||!extension_loaded('mbstring')){
   \Joomla\CMS\Factory::getApplication()->enqueueMessage('oPranešimai: reikia Joomla 5.3 ar naujesnės, PHP 8.2 ar naujesnės ir mbstring.','error');return false;
  }
  return true;
 }
}
