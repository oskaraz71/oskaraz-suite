<?php
defined('_JEXEC') or die;
class com_opranesimaiInstallerScript {
 public function preflight($type,$parent): bool {
  if($type==='uninstall'){return true;}
  if(version_compare(PHP_VERSION,'8.2.0','<')||version_compare(JVERSION,'5.3.0','<')||!extension_loaded('mbstring')){
   \Joomla\CMS\Factory::getApplication()->enqueueMessage('oPranešimai: reikia Joomla 5.3 ar naujesnės, PHP 8.2 ar naujesnės ir mbstring.','error');return false;
  }
  return true;
 }
}
