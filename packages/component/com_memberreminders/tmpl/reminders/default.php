<?php
defined('_JEXEC') or die;
use Oskaras\Component\Memberreminders\Administrator\Service\Delivery;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Factory;
use Joomla\CMS\Editor\Editor;
use Joomla\CMS\Uri\Uri;

$input = Factory::getApplication()->input;
$tab = $this->tab;
$filter = $input->getCmd('filter', 'all');
$days = $input->getInt('days', 90);
$limit = $input->getString('limit', $this->settings['default_limit'] ?? '25');
$username = $input->getString('username', '');
$groupIds = array_map('intval', $input->get('group_ids', [$input->getInt('group_id', 0)], 'array'));
$siteTimezone = (string)Factory::getConfig()->get('offset', 'UTC');
$eventId = $input->getInt('event_id', 0);
$onlyNotSent = $input->getInt('only_not_sent', 0);
$additionalEmails = $input->getString('additional_emails', '');
$tpl = $this->currentTemplate;
$subject = $input->getString('subject', $tpl['subject'] ?? '');
$body = $input->getRaw('body', $tpl['body'] ?? '');
$eventUrl = '';
foreach ($this->events as $ev) {
    if ((int)$ev->id === (int)$eventId) {
        $eventUrl = $ev->event_url ?? '';
        break;
    }
}

function mrActive($a,$b){ return $a===$b ? 'active' : ''; }
function mrH($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$variables = [
    '{name}' => 'Nario vardas',
    '{username}' => 'Prisijungimo vardas',
    '{email}' => 'El. pašto adresas',
    '{login_url}' => 'Prisijungimo nuoroda',
    '{reset_url}' => 'Slaptažodžio atkūrimo nuoroda',
    '{default_password}' => 'Pradinis slaptažodis',
    '{today}' => 'Šios dienos data',
    '{site_name}' => 'Svetainės pavadinimas',
    '{event_title}' => 'JEvents renginio pavadinimas',
    '{event_date}' => 'JEvents renginio data',
    '{event_location}' => 'JEvents renginio vieta',
    '{event_url}' => 'JEvents renginio nuoroda',
];
?>
<?php require JPATH_ADMINISTRATOR . '/components/com_memberreminders/tmpl/header.php'; ?>

<?php if ($tab === 'scheduled'): ?>
<?php include __DIR__ . '/scheduled.php'; ?>
<?php elseif ($tab === 'history'): ?>
<a class="btn btn-primary mb-3" href="<?= Route::_('index.php?option=com_memberreminders&tab=scheduled') ?>">Istorija pagal kampanijas</a>
<div class="mb-3">
<strong>Grįžusių laiškų patikra</strong> ·
<?php if (empty($this->settings['bounce_enabled'])): ?>Išjungta. Įjunkite skiltyje „Nustatymai“.
<?php elseif (!$this->schedulerReady): ?>Neaktyvus planuoklis.
<?php else: ?><?= mrH($this->settings['bounce_note'] ?? 'Laukiama pirmos patikros.') ?><?php endif; ?>
<div class="form-text">„Išsiųstas“ reiškia, kad siuntimo sistema priėmė laišką. Pristatymas nepatvirtintas. Grįžusios klaidos susiejamos tik su naujais laiškais pagal gavėją ir laiško ID.</div>
</div>
<form action="<?php echo Route::_('index.php'); ?>" method="get" class="mb-3">
    <input type="hidden" name="option" value="com_memberreminders"><input type="hidden" name="tab" value="history">
    <div class="row g-2">
        <div class="col-md"><input name="h_username" class="form-control" placeholder="Username" value="<?php echo mrH($input->getString('h_username','')); ?>"></div>
        <div class="col-md-2"><input name="h_email" class="form-control" placeholder="Email" value="<?php echo mrH($input->getString('h_email','')); ?>"></div>
        <div class="col-md-2"><select name="h_template" class="form-select"><option value="">Visi šablonai</option><?php foreach($this->templates as $t): ?><option value="<?php echo mrH($t->alias); ?>" <?php echo $input->getString('h_template')===$t->alias?'selected':''; ?>><?php echo mrH($t->title); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select name="h_status" class="form-select"><option value="">Būsena</option><?php foreach (Delivery::LABELS as $code=>$label): ?><option value="<?= $code ?>" <?= $input->getString('h_status')===$code?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><input type="date" name="h_date_from" class="form-control" value="<?php echo mrH($input->getString('h_date_from','')); ?>"></div>
        <div class="col-md-2"><input type="date" name="h_date_to" class="form-control" value="<?php echo mrH($input->getString('h_date_to','')); ?>"></div>
        <div class="col-auto"><button class="btn btn-secondary">Filtruoti</button></div>
    </div>
</form>
<div class="card"><div class="card-header"><strong>Siuntimų istorija</strong></div><div class="card-body">
<div class="ok-table-scroll" role="region" aria-label="Duomenų lentelė" tabindex="0"><table class="table table-striped"><thead><tr><th>Data (<?php echo mrH($siteTimezone); ?>)</th><th>Username</th><th>Email</th><th>Šablonas</th><th>Tema</th><th>Būsena</th><th>Pranešimas</th></tr></thead><tbody>
<?php foreach ($this->history as $row): ?><tr><td><?php echo mrH((new DateTimeImmutable($row->sent_at, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($siteTimezone))->format('Y-m-d H:i:s')); ?></td><td><?php echo mrH($row->username); ?></td><td><?php echo mrH($row->email); ?></td><td><?php echo mrH($row->template_key); ?></td><td><?php echo mrH($row->subject); ?></td><td style="font-weight:600;color:<?= in_array($row->status,['bounced','failed'],true)?'#a32121':($row->status==='delayed'?'#875200':'inherit') ?>"><?php echo mrH(Delivery::LABELS[$row->status] ?? $row->status); ?></td><td style="white-space:normal;overflow-wrap:anywhere;min-width:14rem"><?php echo mrH((string)$row->message); ?><?php if (!empty($row->delivery_id)): ?><details><summary>Laiško ID</summary><?= mrH($row->delivery_id) ?></details><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
</div></div>

<?php elseif ($tab === 'templates'): ?>
<div class="row"><div class="col-md-5"><div class="card"><div class="card-header d-flex justify-content-between align-items-center"><strong>Išsaugoti šablonai</strong><a class="btn btn-sm btn-success" href="<?php echo Route::_('index.php?option=com_memberreminders&tab=templates&new=1'); ?>">Naujas šablonas</a></div><div class="card-body">
<div class="ok-table-scroll" role="region" aria-label="Duomenų lentelė" tabindex="0"><table class="table table-striped"><thead><tr><th>Pavadinimas</th><th>Alias</th><th>Sisteminis</th><th>Veiksmai</th></tr></thead><tbody>
<?php foreach ($this->templates as $t): ?><tr><td><?php echo mrH($t->title); ?></td><td><?php echo mrH($t->alias); ?></td><td><?php echo $t->is_system ? 'Taip' : 'Ne'; ?></td><td>
<a class="btn btn-sm btn-secondary" href="<?php echo Route::_('index.php?option=com_memberreminders&tab=templates&template_id='.(int)$t->id); ?>">Redaguoti</a>
<form action="<?php echo Route::_('index.php?option=com_memberreminders&task=copyTemplate'); ?>" method="post" class="d-inline"><?php echo HTMLHelper::_('form.token'); ?><input type="hidden" name="template_id" value="<?php echo (int)$t->id; ?>"><button class="btn btn-sm btn-outline-primary">Kopijuoti</button></form>
<?php if (!$t->is_system): ?><form action="<?php echo Route::_('index.php?option=com_memberreminders&task=archiveTemplate'); ?>" method="post" class="d-inline" onsubmit="return confirm('Archyvuoti šabloną?');"><?php echo HTMLHelper::_('form.token'); ?><input type="hidden" name="template_id" value="<?php echo (int)$t->id; ?>"><button class="btn btn-sm btn-outline-danger">Archyvuoti</button></form><?php endif; ?>
</td></tr><?php endforeach; ?>
</tbody></table></div>
</div></div></div>
<div class="col-md-7"><form action="<?php echo Route::_('index.php?option=com_memberreminders&task=saveTemplate'); ?>" method="post"><div class="card"><div class="card-header"><strong>Šablono redagavimas</strong></div><div class="card-body">
<input type="hidden" name="template_id" value="<?php echo (int)($tpl['id'] ?? 0); ?>">
<label class="form-label">Pavadinimas</label><input class="form-control mb-2" name="template_title" value="<?php echo mrH($tpl['title'] ?? ''); ?>">
<label class="form-label">Alias</label><input class="form-control mb-2" name="template_alias" value="<?php echo mrH($tpl['alias'] ?? ''); ?>">
<label class="form-label">Tema</label><input class="form-control mb-2" name="subject" value="<?php echo mrH($tpl['subject'] ?? ''); ?>">
<label class="form-label">Laiško tekstas</label>
<?php
try {
    $editorName = Factory::getUser()->getParam('editor', Factory::getConfig()->get('editor'));
    echo Editor::getInstance($editorName)->display(
    'template_body',
    $tpl['body'] ?? '',
    '100%',
    '420',
    80,
    20,
    false
);
} catch (Throwable $e) {
   echo '<textarea id="template_body" class="form-control" name="template_body" rows="14">'
    . mrH($tpl['body'] ?? '')
    . '</textarea>';
}
?>
<div class="mt-3"><strong>Kintamieji:</strong><div class="d-flex flex-wrap gap-1 mt-2">
<?php foreach ($variables as $var => $desc): ?><button type="button" class="btn btn-sm btn-outline-secondary" onclick="mrInsertVariable('<?php echo mrH($var); ?>')" title="<?php echo mrH($desc); ?>"><?php echo mrH($var); ?></button><?php endforeach; ?>
</div><p class="small text-muted mt-2">Paspaudus kintamąjį, jis įterpiamas į redaktoriaus kursoriaus vietą.</p></div>
<?php echo HTMLHelper::_('form.token'); ?><button class="btn btn-primary">Išsaugoti šabloną</button>
</div></div></form></div></div>

<?php elseif ($tab === 'settings'): ?>
<form action="<?php echo Route::_('index.php?option=com_memberreminders&task=saveSettings'); ?>" method="post"><div class="card"><div class="card-header"><strong>Nustatymai</strong></div><div class="card-body">
<fieldset class="mb-3 border rounded p-3">
<legend class="fs-5">Siuntimo eilė</legend>
<div class="row g-3">
<?php foreach (['per_minute'=>['Laiškų per minutę',500], 'per_hour'=>['Laiškų per valandą',100000],
    'retry_count'=>['Papildomi bandymai',10], 'retry_minutes'=>['Tarpas tarp bandymų (min.)',1440],
    'window_from'=>['Siųsti nuo',0], 'window_to'=>['Siųsti iki',0]] as $key=>[$label,$max]): ?>
<div class="col-md-4"><label class="form-label" for="<?= $key ?>"><?= $label ?></label>
<input id="<?= $key ?>" class="form-control" required name="<?= $key ?>" type="<?= $max?'number':'time' ?>"
<?php if ($max): ?>min="<?= $key==='retry_count'?0:1 ?>" max="<?= $max ?>"<?php endif; ?>
value="<?= mrH($this->settings[$key] ?? \Oskaras\Component\Memberreminders\Administrator\Service\MailQueue::DEFAULTS[$key]) ?>"></div>
<?php endforeach; ?>
</div>
<p class="form-text">Ribos bendros visoms kampanijoms, įskaitant pakartojimus. Vienodas pradžios ir pabaigos laikas leidžia siųsti visą parą (<?= mrH($siteTimezone) ?>). Kartojami tik aiškūs laikini SMTP atmetimai. 0 papildomų bandymų išjungia kartojimą.</p>
</fieldset><fieldset class="mb-3 border rounded p-3">
<legend class="fs-5">Nepristatytų laiškų apskaita</legend>
<label><input type="checkbox" name="bounce_enabled" value="1" <?= !empty($this->settings['bounce_enabled'])?'checked':'' ?>> Automatiškai tikrinti grįžusius laiškus</label>
<p class="form-text">Esama „oKomunikacija“ planuoklio užduotis tikrins SMTP paskyros gautuosius (INBOX) tame pačiame serveryje per IMAP su TLS, 993 prievadu. Reikia įjungto SMTP autentifikavimo ir IMAP prieigos. Laiškai liks dėžutėje, skaitymo būsena nesikeis.</p>
<?php if (!$this->schedulerReady): ?><p class="alert alert-warning">Įjunkite „Task – oKomunikacija“ įskiepį ir aktyvuokite siuntimo užduotį „Joomla“ planuoklyje.</p><?php endif; ?>
</fieldset>
<label class="form-label">Prisijungimo URL</label><input name="login_url" class="form-control mb-2" value="<?php echo mrH($this->settings['login_url']); ?>">
<label class="form-label">Slaptažodžio atkūrimo URL</label><input name="reset_url" class="form-control mb-2" value="<?php echo mrH($this->settings['reset_url']); ?>">
<label class="form-label">Pradinis slaptažodis</label><input name="default_password" class="form-control mb-2" value="<?php echo mrH($this->settings['default_password']); ?>">
<label class="form-label">Numatytasis siuntimo limitas</label><select name="default_limit" class="form-select mb-3"><?php foreach(['10','25','50','100','all'] as $l): ?><option value="<?php echo $l; ?>" <?php echo $this->settings['default_limit']===$l?'selected':''; ?>><?php echo $l==='all'?'Visi':$l; ?></option><?php endforeach; ?></select>
<label class="form-label">Leidžiamos Joomla grupės</label>
<?php $allowed = array_map('intval', explode(',', (string)$this->settings['allowed_groups'])); foreach ($this->groups as $g): ?>
<div class="form-check"><input class="form-check-input" type="checkbox" name="allowed_groups[]" value="<?php echo (int)$g->id; ?>" <?php echo in_array((int)$g->id,$allowed,true)?'checked':''; ?>><label class="form-check-label"><?php echo mrH($g->title); ?> (ID <?php echo (int)$g->id; ?>)</label></div>
<?php endforeach; ?>
<?php echo HTMLHelper::_('form.token'); ?><button class="btn btn-primary mt-3">Išsaugoti nustatymus</button>
</div></div></form>

<?php else: ?>
<form action="<?php echo Route::_('index.php?option=com_memberreminders&task=send'); ?>" method="post" class="form-validate ok-compose-layout">
<input type="hidden" name="option" value="com_memberreminders"><input type="hidden" name="tab" value="send">
<div class="card mb-3 ok-recipients-card"><div class="card-header"><span class="ok-step" aria-hidden="true">01</span><strong>Gavėjai</strong></div><div class="card-body">
<div class="row g-3">
<div class="col-md-3">
    <label class="form-label">Šablonas</label>

    <select
        name="template_id"
        class="form-select"
        onchange="window.location.href='<?php echo Route::_('index.php?option=com_memberreminders&tab=send', false); ?>&template_id=' + encodeURIComponent(this.value);"
    >
        <?php foreach ($this->templates as $t): ?>
            <option
                value="<?php echo (int) $t->id; ?>"
                <?php echo (int) ($tpl['id'] ?? 0) === (int) $t->id ? 'selected' : ''; ?>
            >
                <?php echo mrH($t->title); ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="col-md-2">
    <label class="form-label">Filtras</label>
    <select name="filter" class="form-select">
        <option value="external_only" <?php echo $filter === 'external_only' ? 'selected' : ''; ?>>Tik įrašyti el. paštai</option>
        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>Visi</option>
        <option value="never_logged" <?php echo $filter === 'never_logged' ? 'selected' : ''; ?>>Neprisijungusiems</option>
        <option value="old_login" <?php echo $filter === 'old_login' ? 'selected' : ''; ?>>Seniai prisijungusiems</option>
        <option value="default_password" <?php echo $filter === 'default_password' ? 'selected' : ''; ?>>Su pradiniu slaptažodžiu</option>
        <option value="username" <?php echo $filter === 'username' ? 'selected' : ''; ?>>Pagal username</option>
    </select>
</div>
<div class="col-md-1"><label class="form-label">Dienos</label><input type="number" name="days" value="<?php echo (int)$days; ?>" min="1" class="form-control"></div>
<div class="col-md-2 ok-group-field"><fieldset><legend class="form-label">Gavėjų grupės</legend><div class="ok-group-options">
<?php foreach($this->groups as $g): ?><label class="ok-group-choice"><input type="checkbox" name="group_ids[]" value="<?php echo (int)$g->id; ?>" <?php echo in_array((int)$g->id, $groupIds, true)?'checked':''; ?>> <span><?php echo mrH($g->title); ?></span></label><?php endforeach; ?>
</div><div class="form-text">Nepasirinkus – visos grupės. Pasirinkus kelias – bet kurios iš jų nariai. Tas pats el. paštas įtraukiamas vieną kartą.</div></fieldset></div>
<div class="col-md-3"><label class="form-label">JEvents renginys</label><select name="event_id" class="form-select"><option value="0">Nepasirinkta</option><?php foreach($this->events as $ev): ?><option value="<?php echo (int)$ev->id; ?>" <?php echo $eventId===(int)$ev->id?'selected':''; ?>><?php echo mrH($ev->display_title ?? (($ev->title ?? '') . ' | ' . ($ev->start_date ?? '') . ' | ID: ' . (int)$ev->id)); ?></option><?php endforeach; ?></select><div class="form-text">Naudojama kintamiesiems {event_title}, {event_date}, {event_location}, {event_url}</div><?php if($eventUrl): ?><a class="btn btn-sm btn-outline-secondary mt-1" target="_blank" rel="noopener noreferrer" href="<?php echo mrH($eventUrl); ?>">Rodyti renginį</a><?php endif; ?></div>
<div class="col-md-1"><label class="form-label">Limitas</label><select name="limit" class="form-select"><?php foreach(['10'=>'10','25'=>'25','50'=>'50','100'=>'100','all'=>'Visi'] as $value=>$label): ?><option value="<?php echo $value; ?>" <?php echo (string)$limit===(string)$value?'selected':''; ?>><?php echo $label; ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><label class="form-label">Prisijungimo vardas</label><input type="text" name="username" value="<?php echo mrH($username); ?>" class="form-control"></div>
<div class="col-md-1 d-flex align-items-end"><label class="form-check"><input type="checkbox" name="only_not_sent" value="1" class="form-check-input" <?php echo $onlyNotSent?'checked':''; ?>> Tik dar nesiųstiems</label></div>
</div>
<div class="mt-3">
    <label class="form-label" for="additional_emails">Papildomi gavėjų el. paštai</label>
    <textarea class="form-control" id="additional_emails" name="additional_emails" rows="4" aria-describedby="additional-emails-help" placeholder="vardas@example.com&#10;kitas@example.com"><?php echo mrH($additionalEmails); ?></textarea>
    <div class="form-text" id="additional-emails-help">Įrašykite po vieną adresą eilutėje arba atskirkite kableliais ar kabliataškiais. Adresai pridedami prie filtrais atrinktų gavėjų, pasikartojimai pašalinami. Limitas taikomas tik svetainės vartotojams. „Tik dar nesiųstiems“ tikrina ir įrašytų adresų siuntimų istoriją pagal šabloną.</div>
    <div class="form-text">Įrašytiems gavėjams paskyros nekuriamos. Jų {name} reikšmė yra el. paštas, o prisijungimo vardo, slaptažodžio ir paskyros nuorodų kintamieji paliekami tušti. Jei norite siųsti tik įrašytiems adresams, pasirinkite filtrą „Tik įrašyti el. paštai“.</div>
</div>
<div class="mt-3"><button type="submit" formaction="<?php echo Route::_('index.php?option=com_memberreminders&task=preview'); ?>" formmethod="post" class="btn btn-secondary">Peržiūrėti gavėjus</button>
<?php if (!Factory::getApplication()->getIdentity()->authorise('core.admin')): ?>
<span class="form-text">Gavėjų diagnostiką gali matyti superadministratorius.</span>
<?php elseif (!is_file(__DIR__.'/diagnostics.php') || !property_exists($this,'excluded')): ?>
<div class="alert alert-warning">Trūksta gavėjų diagnostikos failų. Iš naujo įdiekite visą „oKomunikacija“ paketą.</div>
<?php elseif ($this->excluded !== null): ?>
<a href="#ok-exclusions" class="btn btn-primary" id="ok-show-exclusions">Gavėjų diagnostika (<?= count($this->excluded) ?>)</a>
<?php else: ?>
<span class="form-text">Diagnostika neparengta. Patikrinkite filtrus ir atnaujinkite gavėjų peržiūrą.</span>
<?php endif; ?></div>
</div></div>
<div class="card mb-3 ok-message-card">
    <div class="card-header">
        <span class="ok-step" aria-hidden="true">02</span><strong>Laiško turinys</strong>
    </div>

    <div class="card-body">
        <label class="form-label">Tema</label>

        <input
            type="text"
            name="subject"
            value="<?php echo mrH($subject); ?>"
            class="form-control mb-3"
        >

        <label class="form-label">Laiško tekstas</label>

        <?php
        try {
            $editorName = Factory::getUser()->getParam(
                'editor',
                Factory::getConfig()->get('editor')
            );

            echo Editor::getInstance($editorName)->display(
                'body',
                $body,
                '100%',
                '500',
                80,
                25,
                false
            );
        } catch (Throwable $e) {
            echo '<textarea id="body" name="body" rows="14" class="form-control">'
                . mrH($body)
                . '</textarea>';
        }
        ?>

        <p class="small mt-2">
            Kintamieji:
            {name},
            {username},
            {email},
            {login_url},
            {reset_url},
            {default_password},
            {today},
            {site_name},
            {event_title},
            {event_date},
            {event_location},
            {event_url}
        </p>
    </div>
</div>
<div class="card mb-3 ok-preview-card"><div class="card-header"><span class="ok-step" aria-hidden="true">03</span><strong>Gavėjų peržiūra ir siuntimas</strong></div><div class="card-body"><?php if (isset($this->excluded) && is_file(__DIR__.'/diagnostics.php')) require __DIR__.'/diagnostics.php'; ?>
<p>Bendras gavėjų skaičius (filtrai ir papildomi adresai): <strong><?php echo count($this->preview); ?></strong></p><div class="ok-table-scroll" role="region" aria-label="Duomenų lentelė" tabindex="0"><table class="table table-striped"><thead><tr><th>Vardas</th><th>Username</th><th>Email</th><th>Registracija</th><th>Pask. prisijungimas</th></tr></thead><tbody><?php foreach($this->preview as $row): ?><tr><td><?php echo mrH($row->name); ?></td><td><?php echo mrH(!empty($row->external) ? 'Pridėta rankiniu būdu' : $row->username); ?></td><td><?php echo mrH($row->email); ?></td><td><?php echo mrH($row->registerDate); ?></td><td><?php echo mrH($row->lastvisitDate); ?></td></tr><?php endforeach; ?></tbody></table></div><div class="ok-schedule-controls">
<label class="form-label" for="send_mode">Kada siųsti?</label>
<select id="send_mode" name="send_mode" class="form-select"><option value="now" <?php echo $input->getCmd('send_mode','now')==='now'?'selected':''; ?>>Siųsti dabar</option><option value="later" <?php echo $input->getCmd('send_mode')==='later'?'selected':''; ?>>Siųsti pasirinktu laiku</option></select>
<label class="form-label mt-3" for="schedule_at">Atidėto siuntimo data ir laikas (<?php echo mrH($siteTimezone); ?>)</label>
<input type="datetime-local" id="schedule_at" name="schedule_at" class="form-control" value="<?php echo mrH($input->getString('schedule_at','')); ?>">
<input type="hidden" name="schedule_key" value="<?php echo mrH($input->getString('schedule_key') ?: bin2hex(random_bytes(16))); ?>">
<p class="form-text">Abu režimai naudoja eilę. „Siųsti dabar“ pradės siuntimą per artimiausią leidžiamą planuoklio paleidimą. Išsaugomi dabartiniai gavėjai ir laiško turinys. Laikas – pagal svetainės laiko juostą. Siuntimą vykdo Joomla planuoklis, todėl jis prasidės per pirmą užduoties paleidimą po pasirinkto laiko.</p>
<?php if (!$this->schedulerReady): ?><p class="alert alert-warning">Visiems kampanijų siuntimams reikia įjungti „Task – oKomunikacija“ įskiepį ir sukurti aktyvią jo užduotį Joomla planuoklyje.</p><?php endif; ?>
</div>
<?php echo HTMLHelper::_('form.token'); ?><button type="submit" <?= $this->schedulerReady ? '' : 'disabled' ?> class="btn btn-danger" onclick="return confirm(document.getElementById('send_mode').value === 'later' ? 'Suplanuoti laiškus dabartiniam gavėjų sąrašui?' : 'Įtraukti laiškus į eilę dabar?');">Patvirtinti siuntimą</button></div></div>
</form>
<?php if (!empty($this->report)): ?><div class="card mb-3 border-success"><div class="card-header"><strong>Siuntimo ataskaita</strong></div><div class="card-body"><p>Rasta: <strong><?php echo mrH($this->report['found']); ?></strong></p><p>Limitas: <strong><?php echo mrH($this->report['limit']); ?></strong></p><p>Išsiųsta: <strong><?php echo mrH($this->report['sent']); ?></strong></p><p>Klaidos: <strong><?php echo mrH($this->report['failed']); ?></strong></p><div class="ok-table-scroll" role="region" aria-label="Duomenų lentelė" tabindex="0"><table class="table table-striped"><thead><tr><th>Vardas</th><th>Username</th><th>Email</th><th>Būsena</th><th>Pranešimas</th></tr></thead><tbody><?php foreach($this->report['rows'] as $row): ?><tr><td><?php echo mrH($row['name']); ?></td><td><?php echo mrH($row['username']); ?></td><td><?php echo mrH($row['email']); ?></td><td><?php echo mrH($row['status']); ?></td><td><?php echo mrH($row['message']); ?></td></tr><?php endforeach; ?></tbody></table></div></div></div><?php endif; ?>
<?php endif; ?>

<script>
document.getElementById('ok-show-exclusions')?.addEventListener('click', () => {
    document.getElementById('ok-exclusions').open = true;
    document.getElementById('ok-find')?.focus({preventScroll:true});
});
function mrInsertVariable(token) {
    if (window.tinyMCE && tinyMCE.activeEditor && !tinyMCE.activeEditor.isHidden()) {
        tinyMCE.activeEditor.execCommand('mceInsertContent', false, token);
        return;
    }
    const field = document.querySelector('[name="body"]');
    if (!field) return;
    field.focus();
    const start = field.selectionStart || 0;
    const end = field.selectionEnd || 0;
    field.value = field.value.substring(0, start) + token + field.value.substring(end);
    field.selectionStart = field.selectionEnd = start + token.length;
}
</script>
<?php include JPATH_ADMINISTRATOR . '/components/com_memberreminders/tmpl/footer.php'; ?>
