{{-- Icon and image of a category or parameter. $model: null when creating; $hint: where buyers see them. --}}
@php $current = old('icon', $model?->icon); @endphp
<fieldset class="m-0 mt-6 min-w-0 border-0 p-0">
  <legend class="form-label p-0">Ikonka</legend>
  <div class="mt-2 grid grid-cols-[repeat(auto-fill,minmax(84px,1fr))] gap-2">
    <label class="flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border border-solid border-line bg-surface px-1 py-2.5 text-center text-[11px] text-muted hover:border-line-hi has-checked:border-blue has-checked:bg-bg-blue has-checked:text-blue has-focus-visible:outline-2 has-focus-visible:outline-blue">
      <input type="radio" name="icon" value="" class="sr-only" @checked(! $current)>
      <span class="grid size-6 place-items-center text-lg leading-none" aria-hidden="true">—</span>Yo'q
    </label>
    @foreach(\App\Support\Icons::ALL as $key => [$name, $svg])
    <label class="flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border border-solid border-line bg-surface px-1 py-2.5 text-center text-[11px] text-ink-soft hover:border-line-hi has-checked:border-blue has-checked:bg-bg-blue has-checked:text-blue has-focus-visible:outline-2 has-focus-visible:outline-blue">
      <input type="radio" name="icon" value="{{ $key }}" class="sr-only" @checked($current === $key)>
      <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $svg !!}</svg>{{ $name }}
    </label>
    @endforeach
  </div>
  @error('icon') <div class="form-error">{{ $message }}</div> @enderror
</fieldset>

<div class="mt-5">
  <label class="form-label" for="picture-image">Rasm (ixtiyoriy)</label>
  <div class="mt-2 flex flex-wrap items-center gap-4">
    @if($model?->image)
    <img src="{{ $model->imageUrl() }}" alt="Joriy rasm" class="size-16 rounded-xl border border-solid border-line bg-bg-soft object-contain p-1">
    <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-soft"><input type="checkbox" name="remove_image" value="1" class="size-4 accent-blue"> Rasmni o'chirish</label>
    @endif
    <input type="file" id="picture-image" name="image" accept="image/jpeg,image/png,image/webp" class="form-input max-w-sm">
  </div>
  <div class="form-hint">{{ $hint }} PNG, JPG yoki WebP, 2 MB gacha; foni shaffof PNG eng yaxshi ko'rinadi.</div>
  @error('image') <div class="form-error">{{ $message }}</div> @enderror
</div>
