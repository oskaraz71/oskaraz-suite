<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Oskaras\Plugin\Task\Okomunikacija\Extension\Okomunikacija;

return new class implements ServiceProviderInterface {
    public function register(Container $container)
    {
        $container->set(PluginInterface::class, static function (Container $container) {
            $plugin = new Okomunikacija($container->get(DispatcherInterface::class), (array)PluginHelper::getPlugin('task', 'okomunikacija'));
            $plugin->setApplication(Factory::getApplication());
            return $plugin;
        });
    }
};
