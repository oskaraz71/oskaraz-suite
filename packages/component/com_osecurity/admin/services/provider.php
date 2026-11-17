<?php
defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Component;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Oskaraz\\Component\\OSecurity'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Oskaraz\\Component\\OSecurity'));
        $container->set(ComponentInterface::class, static function (Container $container): ComponentInterface {
            return new Component($container->get(ComponentDispatcherFactoryInterface::class));
        });
    }
};


