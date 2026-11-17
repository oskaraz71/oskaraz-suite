<?php

namespace Oskaras\Component\Memberreminders\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

class RemindersController extends BaseController
{
    public function send(): void
    {
        if (!Session::checkToken('post')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        $app = Factory::getApplication();
        $user = $app->getIdentity();

        if (!$user || !$user->authorise('core.admin', 'com_memberreminders')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $input = $app->input;

        $options = [
            'filter_type'      => $input->post->getCmd('filter_type', 'never_logged'),
            'username'         => trim($input->post->getString('username', '')),
            'days'             => max(1, $input->post->getInt('days', 90)),
            'limit'            => $input->post->getString('limit', '25'),
            'skip_sent'        => (bool) $input->post->getInt('skip_sent', 1),
            'send_mode'        => $input->post->getCmd('send_mode', 'preview'),
            'subject'          => trim($input->post->getString('subject', '')),
            'body'             => $input->post->getRaw('body', ''),
            'default_password' => $input->post->getString('default_password', 'Mano1Partija'),
            'login_url'        => $input->post->getString('login_url', 'https://demokratai.online/prisijungti'),
            'reset_url'        => $input->post->getString('reset_url', 'https://demokratai.online/prisijungti?view=reset'),
        ];

        /** @var \Oskaras\Component\Memberreminders\Administrator\Model\RemindersModel $model */
        $model = $this->getModel('Reminders', 'Administrator');
        $report = $model->process($options);

        $app->setUserState('com_memberreminders.report', $report);
        $app->setUserState('com_memberreminders.form', $options);

        $this->setRedirect(Route::_('index.php?option=com_memberreminders&view=reminders', false));
    }
}
