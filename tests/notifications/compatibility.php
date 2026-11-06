<?php
define('_JEXEC',1);
$root=$argv[1]??'';$loader=require $root.'/libraries/vendor/autoload.php';
$loader->addPsr4('Joomla\\Component\\Scheduler\\Administrator\\',$root.'/administrator/components/com_scheduler/src');
$source=dirname(__DIR__,2).'/packages/';
foreach(['component/com_opranesimai/admin/src/Controller/DisplayController.php','component/com_opranesimai/site/src/Controller/DisplayController.php','component/com_opranesimai/site/src/Controller/ApiController.php','component/com_opranesimai/site/src/Controller/SessionController.php','plugins/task/opranesimai/src/Extension/Opranesimai.php'] as $file){require $source.$file;echo 'Loaded '.$file.PHP_EOL;}
$provider=require $source.'component/com_opranesimai/admin/services/provider.php';
$container=new Joomla\DI\Container;$provider->register($container);
$container->set(Joomla\CMS\MVC\Factory\MVCFactoryInterface::class,new Joomla\CMS\MVC\Factory\MVCFactory('\\Oskaraz\\Component\\Opranesimai'));
$component=$container->get(Joomla\CMS\Extension\ComponentInterface::class);
if(!$component instanceof Joomla\CMS\Extension\MVCComponent)throw new RuntimeException('Invalid component provider');
echo 'Modern MVC component provider resolves with Joomla classes.'.PHP_EOL;
