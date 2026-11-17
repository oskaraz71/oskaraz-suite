<?php
namespace Oskaraz\Component\Opranesimai\Administrator\Controller;
defined('_JEXEC') or die;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Toolbar\ToolbarHelper;
final class DisplayController extends BaseController {
 public function display($cachable=false,$urlparams=[]){
  ToolbarHelper::title('oPranešimai','bell');
  if($this->app->getIdentity()->authorise('core.options','com_opranesimai')){ToolbarHelper::preferences('com_opranesimai');}
  $url=htmlspecialchars(rtrim(preg_replace('#/+#','/',Uri::root(true)),'/').'/media/com_opranesimai/app/index.html',ENT_QUOTES,'UTF-8');
  echo '<section style="max-width:960px;margin:24px auto;padding:36px;border-radius:24px;background:white;box-shadow:0 12px 36px #172e5414;border:1px solid #dfe7f0"><p style="color:#245cdb;font-weight:700;letter-spacing:.12em">OSKARAZ SUITE</p><h1>oPranešimai</h1><p>Pranešimai, klausimai ir narių atsakymai vienoje vietoje.</p><p><a class="btn btn-primary" href="'.$url.'">Atverti pranešimų dėžutę →</a></p><h2>Pradžia</h2><p><strong>Siuntimo teisės:</strong> komponento Parinktys → Teisės → „Siųsti pranešimus“. Suteikite tik administratorių ar kitai pasirinktai grupei. Super administratoriai teisę turi; paprasti nariai tik gauna ir atsako.</p><p><strong>Prisijungimas telefone:</strong> prisijungimo lange palikite „Prisiminti mane šiame įrenginyje“. Turi veikti „System – Remember Me“ ir „Authentication – Cookie“ įskiepiai. Slaptažodžių programėlė nesaugo.</p><ol><li>Dėžutėje prisijunkite savo svetainės paskyra. Administratoriaus sesija gali būti atskira.</li><li>Administratoriaus paskyroje pasirinkite „Parengti telefono pranešimus“.</li><li>Įjunkite įskiepį „Task – oPranešimai“. Joomla planuoklyje sukurkite užduotį „oPranešimai: telefono pranešimai“, vykdomą kas minutę. Patikimam veikimui nustatykite serverio cron.</li><li>Telefone atverkite dėžutės nuorodą, įdiekite ją į pradžios ekraną ir įjunkite pranešimus. Administratoriaus dėžutėje pasirinkite „Pristatymo patikra“ — patikrinkite paskutinį užduoties paleidimą.</li></ol><p>Reikalingas HTTPS. Pranešimai telefone rodo tik bendrą perspėjimą; turinys pasiekiamas prisijungus. Narių tarpusavio pokalbių ir SMS nėra.</p></section>';
  return $this;
 }
}
