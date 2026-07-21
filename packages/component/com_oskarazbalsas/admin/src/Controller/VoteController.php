<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Database\ParameterType;

final class VoteController extends FormController
{
    protected $view_list = 'votes';


    /**
     * Keep the administrator in the current voting record after pressing Save.
     * Joomla's default `save` task redirects to the list; for oBalsas, Save and
     * Apply intentionally have the same redirect behaviour.
     */
    public function save($key = null, $urlVar = null): bool
    {
        if ($this->getTask() === 'save') {
            // FormController neturi setTask() metodo. Pakeičiame vykdomą
            // užduotį tiesiogiai, kad Joomla taikytų `apply` nukreipimą
            // ir po išsaugojimo paliktų tą patį balsavimo įrašą atvertą.
            $this->task = 'apply';
        }

        return parent::save($key, $urlVar);
    }


    public function addVoters(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $jform = $app->getInput()->post->get('jform', [], 'array');
        $emails = trim((string) ($jform['voters_text'] ?? ''));
        $groups = (array) ($jform['user_groups'] ?? []);

        try {
            $model = $this->getModel('Vote', 'Administrator');
            $model->importVoters($voteId, $emails, $groups);
        } catch (\Throwable $exception) {
            $app->enqueueMessage($exception->getMessage(), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#voters', false));
    }

    public function deleteVoter(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $voterId = $app->getInput()->post->getInt('voter_id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__oskarazbalsas_voters'))
            ->where($db->quoteName('id') . ' = :voterId')
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('voted_at') . ' IS NULL')
            ->bind(':voterId', $voterId, ParameterType::INTEGER)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $db->setQuery($query)->execute();
        $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_VOTER_DELETED'), 'success');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
    }


    public function deleteVoters(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $voterIds = $app->getInput()->post->get('cid', [], 'array');
        $voterIds = array_values(array_unique(array_filter(array_map('intval', $voterIds))));

        if (!$voteId || !$voterIds) {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_NO_VOTERS_SELECTED'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
            return;
        }

        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__oskarazbalsas_voters'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('voted_at') . ' IS NULL')
            ->whereIn($db->quoteName('id'), $voterIds)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $db->setQuery($query)->execute();
        $removed = $db->getAffectedRows();

        $app->enqueueMessage(Text::sprintf('COM_OSKARAZBALSAS_VOTERS_REMOVED', $removed), 'success');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
    }

    public function remindVoter(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $voterId = $app->getInput()->post->getInt('voter_id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select(['v.email_snapshot', 'v.name_snapshot', 'v.voted_at', 'b.title'])
            ->from($db->quoteName('#__oskarazbalsas_voters', 'v'))
            ->join('INNER', $db->quoteName('#__oskarazbalsas_votes', 'b') . ' ON b.id = v.vote_id')
            ->where('v.id = :voterId')
            ->where('v.vote_id = :voteId')
            ->bind(':voterId', $voterId, ParameterType::INTEGER)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);
        $voter = $db->setQuery($query)->loadObject();

        if (!$voter || $voter->voted_at) {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_REMINDER_NOT_SENT'), 'warning');
        } else {
            $config = Factory::getConfig();
            $url = rtrim($app->get('live_site') ?: \Joomla\CMS\Uri\Uri::root(), '/')
                . '/index.php?option=com_oskarazbalsas&view=vote&id=' . $voteId;
            $mailer = Factory::getMailer();
            $mailer->setSender([$config->get('mailfrom'), $config->get('fromname')]);
            $mailer->addRecipient($voter->email_snapshot, $voter->name_snapshot);
            $mailer->setSubject(Text::sprintf('COM_OSKARAZBALSAS_REMINDER_SUBJECT', $voter->title));
            $mailer->isHtml(true);
            $mailer->setBody(Text::sprintf(
                'COM_OSKARAZBALSAS_REMINDER_BODY',
                htmlspecialchars($voter->name_snapshot, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($voter->title, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
            ));
            $mailer->Send();
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_REMINDER_SENT'), 'success');
        }

        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
    }


    public function startQuestion(): void { $this->changeQuestionState('active'); }
    public function pauseQuestion(): void { $this->changeQuestionState('paused'); }
    public function resumeQuestion(): void { $this->changeQuestionState('active'); }
    public function finishQuestion(): void { $this->changeQuestionState('finished'); }

    private function changeQuestionState(string $state): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $questionId = $app->getInput()->post->getInt('question_id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

        $vote = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('voting_mode'), $db->quoteName('state')])
                ->from($db->quoteName('#__oskarazbalsas_votes'))
                ->where($db->quoteName('id') . ' = :voteId')
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
        )->loadObject();

        if (!$vote || $vote->voting_mode !== 'manual') {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_MANUAL_MODE_REQUIRED'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#questions', false));
            return;
        }

        $now = Factory::getDate()->toSql();
        $db->transactionStart();

        try {
            if ($state === 'active') {
                $query = $db->getQuery(true)
                    ->update($db->quoteName('#__oskarazbalsas_questions'))
                    ->set($db->quoteName('voting_state') . ' = ' . $db->quote('paused'))
                    ->where($db->quoteName('vote_id') . ' = :voteId')
                    ->where($db->quoteName('id') . ' <> :questionId')
                    ->where($db->quoteName('voting_state') . ' = ' . $db->quote('active'))
                    ->bind(':voteId', $voteId, ParameterType::INTEGER)
                    ->bind(':questionId', $questionId, ParameterType::INTEGER);
                $db->setQuery($query)->execute();
            }

            $sets = [$db->quoteName('voting_state') . ' = :state'];
            if ($state === 'active') {
                $sets[] = $db->quoteName('voting_started_at') . ' = COALESCE(' . $db->quoteName('voting_started_at') . ', :now)';
            }
            if ($state === 'finished') {
                $sets[] = $db->quoteName('voting_finished_at') . ' = :now';
            }

            $query = $db->getQuery(true)
                ->update($db->quoteName('#__oskarazbalsas_questions'))
                ->set($sets)
                ->where($db->quoteName('id') . ' = :questionId')
                ->where($db->quoteName('vote_id') . ' = :voteId')
                ->where($db->quoteName('voting_state') . ' <> ' . $db->quote('finished'))
                ->bind(':state', $state)
                ->bind(':now', $now)
                ->bind(':questionId', $questionId, ParameterType::INTEGER)
                ->bind(':voteId', $voteId, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            $audit = (object) [
                'vote_id' => $voteId,
                'user_id' => (int) $app->getIdentity()->id,
                'action' => 'question_' . $state,
                'ip_address' => (string) $app->input->server->getString('REMOTE_ADDR'),
                'details' => json_encode(['question_id' => $questionId, 'state' => $state], JSON_UNESCAPED_UNICODE),
                'created' => $now,
            ];
            $db->insertObject('#__oskarazbalsas_audit', $audit);
            $db->transactionCommit();
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_QUESTION_STATE_CHANGED'), 'success');
        } catch (\Throwable $exception) {
            $db->transactionRollback();
            $app->enqueueMessage($exception->getMessage(), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#questions', false));
    }

    public function startTest(): void { $this->changeState('test', 'test_started', 'COM_OSKARAZBALSAS_TEST_STARTED'); }
    public function startOfficial(): void { $this->changeState('active', 'official_started', 'COM_OSKARAZBALSAS_OFFICIAL_STARTED'); }
    public function pauseVote(): void { $this->changeState('paused', 'vote_paused', 'COM_OSKARAZBALSAS_VOTE_PAUSED'); }
    public function resumeVote(): void { $this->changeState('active', 'vote_resumed', 'COM_OSKARAZBALSAS_VOTE_RESUMED'); }
    public function finishVote(): void { $this->changeState('finished', 'vote_finished', 'COM_OSKARAZBALSAS_VOTE_FINISHED'); }

    private function changeState(string $state, string $action, string $messageKey): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
        $app = Factory::getApplication(); $voteId = $app->getInput()->post->getInt('vote_id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class); $now = Factory::getDate()->toSql(); $uid=(int)$app->getIdentity()->id;
        $fields = [$db->quoteName('state').' = :state'];
        if($state==='active'){$fields[]=$db->quoteName('started_at').' = COALESCE('.$db->quoteName('started_at').', :now)';$fields[]=$db->quoteName('started_by').' = CASE WHEN '.$db->quoteName('started_by').' = 0 THEN :uid ELSE '.$db->quoteName('started_by').' END';}
        if($state==='paused'){$fields[]=$db->quoteName('paused_at').' = :now';$fields[]=$db->quoteName('paused_by').' = :uid';}
        if($state==='finished'){$fields[]=$db->quoteName('finished_at').' = :now';$fields[]=$db->quoteName('finished_by').' = :uid';}
        $q=$db->getQuery(true)->update($db->quoteName('#__oskarazbalsas_votes'))->set($fields)->where($db->quoteName('id').' = :id')->bind(':state',$state)->bind(':id',$voteId,ParameterType::INTEGER)->bind(':now',$now)->bind(':uid',$uid,ParameterType::INTEGER);$db->setQuery($q)->execute();
        $audit=(object)['vote_id'=>$voteId,'user_id'=>$uid,'action'=>$action,'ip_address'=>(string)$app->input->server->getString('REMOTE_ADDR'),'details'=>json_encode(['state'=>$state],JSON_UNESCAPED_UNICODE),'created'=>$now];$db->insertObject('#__oskarazbalsas_audit',$audit);
        $app->enqueueMessage(Text::_($messageKey),'success');$this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id='.$voteId,false));
    }

    public function sendReminders(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select(['v.id','v.email_snapshot','v.name_snapshot','b.title'])
            ->from($db->quoteName('#__oskarazbalsas_voters','v'))
            ->join('INNER', $db->quoteName('#__oskarazbalsas_votes','b').' ON b.id=v.vote_id')
            ->where('v.vote_id = :voteId')->where('v.voted_at IS NULL')->where('v.status = '.$db->quote('eligible'))
            ->bind(':voteId',$voteId,ParameterType::INTEGER);
        $voters=$db->setQuery($query)->loadObjectList();
        $config=Factory::getConfig(); $sent=0; $failed=0;
        $url=rtrim($app->get('live_site') ?: \Joomla\CMS\Uri\Uri::root(),'/').'/index.php?option=com_oskarazbalsas&view=vote&id='.$voteId;
        foreach($voters as $voter){
            try{
                $mailer=Factory::getMailer();
                $mailer->setSender([$config->get('mailfrom'),$config->get('fromname')]);
                $mailer->addRecipient($voter->email_snapshot,$voter->name_snapshot);
                $mailer->setSubject(Text::sprintf('COM_OSKARAZBALSAS_REMINDER_SUBJECT',$voter->title));
                $mailer->isHtml(true);
                $mailer->setBody(Text::sprintf('COM_OSKARAZBALSAS_REMINDER_BODY',htmlspecialchars($voter->name_snapshot,ENT_QUOTES,'UTF-8'),htmlspecialchars($voter->title,ENT_QUOTES,'UTF-8'),htmlspecialchars($url,ENT_QUOTES,'UTF-8')));
                $mailer->Send(); $sent++;
                $notification=(object)['vote_id'=>$voteId,'voter_id'=>(int)$voter->id,'channel'=>'email','notification_type'=>'reminder','recipient'=>$voter->email_snapshot,'status'=>'sent','provider_reference'=>'','sent_at'=>Factory::getDate()->toSql(),'delivered_at'=>null,'error_message'=>null,'created'=>Factory::getDate()->toSql()];
                $db->insertObject('#__oskarazbalsas_notifications',$notification);
            }catch(\Throwable $e){$failed++;}
        }
        $app->enqueueMessage(Text::sprintf('COM_OSKARAZBALSAS_BULK_REMINDER_RESULT',$sent,$failed),$failed?'warning':'success');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id='.$voteId,false));
    }
}
