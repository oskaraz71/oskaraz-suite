<?php
defined('_JEXEC') or die;
$reasons = [];
foreach ($this->excluded as $person) {
    foreach ($person->reasons as $key=>$label) $reasons[$key] = $label;
}
?>
<details id="ok-exclusions" class="border rounded p-3 mb-3">
    <summary class="fw-bold">Gavėjų diagnostika · Į atranką nepateko <?= count($this->excluded) ?> paskyrų</summary>
    <p class="mt-2">Pakeitę filtrus spauskite „Peržiūrėti gavėjus“. Paskutinis stulpelis rodo, ar adresas vis tiek įtrauktas į šį siuntimą.</p>
    <?php if ($this->excluded): ?>
    <div class="row g-2 mb-2">
        <div class="col-md-6"><label for="ok-find">Vardas, prisijungimo vardas, el. paštas arba ID</label>
        <input id="ok-find" class="form-control" type="search" autocomplete="off"></div>
        <div class="col-md-6"><label for="ok-reason">Atmetimo priežastis</label>
        <select id="ok-reason" class="form-select"><option value="">Visos priežastys</option>
        <?php foreach ($reasons as $key=>$label): ?><option value="<?= mrH($key) ?>"><?= mrH($label) ?></option><?php endforeach; ?>
        </select></div>
    </div>
    <p role="status" id="ok-matches"></p>
    <div class="ok-table-scroll" style="max-height:28rem;overflow:auto" tabindex="0">
        <table class="table table-striped"><thead class="sticky-top"><tr><th>ID</th><th>Narys</th><th>El. paštas</th><th>Kodėl nepateko</th><th>Adresas gavėjų sąraše</th></tr></thead>
        <tbody>
        <?php foreach ($this->excluded as $person): ?>
        <tr data-reasons="<?= mrH(implode(' ',array_keys($person->reasons))) ?>">
            <td><?= (int)$person->id ?></td>
            <td><?= mrH($person->name) ?><br><small><?= mrH($person->username) ?></small></td>
            <td><?= mrH($person->email ?: '—') ?></td>
            <td style="white-space:normal;min-width:14rem"><?= mrH(implode(' · ',$person->reasons)) ?></td>
            <td style="white-space:normal"><?= mrH($person->coverage) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
    <script>
    (() => {
        const panel = document.getElementById('ok-exclusions');
        const find = panel.querySelector('#ok-find'), reason = panel.querySelector('#ok-reason');
        const rows = [...panel.querySelectorAll('tbody tr')].map(tr => ({
            tr, id: tr.cells[0].textContent, text: (tr.cells[1].textContent+' '+tr.cells[2].textContent).toLowerCase()
        }));
        function filter() {
            const query = find.value.trim().toLowerCase();
            let count = 0;
            for (const {tr,id,text} of rows) {
                tr.hidden = !(query === id || text.includes(query)) ||
                    (reason.value !== '' && !tr.dataset.reasons.split(' ').includes(reason.value));
                if (!tr.hidden) count++;
            }
            panel.querySelector('#ok-matches').textContent = 'Rodoma paskyrų: '+count+' iš '+rows.length;
        }
        find.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
        find.addEventListener('input', filter);
        reason.addEventListener('change', filter);
        filter();
    })();
    </script>
    <?php endif; ?>
</details>
