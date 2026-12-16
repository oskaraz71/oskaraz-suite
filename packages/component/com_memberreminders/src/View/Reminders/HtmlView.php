<?php
namespace Oskaras\Component\Memberreminders\Administrator\View\Reminders;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

class HtmlView extends BaseHtmlView
{
    public array $preview = [];
    public ?array $excluded = null;
    public ?array $report = null;
    public array $history = [];
    public array $templates = [];
    public array $settings = [];
    public array $groups = [];
    public array $events = [];
    public array $currentTemplate = [];
    public string $tab = 'send';
    public array $scheduled = [];
    public array $campaign = [];
    public int $page = 0;
    public bool $schedulerReady = false;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $model = $this->getModel();
        $model->ensureTables();

        if (!$model->canUseComponent()) {
            throw new \RuntimeException('Neturite teisės naudotis komponentu.', 403);
        }

        $this->tab = $app->input->getCmd('tab', 'send');
        $this->settings = $model->getSettings();
        $this->templates = $model->getTemplates();
        $this->groups = $model->getUserGroups();
        $this->events = $model->getJEvents();
        $this->currentTemplate = $model->getSelectedTemplate($app->input->getArray());

        $this->schedulerReady = $model->schedulerReady();
        if ($this->tab === 'scheduled') {
            $service=$model->campaigns();
            $this->page=max(0,$app->input->getInt('page',0));
            $key=$app->input->getCmd('batch','');
            if ($key) $this->campaign=$service->detail($key);
            else $this->scheduled=$service->summary(null,$this->page);
        } elseif ($this->tab === 'history') {
            $this->history = $model->getHistory($app->input->getArray());
        } else {
            if ($this->tab==='send' && $app->input->getCmd('copy_batch','')) {
                [, $meta]=$model->campaigns()->detail($app->input->getCmd('copy_batch'));
                if (!$meta) throw new \RuntimeException('Nėra originalaus šablono.',404);
                $this->currentTemplate=$model->getSelectedTemplate(['template_id'=>$meta->template_id]);
                $this->currentTemplate['subject']=$meta->original_subject;
                $this->currentTemplate['body']=$meta->original_body;
                $app->input->set('filter','external_only');
                $app->input->set('event_id',$meta->event_id);
                $app->enqueueMessage('Nukopijuota tema ir turinys. Pasirinkite gavėjus ir patikrinkite renginį.');
            }
            $previewInput = $app->input->getArray();
            $previewInput['filter']=$app->input->getCmd('filter','all');
            $previewInput['group_ids'] = $app->input->get('group_ids', [], 'array');
            $previewInput['additional_emails'] = $app->input->getString('additional_emails', '');
            try {
                $excluded = $app->getIdentity()->authorise('core.admin') ? [] : null;
                $this->preview = $model->getPreview($previewInput, $excluded);
                $this->excluded = $excluded;
            } catch (\InvalidArgumentException $e) {
                $this->preview = [];
                $app->enqueueMessage($e->getMessage(), 'error');
            }
        }

        $this->report = $app->getUserState('com_memberreminders.report');
        $app->setUserState('com_memberreminders.report', null);

        ToolbarHelper::title(Text::_('COM_MEMBERREMINDERS_TITLE'), 'envelope');
        parent::display($tpl);
    }
}
