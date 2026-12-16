<?php
namespace Oskaras\Component\Memberreminders\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

$document = Factory::getDocument();

$document->addStyleSheet(
    Uri::root() .
    'media/com_memberreminders/css/admin.css?v=' . (int) @filemtime(JPATH_ROOT . '/media/com_memberreminders/css/admin.css')
);

class DisplayController extends BaseController
{
    protected $default_view = 'reminders';

    public function preview(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $this->input->set('view', 'reminders');
        $this->input->set('tab', 'send');
        parent::display();
    }
    public function send(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model = $this->getModel('Reminders', 'Administrator');
        $data = $this->input->post->getArray();
        // Preserve the email document: generic string filtering strips HTML.
        $data['body'] = $this->input->post->getRaw('body', '');
        $data['subject'] = $this->input->post->getString('subject', '');
        $data['additional_emails'] = $this->input->post->getString('additional_emails', '');
        $data['group_ids'] = $this->input->post->get('group_ids', [], 'array');
        if (trim($data['subject']) === '' || trim($data['body']) === '') {
            $this->app->enqueueMessage('Neišsiųsta: įrašykite laiško temą ir turinį.', 'error');
            $this->input->set('view', 'reminders');
            $this->input->set('tab', 'send');
            parent::display();
            return;
        }
        try {
            $data['send_mode']=$data['send_mode'] ?? 'now';
            $count=$model->scheduleReminders($data);
            $this->app->enqueueMessage('Kampanija įtraukta į eilę. Gavėjų: '.$count.'.');
            $this->setRedirect(Route::_('index.php?option=com_memberreminders&tab=scheduled&batch='.$data['schedule_key'],false));
            return;
        } catch (\InvalidArgumentException $e) {
            $this->app->enqueueMessage($e->getMessage(), 'error');
            $this->input->set('view', 'reminders');
            $this->input->set('tab', 'send');
            parent::display();
            return;
        }
    }

    public function campaignAction(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model=$this->getModel('Reminders','Administrator');
        $post=$this->input->post;
        $key=$post->getCmd('batch');
        $action=$post->getCmd('operation');
        $service=$model->campaigns();
        try {
            if ($action==='repeat') {
                if (!$model->schedulerReady()) throw new \InvalidArgumentException('Pirmiausia įjunkite planuoklio užduotį.');
                $newKey=$post->getCmd('new_key');
                $n=$service->repeat($key,$post->get('recipients',[],'array'),$newKey);
                $key=$newKey;
                $this->app->enqueueMessage('Sukurta nauja kampanija. Gavėjų: '.$n);
            } else {
                $this->app->enqueueMessage('Pakeista eilės įrašų: '.$service->change($key,$action));
            }
        } catch (\InvalidArgumentException $e) { $this->app->enqueueMessage($e->getMessage(),'warning'); }
        $this->setRedirect(Route::_('index.php?option=com_memberreminders&tab=scheduled&batch='.$key,false));
    }

    public function exportCampaign(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $key=$this->input->post->getCmd('batch');
        [$summary,$meta,$rows]=$this->getModel('Reminders','Administrator')->campaigns()->detail($key);
        $bytes=\Oskaras\Component\Memberreminders\Administrator\Service\CampaignReport::xlsx(
            $rows,Factory::getConfig()->get('offset','UTC'));
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="kampanija-'.$key.'.xlsx"');
        header('Cache-Control: private, no-store');
        echo $bytes;
        $this->app->close();
    }

    public function cancelScheduled(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model = $this->getModel('Reminders', 'Administrator');
        $model->cancelScheduled($this->input->post->getString('batch_key', ''));
        $this->app->enqueueMessage('Atšaukti dar nepradėti laiškai. Jau pradėto siuntimo sustabdyti negalima.');
        $this->setRedirect(Route::_('index.php?option=com_memberreminders&tab=scheduled', false));
    }

    public function saveTemplate(): void
{
    Session::checkToken('post') or die('Invalid Token');

    $data = $this->input->post->getArray();

    /*
     * Redaktoriaus HTML būtina paimti RAW režimu,
     * kad Joomla įvesties filtras nepašalintų <p>, <br>, nuorodų ir kt.
     */
    $data['template_body'] = $this->input->post->getRaw(
        'template_body',
        ''
    );

    $model = $this->getModel('Reminders', 'Administrator');
    $model->saveTemplate($data);

    $this->app->enqueueMessage('Šablonas išsaugotas.');

    $this->setRedirect(
        Route::_(
            'index.php?option=com_memberreminders&tab=templates',
            false
        )
    );
}

    public function saveSettings(): void
    {
        Session::checkToken('post') or die('Invalid Token');
        $model = $this->getModel('Reminders', 'Administrator');
        try {
            $model->saveSettings($this->input->post->getArray());
            $this->app->enqueueMessage('Nustatymai išsaugoti.');
        } catch (\InvalidArgumentException $e) { $this->app->enqueueMessage($e->getMessage(),'warning'); }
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

