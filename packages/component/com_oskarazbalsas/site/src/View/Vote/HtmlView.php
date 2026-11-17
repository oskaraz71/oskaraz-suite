<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

namespace Oskaraz\Component\OskarazBalsas\Site\View\Vote;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

final class HtmlView extends BaseHtmlView
{
    public $item;
    public array $questions = [];
    public bool $eligible = false;
    public bool $hasVoted = false;
    public bool $canVote = false;
    public bool $justSubmitted = false;
    public string $submissionError = '';
    public bool $canViewResults = false;
    public object $statistics;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private', true);
        $app->setHeader('Pragma', 'no-cache', true);
        $app->setHeader('Expires', '0', true);

        Factory::getDocument()->addStyleSheet(Uri::root() . 'media/com_oskarazbalsas/css/site.css');
        Factory::getDocument()->addScript(
            Uri::root() . 'media/com_oskarazbalsas/js/site-vote.js',
            ['version' => 'auto'],
            ['defer' => true]
        );

        $this->item = $this->get('Item');
        $this->questions = $this->get('Questions') ?: [];
        $this->eligible = (bool) $this->get('Eligible');
        $this->hasVoted = (bool) $this->get('HasVoted');
        $this->canVote = (bool) $this->get('CanVote');
        $this->canViewResults = (bool) $this->get('CanViewResults');
        $this->statistics = $this->get('Statistics');

        $voteId = (int) ($this->item->id ?? 0);
        $stateKey = 'com_oskarazbalsas.vote_submitted.' . $voteId;
        $this->justSubmitted = $app->getInput()->getBool('submitted')
            && (bool) $app->getUserState($stateKey, false);
        $app->setUserState($stateKey, null);
        if ($this->justSubmitted && in_array(
            (string) ($this->item->results_mode ?? ''),
            ['voters_voted', 'eligible', 'immediate'],
            true
        )) {
            $this->canViewResults = true;
        }
        $errorStateKey = 'com_oskarazbalsas.vote_error.' . $voteId;
        $this->submissionError = (string) $app->getUserState($errorStateKey, '');
        $app->setUserState($errorStateKey, null);

        Factory::getDocument()->setTitle(
            $this->item && !empty($this->item->title)
                ? (string) $this->item->title
                : Text::_('COM_OSKARAZBALSAS_VOTE_PAGE_TITLE')
        );

        parent::display($tpl);
    }
}
