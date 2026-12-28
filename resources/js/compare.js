/*
 * Models chosen for comparison, kept in this browser only: { "label-printers": ["xp-365b", …], … }.
 * The /compare page takes its models from the address, so opening someone's link does not touch the visitor's
 * own list; it is updated when the visitor adds or removes a model there.
 */
const KEY = 'xp-compare';
const MAX = 4;
const bar = document.getElementById('compare-bar');
const page = document.querySelector('[data-compare-page]');
const names = JSON.parse(bar.dataset.groups);

function read() {
    try {
        const saved = JSON.parse(localStorage.getItem(KEY)) || {};
        return Object.fromEntries(Object.entries(saved)
            .filter(([group, models]) => names[group] && Array.isArray(models))
            .map(([group, models]) => [group, models.filter((m) => /^[a-z0-9-]+$/.test(m)).slice(0, MAX)])
            .filter(([, models]) => models.length));
    } catch (e) { return {}; }
}

let list = read();

function save() {
    list = Object.fromEntries(Object.entries(list).filter(([, models]) => models.length));
    try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) { /* private window: works until the page is left */ }
    draw();
}

const address = (models, group) => bar.dataset.url + '?m=' + models.join(',') + (group ? '&g=' + group : '');
const split = (text) => (text || '').split(',').filter(Boolean);

function draw() {
    document.querySelectorAll('[data-compare]').forEach((button) => {
        button.setAttribute('aria-pressed', String(!!list[button.dataset.group]?.includes(button.dataset.compare)));
    });
    const groups = Object.keys(list);
    bar.hidden = !!page || !groups.length;
    document.body.classList.toggle('pb-20', !bar.hidden);
    bar.querySelector('[data-links]').replaceChildren(...groups.map((group) => {
        const link = document.createElement('a');
        link.href = address(Object.values(list).flat(), group);
        link.className = 'shrink-0 whitespace-nowrap rounded-full bg-blue px-4 py-2 text-[13px] font-bold text-white no-underline hover:bg-blue-hi';
        link.textContent = `${names[group]} (${list[group].length})`;
        return link;
    }));
}

function say(text) {
    const note = bar.querySelector('[role=status]');
    note.textContent = text;
    clearTimeout(say.timer);
    say.timer = setTimeout(() => { note.textContent = ''; }, 5000);
}

document.addEventListener('click', async (e) => {
    const button = e.target.closest('[data-compare]');
    if (button) {
        list = read(); // another tab may have changed it
        const { compare: model, group } = button.dataset;
        const models = list[group] || [];
        if (models.includes(model)) {
            list[group] = models.filter((m) => m !== model);
            say('');
        } else if (models.length >= MAX) {
            return say(bar.dataset.full);
        } else {
            list[group] = [...models, model];
            say(models.length ? '' : bar.dataset.more);
        }
        return save();
    }

    const sync = e.target.closest('[data-compare-sync]');
    if (sync) {
        list[sync.dataset.group] = split(sync.dataset.compareSync);
        return save(); // and the link opens
    }

    if (e.target.closest('[data-compare-clear]')) {
        list = {};
        return save();
    }

    const share = e.target.closest('[data-compare-share]');
    if (share) {
        const label = share.dataset.label ??= share.textContent;
        try {
            if (navigator.share && matchMedia('(pointer: coarse)').matches) return await navigator.share({ title: document.title, url: location.href });
            await navigator.clipboard.writeText(location.href);
            share.textContent = share.dataset.done;
            setTimeout(() => { share.textContent = label; }, 2000);
        } catch (error) { /* closed by the visitor */ }
    }
});

document.querySelector('[data-compare-add]')?.addEventListener('change', (e) => {
    const { group, models, all } = e.target.dataset;
    if (!e.target.value) return;
    list[group] = [...split(models), e.target.value];
    save();
    location.href = address([...split(all), e.target.value], group);
});

addEventListener('storage', (e) => { if (e.key === KEY) { list = read(); draw(); } });
addEventListener('pageshow', (e) => { if (e.persisted) { list = read(); draw(); } }); // "Back" button

if (page) {
    const gone = split(page.dataset.gone);
    if (gone.length) {
        Object.keys(list).forEach((group) => { list[group] = list[group].filter((m) => !gone.includes(m)); });
        save();
    }
    const mine = Object.values(list).flat();
    if (page.dataset.empty && mine.length) location.replace(address(mine));
}
draw();
