<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

namespace Oskaraz\Component\OskarazBalsas\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Database\ParameterType;

final class VoteController extends BaseController
{
    /**
     * Išsaugo prisijungusio balsuotojo biuletenį.
     */
    public function submit(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $answers = $app->getInput()->post->get('answers', [], 'array');
        $redirectQuery = '';

        try {
            $model = $this->getModel('Vote', 'Site');
            $model->submitBallot($voteId, is_array($answers) ? $answers : []);
            $app->setUserState('com_oskarazbalsas.vote_submitted.' . $voteId, true);
            $app->setUserState('com_oskarazbalsas.vote_error.' . $voteId, null);
            // A unique receipt prevents Joomla's guest page cache from serving
            // the pre-submit ballot form after the vote has been committed.
            $redirectQuery = '&submitted=1&receipt=' . bin2hex(random_bytes(12));
        } catch (\Throwable $exception) {
            $publicMessage = $exception instanceof \RuntimeException
                ? $exception->getMessage()
                : Text::_('COM_OSKARAZBALSAS_VOTE_SUBMIT_FAILED');
            if (!($exception instanceof \RuntimeException)) {
                Log::add($exception->getMessage(), Log::ERROR, 'com_oskarazbalsas');
            }
            $app->enqueueMessage($publicMessage, 'error');
            $app->setUserState('com_oskarazbalsas.vote_error.' . $voteId, $publicMessage);
            $redirectQuery = '&receipt=' . bin2hex(random_bytes(12));
        }

        $this->setRedirect(
            Route::_(
                'index.php?option=com_oskarazbalsas&view=vote&id=' . $voteId . $redirectQuery,
                false
            )
        );
    }

    public function temporaryLogin(): void
    {
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $login = strtoupper(trim($app->getInput()->post->getString('temporary_login')));
        $password = trim($app->getInput()->post->getString('temporary_password'));
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $now = Factory::getDate()->toSql();

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('id'),
                $db->quoteName('temporary_password_hash'),
                $db->quoteName('failed_login_attempts'),
                $db->quoteName('locked_until'),
            ])
            ->from($db->quoteName('#__oskarazbalsas_voters'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('temporary_login') . ' = :login')
            ->where($db->quoteName('source_type') . ' = ' . $db->quote('temporary'))
            ->where($db->quoteName('status') . ' = ' . $db->quote('eligible'))
            ->where('(' . $db->quoteName('expires_at') . ' IS NULL OR ' . $db->quoteName('expires_at') . ' >= :now)')
            ->bind(':voteId', $voteId, ParameterType::INTEGER)
            ->bind(':login', $login)
            ->bind(':now', $now);
        $voter = $db->setQuery($query)->loadObject();

        $isLocked = $voter && !empty($voter->locked_until) && (string) $voter->locked_until > $now;
        if (!$voter || $isLocked || !password_verify($password, (string) $voter->temporary_password_hash)) {
            if ($voter && !$isLocked) {
                $attempts = (int) $voter->failed_login_attempts + 1;
                $fields = [$db->quoteName('failed_login_attempts') . ' = ' . $attempts];
                if ($attempts >= 5) {
                    $lockedUntil = Factory::getDate('+15 minutes')->toSql();
                    $fields[] = $db->quoteName('locked_until') . ' = ' . $db->quote($lockedUntil);
                    $fields[] = $db->quoteName('failed_login_attempts') . ' = 0';
                }
                $db->setQuery(
                    $db->getQuery(true)
                        ->update($db->quoteName('#__oskarazbalsas_voters'))
                        ->set($fields)
                        ->where($db->quoteName('id') . ' = ' . (int) $voter->id)
                )->execute();
            }
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_TEMPORARY_LOGIN_FAILED'), 'error');
        } else {
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__oskarazbalsas_voters'))
                    ->set($db->quoteName('failed_login_attempts') . ' = 0')
                    ->set($db->quoteName('locked_until') . ' = NULL')
                    ->where($db->quoteName('id') . ' = ' . (int) $voter->id)
            )->execute();
            $this->establishTemporarySession($voteId, (int) $voter->id);
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_TEMPORARY_LOGIN_SUCCESS'), 'success');
        }

        $this->setRedirect(
            Route::_(
                'index.php?option=com_oskarazbalsas&view=vote&id=' . $voteId
                . '&access=' . bin2hex(random_bytes(12)),
                false
            )
        );
    }

    public function access(): void
    {
        $app = Factory::getApplication();
        $voteId = $app->getInput()->getInt('id');
        $personalVoterId = $app->getInput()->getInt('voter');
        $token = trim($app->getInput()->getString('token'));
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $now = Factory::getDate()->toSql();
        $voterId = 0;

        if ($personalVoterId > 0 && strlen($token) >= 32) {
            $tokenHash = hash('sha256', $token);
            $expected = hash_hmac(
                'sha256',
                $voteId . ':' . $personalVoterId,
                (string) Factory::getConfig()->get('secret')
            );

            $legacyTokenValid = strlen($token) === 64 && hash_equals($expected, $token);
            if ($legacyTokenValid || strlen($token) >= 32) {
                $query = $db->getQuery(true)
                    ->select($db->quoteName('v.id'))
                    ->from($db->quoteName('#__oskarazbalsas_voters', 'v'))
                    ->join(
                        'INNER',
                        $db->quoteName('#__oskarazbalsas_votes', 'b')
                        . ' ON b.id = v.vote_id'
                    )
                    ->where($db->quoteName('v.id') . ' = :voterId')
                    ->where($db->quoteName('v.vote_id') . ' = :voteId')
                    ->where($db->quoteName('v.status') . ' = ' . $db->quote('eligible'))
                    ->where($db->quoteName('b.link_voting') . ' = 1')
                    ->where(
                        $legacyTokenValid
                            ? $db->quoteName('v.access_token_hash') . ' IS NULL'
                            : $db->quoteName('v.access_token_hash') . ' = :tokenHash'
                    )
                    ->where(
                        '(' . $db->quoteName('v.expires_at') . ' IS NULL'
                        . ' OR ' . $db->quoteName('v.expires_at') . ' >= :now)'
                    )
                    ->bind(':voterId', $personalVoterId, ParameterType::INTEGER)
                    ->bind(':voteId', $voteId, ParameterType::INTEGER)
                    ->bind(':now', $now);
                if (!$legacyTokenValid) {
                    $query->bind(':tokenHash', $tokenHash);
                }
                $voterId = (int) $db->setQuery($query)->loadResult();
            }
        } else {
            // Backwards-compatible access for previously generated QR cards.
            $tokenHash = hash('sha256', $token);
            $query = $db->getQuery(true)
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__oskarazbalsas_voters'))
                ->where($db->quoteName('vote_id') . ' = :voteId')
                ->where($db->quoteName('access_token_hash') . ' = :tokenHash')
                ->where($db->quoteName('source_type') . ' = ' . $db->quote('temporary'))
                ->where($db->quoteName('status') . ' = ' . $db->quote('eligible'))
                ->where('(' . $db->quoteName('expires_at') . ' IS NULL OR ' . $db->quoteName('expires_at') . ' >= :now)')
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
                ->bind(':tokenHash', $tokenHash)
                ->bind(':now', $now);
            $voterId = (int) $db->setQuery($query)->loadResult();
        }

        if ($voterId > 0 && strlen($token) >= 32) {
            $this->establishTemporarySession($voteId, $voterId);
        } else {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_TEMPORARY_LINK_INVALID'), 'error');
        }

        // The secret token is deliberately removed from the browser address bar.
        $this->setRedirect(
            Route::_(
                'index.php?option=com_oskarazbalsas&view=vote&id=' . $voteId
                . '&access=' . bin2hex(random_bytes(12)),
                false
            )
        );
    }

    public function temporaryLogout(): void
    {
        Session::checkToken('get') or jexit(Text::_('JINVALID_TOKEN'));
        $app = Factory::getApplication();
        $voteId = $app->getInput()->getInt('id');
        $app->getSession()->clear('temporary_voter.' . $voteId, 'com_oskarazbalsas');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&id=' . $voteId, false));
    }

    private function establishTemporarySession(int $voteId, int $voterId): void
    {
        $app = Factory::getApplication();
        $app->getSession()->set('temporary_voter.' . $voteId, $voterId, 'com_oskarazbalsas');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__oskarazbalsas_voters'))
            ->set($db->quoteName('last_login_at') . ' = :now')
            ->where($db->quoteName('id') . ' = :voterId')
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->bind(':now', Factory::getDate()->toSql())
            ->bind(':voterId', $voterId, ParameterType::INTEGER)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }
}
