{{-- Values of one parameter: edit, delete, add. $categoryId: return to that category page. --}}
@if($param->values->isEmpty())
<div class="mb-2.5 rounded-lg bg-bg-soft p-3.5 text-center text-xs text-muted">
  Hali qiymatlar qo'shilmagan
</div>
@else
<div class="mb-2.5 flex flex-col gap-2">
  @foreach($param->values as $value)
  <div class="flex items-center gap-1.5">
    <form method="POST" action="{{ route('admin.parameters.values.update', [$param, $value]) }}" class="flex flex-1 gap-1.5">
      @csrf @method('PUT')
      @if($categoryId ?? null)<input type="hidden" name="category_id" value="{{ $categoryId }}">@endif
      @if($param->type === 'integer')
      <input type="number" name="value" value="{{ $value->translations->firstWhere('lang','uz')?->name }}" class="form-input px-2 py-1.5 text-xs" placeholder="Son" required>
      @else
      <input type="text" name="name_uz" value="{{ $value->translations->firstWhere('lang','uz')?->name }}" class="form-input px-2 py-1.5 text-xs" placeholder="UZ" required>
      <input type="text" name="name_ru" value="{{ $value->translations->firstWhere('lang','ru')?->name }}" class="form-input px-2 py-1.5 text-xs" placeholder="RU" required>
      <input type="text" name="name_en" value="{{ $value->translations->firstWhere('lang','en')?->name }}" class="form-input px-2 py-1.5 text-xs" placeholder="EN" required>
      @endif
      <button type="submit" class="action-btn shrink-0" title="Saqlash">
        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
      </button>
    </form>
    <form method="POST" action="{{ route('admin.parameters.values.destroy', [$param, $value]) }}"
          data-confirm="Qiymatni o'chirasizmi?">
      @csrf @method('DELETE')
      @if($categoryId ?? null)<input type="hidden" name="category_id" value="{{ $categoryId }}">@endif
      <button type="submit" class="action-btn danger" title="O'chirish">
        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </form>
  </div>
  @endforeach
</div>
@endif

@if($param->type === 'boolean')
<div class="text-xs text-muted">Ha/Yo'q qiymatlari avtomatik yaratiladi</div>
@elseif($param->type === 'integer')
<form method="POST" action="{{ route('admin.parameters.values.store', $param) }}" class="flex gap-1.5">
  @csrf
  @if($categoryId ?? null)<input type="hidden" name="category_id" value="{{ $categoryId }}">@endif
  <input type="number" name="value" class="form-input px-2 py-1.5 text-xs" placeholder="Son, masalan: 203" required>
  <button type="submit" class="btn btn-primary shrink-0 px-3 py-0" title="Qiymat qo'shish">
    <svg viewBox="0 0 24 24" class="size-3.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
  </button>
</form>
@else
<form method="POST" action="{{ route('admin.parameters.values.store', $param) }}" class="flex gap-1.5">
  @csrf
  @if($categoryId ?? null)<input type="hidden" name="category_id" value="{{ $categoryId }}">@endif
  <input type="text" name="name_uz" class="form-input px-2 py-1.5 text-xs" placeholder="UZ" required>
  <input type="text" name="name_ru" class="form-input px-2 py-1.5 text-xs" placeholder="RU" required>
  <input type="text" name="name_en" class="form-input px-2 py-1.5 text-xs" placeholder="EN" required>
  <button type="submit" class="btn btn-primary shrink-0 px-3 py-0" title="Qiymat qo'shish">
    <svg viewBox="0 0 24 24" class="size-3.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
  </button>
</form>
@endif
