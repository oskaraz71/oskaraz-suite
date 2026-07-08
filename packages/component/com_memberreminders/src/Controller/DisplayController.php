<?php
namespace Oskaras\Component\Memberreminders\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Router\Route;

class DisplayController extends BaseController
{
    protected $default_view = 'reminders';

    public function send(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model = $this->getModel('Reminders', 'Administrator');
        $report = $model->sendReminders($this->input->post->getArray());
        $this->app->setUserState('com_memberreminders.report', $report);
        $this->setRedirect(Route::_('index.php?option=com_memberreminders', false));
    }

    public function saveTemplate(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model = $this->getModel('Reminders', 'Administrator');
        $model->saveTemplate($this->input->post->getArray());
        $this->app->enqueueMessage('Šablonas išsaugotas.');
        $this->setRedirect(Route::_('index.php?option=com_memberreminders&tab=templates', false));
    }

    public function saveSettings(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model = $this->getModel('Reminders', 'Administrator');
        $model->saveSettings($this->input->post->getArray());
        $this->app->enqueueMessage('Nustatymai išsaugoti.');
        $this->setRedirect(Route::_('index.php?option=com_memberreminders&tab=settings', false));
    }

    public function copyTemplate(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model = $this->getModel('Reminders', 'Administrator');
        $model->copyTemplate($this->input->post->getInt('template_id'));
        $this->app->enqueueMessage('Šablonas nukopijuotas.');
        $this->setRedirect(Route::_('index.php?option=com_memberreminders&tab=templates', false));
    }

    public function archiveTemplate(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model = $this->getModel('Reminders', 'Administrator');
        $model->archiveTemplate($this->input->post->getInt('template_id'));
        $this->app->enqueueMessage('Šablonas archyvuotas.');
        $this->setRedirect(Route::_('index.php?option=com_memberreminders&tab=templates', false));
    }
public function sendTest(): void
{
    Session::checkToken('post') or die('Invalid Token');

    $model = $this->getModel('Reminders', 'Administrator');

    try {
        $email = trim((string) $this->input->post->getString('test_email', ''));
        $result = $model->sendTestEmail($this->input->post->getArray(), $email);

        if ($result === true) {
            $this->app->enqueueMessage('Testinis laiškas išsiųstas.');
        } else {
            $this->app->enqueueMessage('Testinio laiško išsiųsti nepavyko.', 'error');
        }
    } catch (\Throwable $e) {
        $this->app->enqueueMessage('Klaida siunčiant testą: ' . $e->getMessage(), 'error');
    }

    $this->setRedirect(Route::_('index.php?option=com_memberreminders&tab=send', false));
}
    }

