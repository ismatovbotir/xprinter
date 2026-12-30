{{-- Confirm modal — included in admin + marketplace layouts --}}
<div id="x-confirm" aria-modal="true" role="dialog" style="display:none;position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:20px">
    <div id="x-confirm-backdrop" style="position:absolute;inset:0;background:rgba(10,27,61,0.45);backdrop-filter:blur(4px)"></div>
    <div style="position:relative;background:#fff;border-radius:20px;width:100%;max-width:400px;box-shadow:0 24px 64px rgba(10,27,61,0.18);overflow:hidden">

        {{-- Icon --}}
        <div style="display:flex;justify-content:center;padding:32px 32px 0">
            <div data-confirm-look="delete" class="flex size-15 items-center justify-center rounded-2xl bg-red/10 text-[#9F1239]">
                <svg viewBox="0 0 24 24" class="size-7.5 fill-none stroke-current stroke-2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 6h18M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6M9 6V4h6v2"/>
                </svg>
            </div>
            <div data-confirm-look="action" class="flex size-15 items-center justify-center rounded-2xl bg-blue-soft text-blue" hidden>
                <svg viewBox="0 0 24 24" class="size-7.5 fill-none stroke-current stroke-2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/><path d="M12 8v4.5M12 16h.01"/>
                </svg>
            </div>
        </div>

        {{-- Text --}}
        <div style="padding:20px 32px 28px;text-align:center">
            <div style="font-family:'Manrope',sans-serif;font-size:15px;font-weight:700;color:var(--ink);margin-bottom:10px">
                {{ __('cabinet.confirm') }}
            </div>
            <div id="x-confirm-msg" style="font-size:13.5px;color:var(--muted);line-height:1.6"></div>
        </div>

        {{-- Actions --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;border-top:1px solid var(--line)">
            <button id="x-confirm-cancel"
                    style="padding:16px;font-family:'Manrope',sans-serif;font-size:13px;font-weight:600;color:var(--muted);background:none;border:none;border-right:1px solid var(--line);cursor:pointer;transition:background .12s"
                    onmouseover="this.style.background='var(--bg-soft)'" onmouseout="this.style.background='none'">
                {{ __('cabinet.cancel') }}
            </button>
            <button id="x-confirm-ok" data-delete-label="{{ __('cabinet.delete') }}"
                    class="cursor-pointer border-0 bg-transparent p-4 font-sans text-[13px] font-semibold text-[#9F1239] transition-colors hover:bg-red/10 data-action:text-blue data-action:hover:bg-blue-soft">
                {{ __('cabinet.delete') }}
            </button>
        </div>

    </div>
</div>

<script>
(function () {
    var modal      = document.getElementById('x-confirm');
    var msgEl      = document.getElementById('x-confirm-msg');
    var btnOk      = document.getElementById('x-confirm-ok');
    var btnCancel  = document.getElementById('x-confirm-cancel');
    var backdrop   = document.getElementById('x-confirm-backdrop');
    var pending    = null;

    function open(form) {
        pending = form;
        msgEl.textContent = form.dataset.confirm;
        // data-confirm-ok="label": an action that deletes nothing, so no bin and no red button.
        var label = form.dataset.confirmOk;
        btnOk.textContent = label || btnOk.dataset.deleteLabel;
        btnOk.toggleAttribute('data-action', !!label);
        modal.querySelectorAll('[data-confirm-look]').forEach(function (el) {
            el.hidden = (el.dataset.confirmLook === 'action') !== !!label;
        });
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function close() {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        pending = null;
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.dataset.confirm) return;
        e.preventDefault();
        open(form);
    });

    btnOk.addEventListener('click', function () {
        if (!pending) return;
        var form = pending;
        delete form.dataset.confirm;
        close();
        form.submit();
    });

    btnCancel.addEventListener('click', close);
    backdrop.addEventListener('click', close);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') close();
    });
})();
</script>
