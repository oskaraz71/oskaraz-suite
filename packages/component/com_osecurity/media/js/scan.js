(function () {
    'use strict';

    const root = document.querySelector('[data-osecurity-scan]');
    if (!root) return;

    const options = Joomla.getOptions('com_osecurity.scan', {});
    const startButton = root.querySelector('[data-action="start"]');
    const stopButton = root.querySelector('[data-action="stop"]');
    const refreshButton = root.querySelector('[data-action="refresh"]');
    const statusNode = root.querySelector('[data-scan-status]');
    const progressNode = root.querySelector('[data-scan-progress]');
    const progressTrack = root.querySelector('.progress');
    const progressBar = root.querySelector('[data-scan-progress-bar]');
    let running = root.dataset.status === 'running';

    async function request(task) {
        const body = new URLSearchParams();
        body.set(options.token, '1');
        const response = await fetch(`index.php?option=com_osecurity&task=scan.${task}&format=json`, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        });
        const json = await response.json();
        if (!response.ok || json.success === false) throw new Error(json.message || `HTTP ${response.status}`);
        return json.data;
    }

    function render(state) {
        running = state.status === 'running';
        startButton.disabled = running;
        stopButton.disabled = !running;
        statusNode.textContent = options.labels?.[state.status] || state.status;
        progressNode.textContent = `${state.filesProcessed || 0} / ${state.filesTotal || 0}`;
        progressBar.style.width = `${state.progress || 0}%`;
        progressTrack?.setAttribute('aria-valuenow', state.progress || 0);
    }

    async function stepLoop() {
        while (running) {
            const state = await request('step');
            render(state);
            if (!running) {
                window.location.reload();
                return;
            }
            await new Promise(resolve => window.setTimeout(resolve, 80));
        }
    }

    startButton.addEventListener('click', async () => {
        try {
            render(await request('start'));
            await stepLoop();
        } catch (error) {
            statusNode.textContent = error.message;
            running = false;
            stopButton.disabled = true;
            startButton.disabled = false;
        }
    });

    stopButton.addEventListener('click', async () => {
        if (!running) return;
        render(await request('stop'));
        window.location.reload();
    });

    refreshButton.addEventListener('click', () => window.location.reload());

    render({
        status: root.dataset.status || 'idle',
        filesProcessed: Number(root.dataset.processed || 0),
        filesTotal: Number(root.dataset.total || 0),
        progress: Number(root.dataset.progress || 0)
    });
    if (running) stepLoop().catch(error => { statusNode.textContent = error.message; });
}());
