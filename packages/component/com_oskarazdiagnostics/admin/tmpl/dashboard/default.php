<?php
declare(strict_types=1);
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
$d = $this->data;
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$link = static fn(string $tab, array $params = []): string => Route::_('index.php?' . http_build_query(array_merge(['option' => 'com_oskarazdiagnostics', 'tab' => $tab], $params)));
$token = HTMLHelper::_('form.token');
$post = Route::_('index.php?option=com_oskarazdiagnostics');
?>
<div class="od-shell">
    <header class="od-card od-header">
        <img src="<?= $e(Uri::root() . 'media/com_oskarazdiagnostics/images/diagnostics.svg') ?>" alt="" width="52" height="52">
        <div><span class="od-eyebrow">OSKARAZ SUITE</span><h1>oDiagnostic</h1><p>Patikrinkite svetainę, peržiūrėkite radinius ir papildykite metaduomenis.</p></div>
        <span class="od-badge">v0.1.0</span>
    </header>
    <nav class="od-tabs" aria-label="Diagnostikos skyriai">
        <?php foreach (['audit' => 'URL ir sitemap', 'metadata' => 'Metaduomenys', 'history' => 'Istorija', 'environment' => 'Aplinka'] as $tab => $label): ?>
            <a class="<?= $d['tab'] === $tab ? 'active' : '' ?>" href="<?= $link($tab) ?>"><?= $e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($d['tab'] === 'metadata'): ?>
    <section class="od-card">
        <h2>Straipsnių ir meniu metaduomenys</h2>
        <p>Tuščias laukelis nebūtinai reiškia trūkstamą HTML žymą: reikšmę gali suteikti meniu, šablonas ar įskiepis. Galutinį rezultatą patikrinkite URL auditu.</p>
        <form method="get" action="index.php" class="od-inline">
            <input type="hidden" name="option" value="com_oskarazdiagnostics"><input type="hidden" name="tab" value="metadata">
            <label>Šaltinis <select name="source"><option value="article">Joomla straipsniai</option><option value="menu" <?= $d['source'] === 'menu' ? 'selected' : '' ?>>Svetainės meniu</option></select></label>
            <label>Pavadinimas <input name="search" value="<?= $e($d['search']) ?>"></label><button class="od-button">Ieškoti</button>
        </form>
        <div class="od-scroll"><table class="od-table"><thead><tr><th>Puslapis</th><th>Naršyklės pavadinimas</th><th>Aprašymas</th><th>Veiksmai</th></tr></thead><tbody>
        <?php foreach ($d['listing']['rows'] as $row): ?>
            <tr><td><?= $e($row['name']) ?><small>ID <?= $row['id'] ?></small></td><td><?= $e($row['title'] ?: 'Automatinis / paveldimas') ?></td><td><?= $e($row['description'] ?: 'Neužpildyta šiame šaltinyje') ?></td><td>
                <?php if ($row['can_edit']): ?><a href="<?= $link('metadata', ['source' => $d['source'], 'edit_id' => $row['id']]) ?>">Redaguoti meta</a><br><a href="<?= Route::_($row['editor']) ?>">Joomla redaktorius</a><?php else: ?>Tik peržiūra<?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <div class="od-inline">
        <?php if ($d['page'] > 0): ?><a href="<?= $link('metadata', ['source' => $d['source'], 'search' => $d['search'], 'page' => $d['page'] - 1]) ?>">← Ankstesni</a><?php endif; ?>
        <?php if ($d['listing']['more']): ?><a href="<?= $link('metadata', ['source' => $d['source'], 'search' => $d['search'], 'page' => $d['page'] + 1]) ?>">Kiti 30 →</a><?php endif; ?>
        </div>
    </section>
    <?php if ($d['edit'] && $d['edit']['can_edit']): $row = $d['edit']; ?>
    <section class="od-card" id="od-editor">
        <h2><?= $e($row['name']) ?></h2>
        <p>Įrašymo vieta: <strong><?= $d['source'] === 'article' ? 'Joomla straipsnio naršyklės pavadinimas ir meta aprašymas' : 'Meniu elemento puslapio pavadinimas ir meta aprašymas' ?></strong>.</p>
        <p>Open Graph įskiepis straipsnio aprašymui naudoja metadesc. Socialinis pavadinimas gali likti straipsnio antraštė; šis langas jos nekeičia. SP Page Builder ir JEvents laukų tiesioginė integracija dar neįtraukta.</p>
        <form method="post" action="<?= $post ?>" id="od-meta-form">
            <input type="hidden" name="task" value="audit.save"><input type="hidden" name="source" value="<?= $e($d['source']) ?>"><input type="hidden" name="id" value="<?= $row['id'] ?>"><input type="hidden" name="version" value="<?= $e($row['version']) ?>">
            <label>Naršyklės pavadinimas <input name="title" maxlength="255" value="<?= $e($row['title']) ?>" data-original="<?= $e($row['title']) ?>"></label>
            <label>Meta aprašymas <textarea name="description" rows="4" maxlength="1000" data-original="<?= $e($row['description']) ?>"><?= $e($row['description']) ?></textarea></label>
            <?php if ($row['suggestion'] !== ''): ?>
            <details><summary>Pasiūlymas iš straipsnio teksto (be AI)</summary><p id="od-suggestion"><?= $e($row['suggestion']) ?></p><button type="button" class="od-button secondary" id="od-use-suggestion">Perkelti į aprašymo lauką</button><p>Tai teksto ištrauka. Prieš išsaugodami pataisykite sakinį ir patikrinkite tikslumą.</p></details>
            <?php endif; ?>
            <button type="button" class="od-button" id="od-preview">Peržiūrėti pakeitimus</button>
            <div id="od-confirm" hidden><h3>Pakeitimų peržiūra</h3><pre id="od-diff"></pre><button class="od-button">Patvirtinti ir išsaugoti</button></div>
            <?= $token ?>
        </form>
    </section>
    <?php endif; ?>

    <?php elseif ($d['tab'] === 'history'): ?>
    <section class="od-card"><h2>Metaduomenų pakeitimai</h2><p>Rodomi paskutiniai 30 pakeitimų. Grąžinimas leidžiamas tik jei metaduomenys po to nebuvo pakeisti.</p>
    <?php foreach ($d['history'] as $change): ?>
        <details><summary><?= $e($change['created_at'] . ' · ' . $change['source_type'] . ' #' . $change['source_id'] . ' · ' . $change['action'] . ' · naudotojas #' . $change['user_id']) ?></summary>
            <h3>Prieš</h3><pre><?= $e(json_encode(json_decode($change['before_json']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre><h3>Po</h3><pre><?= $e(json_encode(json_decode($change['after_json']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            <form method="post" action="<?= $post ?>"><input type="hidden" name="task" value="audit.restore"><input type="hidden" name="id" value="<?= (int) $change['id'] ?>"><?= $token ?><button class="od-button secondary">Grąžinti šiame įraše parodytas ankstesnes reikšmes</button></form>
        </details>
    <?php endforeach; ?></section>
    <section class="od-card"><h2>Jūsų URL patikrų istorija</h2><p>Saugoma iki 100 patikrų; čia pateiktos naujausios 20.</p>
    <?php foreach ($d['reports'] as $report): ?><details><summary><?= $e($report['created_at'] . ' · ' . $report['url']) ?></summary><pre><?= $e(json_encode(json_decode($report['report_json']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre></details><?php endforeach; ?>
    </section>

    <?php elseif ($d['tab'] === 'environment'): ?>
    <section class="od-card"><h2>Aplinka</h2><table class="od-table"><?php foreach ($d['environment'] as $key => $value): ?><tr><th><?= $e($key) ?></th><td><?= $e($value) ?></td></tr><?php endforeach; ?></table>
    <p>Patikros vyksta neprisijungusio lankytojo teisėmis. Slapukai ir administratoriaus sesija svetainei nepersiunčiami. Užklausos leidžiamos tik šios svetainės viešam IP.</p>
    <h3>robots.txt</h3><pre><?= $e($d['robots'] ?: 'Failas nerastas arba neperskaitytas.') ?></pre></section>

    <?php else: ?>
    <div class="od-grid">
    <section class="od-card"><h2>Vieno puslapio patikra</h2>
        <form method="post" action="<?= $post ?>"><input type="hidden" name="task" value="audit.inspect"><label>Viešas šios svetainės URL <input type="url" name="url" required value="<?= $e($d['root']) ?>"></label><?= $token ?><button class="od-button">Tikrinti HTML ir HTTP žymas</button></form>
        <p>Tikrinamos title, meta, canonical, Open Graph, Twitter, robots, kalbos ir JSON-LD žymos. JavaScript nevykdomas.</p>
    </section>
    <section class="od-card"><h2>Sitemap aptikimas</h2>
        <form method="post" action="<?= $post ?>"><input type="hidden" name="task" value="audit.sitemap"><label>Sitemap URL <input type="url" name="url" required list="od-candidates" value="<?= $e($d['candidates'][0]) ?>"></label>
        <datalist id="od-candidates"><?php foreach ($d['candidates'] as $url): ?><option value="<?= $e($url) ?>"><?php endforeach; ?></datalist><?= $token ?><button class="od-button">Perskaityti XML</button></form>
        <p>Adresai imami iš robots.txt ir įprastų sitemap vietų. Nurodytas adresas dar nėra patvirtintas veikiantis žemėlapis.</p>
    </section></div>
    <?php if ($map = $d['sitemap']): ?>
    <section class="od-card"><h2>XML perskaitytas: <?= (int) $map['count'] ?> įrašų</h2><p><?= $e($map['source']) ?><br>Tipas: <?= $e($map['type']) ?> · Tikslūs dublikatai: <?= (int) $map['duplicates'] ?> · <?= $e($map['checked_at']) ?></p>
    <?php if ($map['type'] === 'sitemapindex'): ?>
        <p>Tai žemėlapių indeksas. Pasirinkite vieną XML žemėlapį:</p>
        <?php foreach ($map['urls'] as $url): ?><form class="od-inline" method="post" action="<?= $post ?>"><input type="hidden" name="task" value="audit.sitemap"><input type="hidden" name="url" value="<?= $e($url) ?>"><?= $token ?><button class="od-button secondary"><?= $e($url) ?></button></form><?php endforeach; ?>
    <?php else: ?>
        <p>Vienu paleidimu tikrinama iki 50 pasirinktų URL. Adresai už šios svetainės ribų bus atmesti. Kalendoriaus nuorodomis gilyn neinama.</p>
        <label>URL eilė (vienas adresas eilutėje)<textarea id="od-queue" rows="5"><?= $e(implode("\n", array_slice($map['urls'], 0, 50))) ?></textarea></label>
        <button type="button" class="od-button" id="od-batch">Tikrinti eilę</button><button type="button" class="od-button secondary" id="od-stop" disabled>Sustabdyti po dabartinės užklausos</button>
        <p id="od-progress" role="status"></p><div id="od-batch-results" aria-live="polite"></div>
    <?php endif; ?></section>
    <?php endif; ?>
    <?php if ($report = $d['report']): ?>
    <section class="od-card"><h2>Paskutinė URL patikra</h2><p><?= $e($report['url']) ?> · HTTP <?= (int) $report['status'] ?> · <?= $e($report['checked_at']) ?></p><p><?= $e($report['scope']) ?></p>
        <?php if (!$report['findings']): ?><p>Šios patikros apimtyje perspėjimų nerasta.</p><?php endif; ?>
        <?php foreach ($report['findings'] as $finding): ?><div class="od-finding <?= $e($finding['level']) ?>"><strong><?= $e($finding['field']) ?></strong> — <?= $e($finding['message']) ?></div><?php endforeach; ?>
        <details><summary>Visos aptiktos žymos ir peradresavimai</summary><pre><?= $e(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre></details>
        <form method="post" action="<?= $post ?>"><input type="hidden" name="task" value="audit.export"><?= $token ?><button class="od-button secondary">Atsisiųsti JSON ataskaitą</button></form>
    </section>
    <?php endif; ?>
    <?php endif; ?>
    <footer>oDiagnostic · Oskaraz / Sprendimo Kodas · Automatinio turinio keitimo nėra.</footer>
</div>
