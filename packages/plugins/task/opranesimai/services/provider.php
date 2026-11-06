<?php
defined('_JEXEC') or die;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Oskaraz\Plugin\Task\Opranesimai\Extension\Opranesimai;
return new class implements ServiceProviderInterface {
 public function register(Container $container){
  $container->set(PluginInterface::class,static function(Container $c){
   $plugin=new Opranesimai($c->get(DispatcherInterface::class),(array)PluginHelper::getPlugin('task','opranesimai'));
   $plugin->setApplication(Factory::getApplication());return $plugin;
  });
 }
};
