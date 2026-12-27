{{--
  Makes the side menu groups collapsible. Include right after the menu's </nav>.
  $open: are groups open until the user closes them? The group of the current page is always open.
  The choice is kept in this browser. Without JavaScript the menu simply stays open.
--}}
<script>
(function () {
    const nav = document.querySelector('.sidebar-nav');
    const key = 'nav-groups:' + @json($panel);
    let saved = {};
    try { saved = JSON.parse(localStorage.getItem(key)) || {}; } catch (e) { /* storage is off: nothing is remembered */ }

    nav.querySelectorAll('.nav-section-label').forEach(function (label, index) {
        const items = document.createElement('div');
        items.id = 'nav-group-' + index;
        while (label.nextElementSibling && !label.nextElementSibling.classList.contains('nav-section-label')) {
            items.append(label.nextElementSibling);
        }

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'nav-section-label flex! w-full cursor-pointer items-center gap-2 rounded-lg border-0 bg-transparent py-1.5! text-left text-[11px]! font-semibold! text-muted! hover:text-ink!';
        button.setAttribute('aria-controls', items.id);
        button.append(label.textContent.trim());

        // A closed group still shows that something new waits inside.
        const dot = document.createElement('span');
        dot.className = 'size-1.5 rounded-full bg-[#f59e0b]';
        const waiting = items.querySelector('[data-nav-new], .nav-badge.orange');

        const arrow = document.createElement('span');
        arrow.className = 'ml-auto transition-transform motion-reduce:transition-none';
        arrow.setAttribute('aria-hidden', 'true');
        arrow.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display:block"><polyline points="6 9 12 15 18 9"/></svg>';
        button.append(dot, arrow);

        function set(open) {
            items.hidden = !open;
            button.setAttribute('aria-expanded', open);
            arrow.classList.toggle('-rotate-90', !open);
            dot.hidden = open || !waiting;
        }

        button.addEventListener('click', function () {
            set(items.hidden);
            saved[index] = !items.hidden;
            try { localStorage.setItem(key, JSON.stringify(saved)); } catch (e) { /* not remembered */ }
        });
        // The guided tour opens the group of the item it points at.
        items.addEventListener('nav:reveal', () => set(true));

        label.replaceWith(button);
        button.after(items);
        set(items.querySelector('.nav-item.active') ? true : saved[index] ?? @json($open));
    });
})();
</script>
