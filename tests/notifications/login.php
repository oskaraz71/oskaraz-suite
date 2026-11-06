<?php
namespace Joomla\CMS\Plugin {class PluginHelper {public static bool $enabled=true;public static function isEnabled($group,$name){return self::$enabled;}}}
namespace {
ob_start();require __DIR__.'/api.php';ob_end_clean();
require dirname(__DIR__,2).'/packages/component/com_opranesimai/site/src/Controller/SessionController.php';
Joomla\CMS\Uri\Uri::$scheme='https';
function loginPage(string $root):array{
 Joomla\CMS\Uri\Uri::$root=$root;$app=new TestApp(new TestAccount(0));
 $controller=new Oskaraz\Component\Opranesimai\Site\Controller\SessionController($app,new RequestInput(['return'=>base64_encode('https://evil.example/')]));
 ob_start();try{$controller->login();}catch(EndResponse $e){}return [ob_get_clean(),$app];
}
foreach([''=>'','/'=>'','//sub//'=>'/sub'] as $input=>$base){
 [$html,$app]=loginPage($input);
 check(str_contains($html,'action="'.$base.'/index.php?option=com_users&amp;task=user.login"'),'Core Joomla login handles credentials');
 check(str_contains($html,'name="remember" value="1" checked'),'Persistent login offered explicitly');
 check(str_contains($html,'name="test-token" value="1"'),'Core login CSRF field supplied');
 check(str_contains($html,'name="return" value="'.base64_encode($base.'/media/com_opranesimai/app/index.html').'"'),'Safe fixed return ignores attacker redirect');
 check(!str_contains($html,'evil.example')&&!str_contains($html,'<script'),'No attacker redirect or script/password storage');
 check($app->headers['Cache-Control']==='private, no-store','Login form never cached');
}
Joomla\CMS\Plugin\PluginHelper::$enabled=false;
[$html]=loginPage('');check(!str_contains($html,'name="remember"')&&str_contains($html,'išjungtas'),'Disabled plugins clearly reported');
Joomla\CMS\Uri\Uri::$scheme='http';reject(fn()=>loginPage(''),403,'Login form rejects insecure HTTP');
echo "All login form checks passed.\n";
}
