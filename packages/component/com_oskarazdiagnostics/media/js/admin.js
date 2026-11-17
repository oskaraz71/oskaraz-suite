(() => {
    'use strict';
    const form = document.getElementById('od-meta-form');
    if (form) {
        let approved = false;
        const confirmation = document.getElementById('od-confirm');
        form.addEventListener('input', () => { approved = false; confirmation.hidden = true; });
        document.getElementById('od-use-suggestion')?.addEventListener('click', () => {
            form.elements.description.value = document.getElementById('od-suggestion').textContent;
            approved = false; confirmation.hidden = true;
        });
        document.getElementById('od-preview').addEventListener('click', () => {
            document.getElementById('od-diff').textContent = ['title', 'description'].map(name => {
                const field = form.elements[name];
                return `${name}\nBuvo: ${field.dataset.original || '(tuščia)'}\nBus: ${field.value || '(tuščia)'}`;
            }).join('\n\n');
            approved = true; confirmation.hidden = false;
        });
        form.addEventListener('submit', event => { if (!approved) event.preventDefault(); });
        document.getElementById('od-editor').scrollIntoView({block: 'start'});
    }
    const start = document.getElementById('od-batch');
    const stop = document.getElementById('od-stop');
    if (!start) return;
    let stopped = false;
    stop.addEventListener('click', () => { stopped = true; stop.disabled = true; });
    start.addEventListener('click', async () => {
        const urls = [...new Set(document.getElementById('od-queue').value.split(/\r?\n/).map(s => s.trim()).filter(Boolean))].slice(0, 50);
        const results = document.getElementById('od-batch-results');
        const progress = document.getElementById('od-progress');
        const titles = new Map();
        const descriptions = new Map();
        results.replaceChildren(); start.disabled = true; stop.disabled = false; stopped = false;
        let done = 0;
        try {
            const token = Joomla.getOptions('odiagnostic').token;
            for (const url of urls) {
                if (stopped) break;
                progress.textContent = `Tikrinama ${done + 1}/${urls.length}: ${url}`;
                const row = document.createElement('div'); row.className = 'od-finding';
                try {
                    const body = new URLSearchParams({url}); body.set(token, '1');
                    const response = await fetch('index.php?option=com_oskarazdiagnostics&task=audit.inspect&format=json', {method:'POST', body, credentials:'same-origin'});
                    const json = await response.json();
                    if (!json.success) throw new Error(json.message || 'Patikra nepavyko');
                    const report = json.data;
                    const notes = report.findings.map(f => `${f.field}: ${f.message}`);
                    if (report.redirects.length > 1) notes.push('Sitemap URL peradresuojamas.');
                    for (const [map, value, label] of [[titles, report.titles[0], 'title'], [descriptions, report.meta.description?.[0], 'description']]) {
                        if (value && map.has(value)) notes.push(`${label} sutampa su ${map.get(value)}`);
                        else if (value) map.set(value, url);
                    }
                    row.textContent = `${url} — HTTP ${report.status}. ${notes.join(' ') || 'Perspėjimų nerasta.'}`;
                } catch (error) {
                    row.classList.add('warning'); row.textContent = `${url} — Nepatikrinta: ${error.message}`;
                }
                results.append(row); done++;
                await new Promise(resolve => setTimeout(resolve, 600));
            }
            progress.textContent = `${stopped ? 'Sustabdyta' : 'Baigta'}: ${done}/${urls.length}. Dublikatų palyginimas apima tik šią partiją.`;
        } finally {
            start.disabled = false; stop.disabled = true;
        }
    });
})();
