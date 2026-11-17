<?php
namespace Oskaraz\Component\Opranesimai\Site\Controller;
defined('_JEXEC') or die;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Uri\Uri;
final class DisplayController extends BaseController {
 public function display($cachable=false,$urlparams=[]){$this->setRedirect(Uri::root().'media/com_opranesimai/app/index.html');return $this;}
}
