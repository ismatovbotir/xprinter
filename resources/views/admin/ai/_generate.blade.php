{{--
  "Generate" block for a content form. Put it inside the <form>.
  $form: key of ContentWriter::FORMS; $placeholder: topic example;
  $context: form field names sent as context; $facts: fixed context (label => text).
--}}
@php $ai = \App\Models\AiSetting::current(); @endphp
@if($ai->enabled && $ai->content_tools && $ai->resolvedKey())
<div class="card mb-4 flex flex-col gap-3 p-5" data-ai-form="{{ $form }}"
     data-ai-context="{{ json_encode($context ?? []) }}" data-ai-facts="{{ json_encode((object) ($facts ?? [])) }}">
  <label class="form-label" for="ai-topic">✦ AI bilan yozish</label>
  <textarea id="ai-topic" rows="2" maxlength="1000" class="form-input" placeholder="{{ $placeholder }}"></textarea>
  <div class="flex flex-wrap items-center gap-3">
    <button type="button" class="btn btn-primary" data-ai-run>Yozish</button>
    <button type="button" class="btn btn-ghost" data-ai-undo hidden>Avvalgi matnni qaytarish</button>
    <span class="min-w-60 flex-1 text-xs text-muted" role="status" data-ai-status>Matn maydonlarga yoziladi. Tekshirib, keyin saqlang.</span>
  </div>
</div>
<script>
(function () {
  const box = document.querySelector('[data-ai-form]');
  const form = box.closest('form');
  const run = box.querySelector('[data-ai-run]'), undo = box.querySelector('[data-ai-undo]');
  const status = box.querySelector('[data-ai-status]');
  const fields = @json(array_keys(\App\Services\Ai\ContentWriter::FORMS[$form]));
  let before = null;

  // Read a field the way the admin sees it: option text for selects, joined labels for checkboxes.
  function read(name) {
    const els = [...form.querySelectorAll('[name="' + name + '"], [name="' + name + '[]"]')];
    return els.map(function (el) {
      if (el.type === 'checkbox') return el.checked ? el.closest('label').textContent.trim() : '';
      if (el.tagName === 'SELECT') return el.selectedIndex >= 0 ? el.options[el.selectedIndex].text.trim() : '';
      return el.value.trim();
    }).filter(Boolean).join(', ');
  }
  function values() { return Object.fromEntries(fields.map(n => [n, read(n)])); }
  function fill(texts) {
    fields.forEach(function (name) {
      const el = form.querySelector('[name="' + name + '"]');
      if (el && texts[name] !== undefined) { el.value = texts[name]; el.dispatchEvent(new Event('input', {bubbles: true})); }
    });
  }

  run.addEventListener('click', async function () {
    const context = Object.assign({}, JSON.parse(box.dataset.aiFacts));
    JSON.parse(box.dataset.aiContext).forEach(name => { context[name] = read(name); });
    const current = values();
    run.disabled = true;
    status.textContent = 'Yozilmoqda… (10–60 soniya)';
    try {
      const res = await fetch(@json(route('admin.ai.generate')), {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
        body: JSON.stringify({form: box.dataset.aiForm, topic: box.querySelector('textarea').value, context: context, current: current}),
      });
      const data = await res.json();
      if (!data.ok) { status.textContent = data.message || ('Xato: ' + res.status); return; }
      before = current;
      fill(data.draft);
      undo.hidden = false;
      status.textContent = 'Tayyor. Matnni tekshiring, keyin saqlang.';
    } catch (e) {
      status.textContent = "Server javob bermadi. Qayta urinib ko'ring.";
    } finally {
      run.disabled = false;
    }
  });

  undo.addEventListener('click', function () {
    fill(before);
    undo.hidden = true;
    status.textContent = 'Avvalgi matn qaytarildi.';
  });
})();
</script>
@else
@include('admin.ai._off')
@endif
