<?php
/** @var \Oskaras\Component\Memberreminders\Administrator\View\Reminders\HtmlView $this */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$form = $this->formState;

$subject = $form['subject'] ?? 'Prisijungimo duomenys prie Vilniaus demokratų narių sistemos';
$body = $form['body'] ?? "Sveiki, {name},\n\nJums sukurta paskyra Demokratų sąjungos „Vardan Lietuvos“ Vilniaus miesto skyriaus narių sistemoje.\n\nPrisijungimo adresas:\n{login_url}\n\nJūsų prisijungimo vardas:\n{username}\n\nPradinis slaptažodis:\n{default_password}\n\nPrisijungus rekomenduojame pasikeisti slaptažodį į savo pasirinktą.\n\nJeigu šis slaptažodis neveikia arba esate jį pakeitę anksčiau, naudokite slaptažodžio atkūrimo funkciją:\n{reset_url}\n\nJeigu kiltų problemų prisijungiant, susisiekite su Vilniaus miesto skyriaus administracija.\n\nPagarbiai\nDemokratų sąjungos „Vardan Lietuvos“\nVilniaus miesto skyrius";
?>

<form action="<?php echo Route::_('index.php?option=com_memberreminders&task=reminders.send'); ?>" method="post" id="adminForm" name="adminForm">
    <div class="row">
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header">
                    <strong>Gavėjų atranka</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="filter_type">Filtras</label>
                        <select name="filter_type" id="filter_type" class="form-select">
                            <?php
                            $filter = $form['filter_type'] ?? 'never_logged';
                            $filters = [
                                'never_logged' => 'Neprisijungusiems',
                                'old_login' => 'Seniai prisijungusiems',
                                'default_password' => 'Su pradiniu slaptažodžiu',
                                'username' => 'Konkrečiam vartotojui pagal username',
                            ];
                            foreach ($filters as $value => $label) : ?>
                                <option value="<?php echo $value; ?>" <?php echo $filter === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="username">Username, jeigu pasirinktas konkretus vartotojas</label>
                        <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($form['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="days">Kiek dienų laikyti „seniai prisijungusiu“</label>
                        <input type="number" name="days" id="days" class="form-control" min="1" value="<?php echo (int) ($form['days'] ?? 90); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="limit">Siuntimo limitas</label>
                        <?php $limit = (string) ($form['limit'] ?? '25'); ?>
                        <select name="limit" id="limit" class="form-select">
                            <?php foreach (['10' => '10', '25' => '25', '50' => '50', '100' => '100', 'all' => 'Visi'] as $value => $label) : ?>
                                <option value="<?php echo $value; ?>" <?php echo $limit === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-check mb-3">
                        <input type="checkbox" name="skip_sent" id="skip_sent" value="1" class="form-check-input" <?php echo !empty($form['skip_sent']) || !isset($form['skip_sent']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="skip_sent">Siųsti tik tiems, kuriems šis prisijungimo laiškas dar nebuvo sėkmingai išsiųstas</label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="send_mode">Režimas</label>
                        <?php $mode = $form['send_mode'] ?? 'preview'; ?>
                        <select name="send_mode" id="send_mode" class="form-select">
                            <option value="preview" <?php echo $mode === 'preview' ? 'selected' : ''; ?>>Tik peržiūra</option>
                            <option value="send" <?php echo $mode === 'send' ? 'selected' : ''; ?>>Siųsti laiškus</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Vykdyti</button>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header">
                    <strong>Laiško šablonas</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="subject">Tema</label>
                        <input type="text" name="subject" id="subject" class="form-control" value="<?php echo htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="body">Laiško tekstas</label>
                        <textarea name="body" id="body" rows="14" class="form-control"><?php echo htmlspecialchars($body, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <div class="form-text">Galimi kintamieji: {name}, {username}, {email}, {login_url}, {reset_url}, {default_password}</div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="default_password">Pradinis slaptažodis</label>
                            <input type="text" name="default_password" id="default_password" class="form-control" value="<?php echo htmlspecialchars($form['default_password'] ?? 'Mano1Partija', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="login_url">Prisijungimo URL</label>
                            <input type="text" name="login_url" id="login_url" class="form-control" value="<?php echo htmlspecialchars($form['login_url'] ?? 'https://demokratai.online/prisijungti', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="reset_url">Slaptažodžio atkūrimo URL</label>
                            <input type="text" name="reset_url" id="reset_url" class="form-control" value="<?php echo htmlspecialchars($form['reset_url'] ?? 'https://demokratai.online/prisijungti?view=reset', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php if (!empty($this->report)) : ?>
    <div class="card mt-4">
        <div class="card-header">
            <strong>Ataskaita</strong>
        </div>
        <div class="card-body">
            <p>
                Režimas: <strong><?php echo $this->report['mode'] === 'send' ? 'Siuntimas' : 'Peržiūra'; ?></strong><br>
                Rasta gavėjų: <strong><?php echo (int) $this->report['found']; ?></strong><br>
                Išsiųsta: <strong><?php echo (int) $this->report['sent']; ?></strong><br>
                Klaidos: <strong><?php echo (int) $this->report['failed']; ?></strong>
            </p>

            <table class="table table-striped table-sm">
                <thead>
                    <tr>
                        <th>Vardas</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Būsena</th>
                        <th>Žinutė</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->report['rows'] as $row) : ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
