<?php
namespace Oskaraz\Component\Opranesimai\Site\Controller;
defined('_JEXEC') or die;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Plugin\PluginHelper;

/** Passwords go directly to Joomla's login controller, never to our API. */
final class SessionController extends BaseController {
 public function login(): void {
  $uri=Uri::getInstance();
  if($uri->getScheme()!=='https'&&!in_array($uri->getHost(),['localhost','127.0.0.1','[::1]'],true)){
   throw new \RuntimeException('Prisijungimui būtinas HTTPS.',403);
  }
  $base=rtrim(preg_replace('#/+#','/',Uri::root(true)),'/');
  $escape=fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
  $app=$escape($base.'/media/com_opranesimai/app/');
  $action=$escape($base.'/index.php?option=com_users&task=user.login');
  // Fixed same-origin return; ignore untrusted query/return values.
  $return=$escape(base64_encode($base.'/media/com_opranesimai/app/index.html'));
  $token=$escape(Session::getFormToken());
  $remember=PluginHelper::isEnabled('system','remember')&&PluginHelper::isEnabled('authentication','cookie');
  $this->app->setHeader('Content-Type','text/html; charset=utf-8',true);
  $this->app->setHeader('Cache-Control','private, no-store',true);
  $this->app->setHeader('X-Content-Type-Options','nosniff',true);
  $this->app->setHeader('Content-Security-Policy',"default-src 'self'; script-src 'none'; style-src 'self'; img-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",true);
  $this->app->sendHeaders();
  echo '<!doctype html><html lang="lt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Prisijungti · oPranešimai</title><link rel="stylesheet" href="'.$app.'app.css"></head><body><main class="shell"><section class="card welcome"><div class="brand"><img src="'.$app.'icon-192.png" width="52" height="52" alt=""><h1>oPranešimai</h1></div><p>Prisijunkite savo svetainės paskyra.</p><form action="'.$action.'" method="post"><label for="username">Vartotojo vardas<input id="username" name="username" autocomplete="username" required autocapitalize="none" spellcheck="false"></label><label for="password">Slaptažodis<input id="password" name="password" type="password" autocomplete="current-password" required></label>';
  if($remember){
   echo '<label class="check"><input type="checkbox" name="remember" value="1" checked> Prisiminti mane šiame įrenginyje</label><p class="muted">Tik savo telefone. Joomla saugos prisijungimo raktą; programėlė slaptažodžio nesaugo. Prisijungimas galioja pagal svetainės nustatymus, o atsijungimas jį panaikina.</p>';
  }else{
   echo '<p role="status">Ilgesnis prisijungimas svetainėje išjungtas. Administratoriui reikia įjungti „System – Remember Me“ ir „Authentication – Cookie“ įskiepius.</p>';
  }
  echo '<input type="hidden" name="return" value="'.$return.'"><input type="hidden" name="'.$token.'" value="1"><button class="primary" type="submit">Prisijungti</button></form><p><a href="'.$app.'index.html">← Į dėžutę</a> · <a href="'.$escape($base.'/index.php?option=com_users&view=reset').'">Pamiršote slaptažodį?</a></p></section></main></body></html>';
  $this->app->close();
 }
}
