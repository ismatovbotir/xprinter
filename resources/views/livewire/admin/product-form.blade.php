<div>
{{-- ═══ Tab navigation ═══ --}}
<div style="display:flex;gap:4px;background:var(--bg-soft);border:1px solid var(--line);border-radius:12px;padding:4px;margin-bottom:20px;width:fit-content;max-width:100%;flex-wrap:wrap">
    @foreach(['basic' => 'Asosiy', 'content' => 'Kontent', 'parameters' => 'Parametrlar', 'specs' => 'Xususiyatlar', 'photo' => 'Foto', ...($this->isPart ? [] : ['parts' => "Ehtiyot va qo'shimcha qismlar"])] as $tab => $label)
    <button type="button" wire:click="setTab('{{ $tab }}')"
            style="padding:7px 18px;border-radius:9px;border:none;cursor:pointer;font-family:'Manrope',sans-serif;font-size:13px;font-weight:600;transition:all 0.15s;
                   {{ $activeTab === $tab ? 'background:var(--surface);color:var(--blue);box-shadow:0 1px 4px rgba(0,0,0,0.08)' : 'background:transparent;color:var(--muted)' }}">
        {{ $label }}
        @if($tab === 'parameters' && $this->parameters->count())
        <span style="font-family:'JetBrains Mono',monospace;font-size:10px;background:var(--blue-soft);color:var(--blue);padding:1px 6px;border-radius:10px;margin-left:4px">{{ $this->parameters->count() }}</span>
        @elseif($tab === 'specs' && count($specs))
        <span class="ml-1 rounded-full bg-blue-soft px-1.5 py-px font-mono text-[10px] text-blue">{{ count($specs) }}</span>
        @elseif($tab === 'parts' && count($parts))
        <span class="ml-1 rounded-full bg-blue-soft px-1.5 py-px font-mono text-[10px] text-blue">{{ count($parts) }}</span>
        @endif
    </button>
    @endforeach
</div>

<form wire:submit="save">

    {{-- ═══ TAB: Basic ═══ --}}
    <div style="{{ $activeTab === 'basic' ? '' : 'display:none' }}">
        <div class="card" style="margin-bottom:16px">
            <div class="card-header"><div class="card-title">Asosiy ma'lumotlar</div></div>
            <div style="padding:20px;display:flex;flex-direction:column;gap:16px">

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label" for="f-modelNumber">Model raqami <span style="color:var(--red)">*</span></label>
                        <input id="f-modelNumber" type="text" wire:model.live="modelNumber"
                               class="form-input {{ $errors->has('modelNumber') ? 'is-invalid' : '' }}"
                               placeholder="XP-Q890K"
                               style="font-family:'JetBrains Mono',monospace;font-weight:600;letter-spacing:0.03em">
                        @error('modelNumber')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="f-categoryId">Kategoriya <span style="color:var(--red)">*</span></label>
                        <select id="f-categoryId" wire:model.live="categoryId" class="form-input {{ $errors->has('categoryId') ? 'is-invalid' : '' }}">
                            <option value="">— Tanlang —</option>
                            @foreach($this->categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->translations->firstWhere('lang','uz')?->name ?? $cat->slug }}</option>
                                @foreach($cat->children as $child)
                                <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;↳ {{ $child->translations->firstWhere('lang','uz')?->name ?? $child->slug }}</option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('categoryId')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="f-videoUrl">Video (YouTube havola)</label>
                    <input id="f-videoUrl" type="url" wire:model="videoUrl" class="form-input {{ $errors->has('videoUrl') ? 'is-invalid' : '' }}"
                           placeholder="https://www.youtube.com/watch?v=...">
                    <div class="form-hint">Mahsulot sahifasida video sharh sifatida ko'rsatiladi.</div>
                    @error('videoUrl')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="f-slug">Slug <span style="color:var(--red)">*</span></label>
                    <div style="position:relative">
                        <input id="f-slug" type="text" wire:model.live="slug"
                               class="form-input {{ $errors->has('slug') || $this->slugExists ? 'is-invalid' : '' }}"
                               placeholder="xp-q890k"
                               readonly
                               style="background:var(--bg-soft);color:var(--muted)">
                        @if($slug && !$this->slugExists && !$errors->has('slug'))
                        <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--green);font-size:12px">✓ Mavjud emas</span>
                        @endif
                    </div>
                    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if($this->slugExists && !$errors->has('slug'))
                    <div class="invalid-feedback" style="display:block">Bu slug allaqachon ishlatilmoqda</div>
                    @endif
                    <div style="font-size:11px;color:var(--faint);margin-top:4px">Model raqamidan avtomatik yaratiladi, o'zgartirib bo'lmaydi.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="f-minPrice">Minimal chakana narx (so'm)</label>
                    <input id="f-minPrice" type="number" min="1" wire:model="minPrice"
                           class="no-arrows form-input {{ $errors->has('minPrice') ? 'is-invalid' : '' }}"
                           placeholder="masalan, 1250000"
                           style="font-family:'JetBrains Mono',monospace">
                    @error('minPrice')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="mt-1 text-[11px] text-faint">Faqat sizning hisobotingiz uchun: dilerlar buni ko'rmaydi va istalgan narxni qo'yadi. Narxi bundan past takliflar «Minimal narx» bo'limida chiqadi (QQS to'lovchilarda QQS bilan solishtiriladi).</div>
                </div>

            </div>
        </div>

        {{-- Packing: the piece is the main unit; coming back from the units page refreshes the list --}}
        <div class="card mb-4" x-data x-on:visibilitychange.document="document.hidden || $wire.$refresh()">
            <div class="card-header">
                <div class="card-title">O'lchov birliklari</div>
                <button type="button" wire:click="addUnit" class="btn btn-ghost">+ Birlik qo'shish</button>
            </div>
            <div class="table-wrap">
                <table class="min-w-0! max-md:[&_:is(th,td)]:px-2.5!">
                    <thead><tr><th>Birlik</th><th>Nechta dona</th><th class="w-14"></th></tr></thead>
                    <tbody>
                        <tr><td class="font-semibold text-ink">Dona <span class="ml-1 text-xs font-normal text-muted">asosiy</span></td><td class="tabular-nums">1</td><td></td></tr>
                        @foreach($units as $i => $row)
                        <tr wire:key="unit-{{ $i }}">
                            <td class="align-top">
                                <select wire:model="units.{{ $i }}.unit" aria-label="Birlik" class="form-input min-w-28 {{ $errors->has("units.$i.unit") ? 'is-invalid' : '' }}">
                                    <option value="">Tanlang</option>
                                    @foreach($this->unitList as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach
                                </select>
                                @error("units.$i.unit")<div class="invalid-feedback block!">{{ $message }}</div>@enderror
                            </td>
                            <td class="align-top">
                                <input type="number" min="2" step="1" wire:model="units.{{ $i }}.quantity" aria-label="Nechta dona" placeholder="masalan, 10" class="form-input w-full max-w-40 {{ $errors->has("units.$i.quantity") ? 'is-invalid' : '' }}">
                                @error("units.$i.quantity")<div class="invalid-feedback block!">{{ $message }}</div>@enderror
                            </td>
                            <td class="align-top">
                                <button type="button" wire:click="removeUnit({{ $i }})" class="action-btn danger" title="Olib tashlash" aria-label="Olib tashlash">
                                    <svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-hint px-5 py-3">Kerakli birlik ro'yxatda yo'qmi? <a href="{{ route('admin.units.create') }}" target="_blank" class="font-semibold text-blue">Yangi birlik yaratish ↗</a><br>Dona soni o'zgarsa yoki birlik olib tashlansa, dilerlarning shu birlik uchun narxi o'chadi.</div>
        </div>

        @if($this->isPart)
        {{-- Spare parts and accessories: which printers they fit --}}
        <div class="card mb-4">
            <div class="card-header"><div class="card-title">Mos keladigan printerlar</div></div>
            <div class="flex flex-col gap-3 p-5">
                @include('parts._printer-picker', ['groups' => $this->printerGroups, 't' => ['search' => "Model bo'yicha qidirish", 'chosen' => 'Tanlangan', 'all' => 'Hammasi']])
                <div class="form-hint">Xaridor bu qismni tanlangan printerlar sahifasida ko'radi.</div>
            </div>
        </div>
        @endif
    </div>

    {{-- ═══ TAB: Content ═══ --}}
    <div style="{{ $activeTab === 'content' ? '' : 'display:none' }}">
        @if(\App\Models\AiSetting::current()->content_tools && \App\Models\AiSetting::current()->enabled && \App\Models\AiSetting::current()->resolvedKey())
        <div class="card" style="margin-bottom:16px">
            <div style="padding:16px 20px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
                <button type="button" wire:click="fillWithAi" wire:loading.attr="disabled" wire:target="fillWithAi" class="btn btn-primary">
                    <span wire:loading.remove wire:target="fillWithAi">✦ AI bilan to'ldirish</span>
                    <span wire:loading wire:target="fillWithAi">Yozilmoqda…</span>
                </button>
                <div style="font-size:12px;color:var(--muted);flex:1;min-width:240px">Model, kategoriya va tanlangan parametrlar asosida nom, tavsif va SEO matnlarini 3 tilda yozadi. Natijani tekshirib saqlang.</div>
            </div>
            @if($aiMessage)
            <div style="padding:0 20px 16px;font-size:13px;color:var(--ink-soft)">{{ $aiMessage }}</div>
            @endif
        </div>
        @else
        @include('admin.ai._off')
        @endif
        <div class="card" style="margin-bottom:16px">
            <div class="card-header"><div class="card-title">Nomlar</div></div>
            <div style="padding:20px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
                <div class="form-group" style="margin:0">
                    <label class="form-label" for="f-nameUz">O'zbekcha <span style="color:var(--red)">*</span></label>
                    <input id="f-nameUz" type="text" wire:model.live="nameUz" class="form-input {{ $errors->has('nameUz') ? 'is-invalid' : '' }}"
                           placeholder="Chek printeri XP-Q890K">
                    @error('nameUz')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label" for="f-nameRu">Ruscha <span style="color:var(--red)">*</span></label>
                    <input id="f-nameRu" type="text" wire:model="nameRu" class="form-input {{ $errors->has('nameRu') ? 'is-invalid' : '' }}"
                           placeholder="Принтер чеков XP-Q890K">
                    @error('nameRu')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label" for="f-nameEn">English <span style="color:var(--red)">*</span></label>
                    <input id="f-nameEn" type="text" wire:model="nameEn" class="form-input {{ $errors->has('nameEn') ? 'is-invalid' : '' }}"
                           placeholder="Receipt Printer XP-Q890K">
                    @error('nameEn')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
        <div class="card" style="margin-bottom:16px">
            <div class="card-header"><div class="card-title">Tavsiflar</div></div>
            <div style="padding:20px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
                <div class="form-group" style="margin:0">
                    <label class="form-label" for="f-descriptionUz">O'zbekcha</label>
                    <textarea id="f-descriptionUz" wire:model="descriptionUz" class="form-input" rows="5"
                              placeholder="Mahsulot tavsifi..."></textarea>
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label" for="f-descriptionRu">Ruscha</label>
                    <textarea id="f-descriptionRu" wire:model="descriptionRu" class="form-input" rows="5"
                              placeholder="Описание товара..."></textarea>
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label" for="f-descriptionEn">English</label>
                    <textarea id="f-descriptionEn" wire:model="descriptionEn" class="form-input" rows="5"
                              placeholder="Product description..."></textarea>
                </div>
            </div>
        </div>
        <div class="card" style="margin-bottom:16px">
            <div class="card-header"><div class="card-title">SEO (ixtiyoriy)</div></div>
            <div style="padding:20px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
                @foreach(['Uz' => "O'zbekcha", 'Ru' => 'Ruscha', 'En' => 'English'] as $L => $label)
                <div style="display:flex;flex-direction:column;gap:8px">
                    <label class="form-label" for="f-seoTitle{{ $L }}">{{ $label }}: sarlavha (≤ 60)</label>
                    <input id="f-seoTitle{{ $L }}" type="text" wire:model="seoTitle{{ $L }}" maxlength="70" class="form-input {{ $errors->has('seoTitle'.$L) ? 'is-invalid' : '' }}">
                    <label class="form-label" for="f-seoDescription{{ $L }}">Meta tavsif (≤ 160)</label>
                    <textarea id="f-seoDescription{{ $L }}" wire:model="seoDescription{{ $L }}" maxlength="170" rows="3" class="form-input {{ $errors->has('seoDescription'.$L) ? 'is-invalid' : '' }}"></textarea>
                </div>
                @endforeach
            </div>
            <div style="padding:0 20px 16px;font-size:11px;color:var(--faint)">Bo'sh bo'lsa sahifa sarlavhasi va tavsifi nom va tavsifdan olinadi.</div>
        </div>
    </div>

    {{-- ═══ TAB: Parameters ═══ --}}
    <div style="{{ $activeTab === 'parameters' ? '' : 'display:none' }}">
        @if(!$categoryId)
        <div class="card" style="padding:48px;text-align:center;color:var(--muted)">
            <div style="font-size:32px;margin-bottom:12px">⬆</div>
            Avval <strong>Asosiy</strong> tabda kategoriyani tanlang
        </div>
        @elseif($this->parameters->isEmpty())
        <div class="card" style="padding:48px;text-align:center;color:var(--muted)">
            Bu kategoriya uchun parametrlar yo'q
        </div>
        @else
        @foreach($this->parameters as $param)
        @php $paramName = $param->translations->firstWhere('lang','uz')?->name ?? $param->translations->first()?->name; @endphp
        <div class="card" style="margin-bottom:12px">
            <div class="card-header">
                <div class="card-title" style="font-size:13px">{{ $paramName }}</div>
            </div>
            <div style="padding:16px;display:flex;gap:10px;flex-wrap:wrap">
                @foreach($param->values as $val)
                @php $valName = $val->translations->firstWhere('lang','uz')?->name ?? $val->translations->first()?->name; @endphp
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:6px 14px;border:1.5px solid var(--line);border-radius:20px;transition:all 0.15s;{{ in_array((string)$val->id, $selectedValues) ? 'border-color:var(--blue);background:var(--bg-blue);color:var(--blue-deep)' : '' }}">
                    <input type="checkbox" wire:model.live="selectedValues" value="{{ $val->id }}" style="display:none">
                    <span style="font-size:13px;font-weight:500">{{ $valName }}</span>
                </label>
                @endforeach
            </div>
        </div>
        @endforeach
        @endif
    </div>

    {{-- ═══ TAB: Specs (the factory's spec sheet) ═══ --}}
    <div @class(['hidden' => $activeTab !== 'specs'])>
        <div class="card mb-4">
            <div class="card-header"><div class="card-title">Texnik xususiyatlar</div></div>
            <div class="flex flex-col gap-3 p-5">
                <p class="m-0 text-[13px] text-muted">Mahsulot sahifasidagi «Texnik xususiyatlar» bo'limi, taqqoslash va PDF uchun. Nomlarni zavoddagidek inglizcha yozing: tanish nomlar saytda uz/ru tiliga o'giriladi va bo'limlarga ajratiladi.</p>
                @if($this->leafletSpecs)
                <p class="m-0 rounded-xl bg-bg-blue px-4 py-3 text-[13px] text-ink">{{ $this->leafletSpecs }} tilida PDF uchun alohida jadval yozilgan. Saytda va PDFda o'sha jadval ko'rinadi, <a href="{{ route('admin.products.leaflet.edit', $productId) }}" class="text-blue">uni ham yangilang</a>.</p>
                @endif

                <datalist id="spec-names">@foreach($this->specNames as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
                @foreach($specs as $i => $row)
                <div wire:key="spec-{{ $i }}">
                    <div class="grid grid-cols-[1fr_auto] gap-2 sm:grid-cols-[220px_1fr_auto]">
                        <input type="text" list="spec-names" wire:model="specs.{{ $i }}.name" class="form-input max-sm:col-span-2" placeholder="Weight" aria-label="Xususiyat nomi" maxlength="100">
                        <input type="text" wire:model="specs.{{ $i }}.value" class="form-input" placeholder="0.9 kg" aria-label="Qiymati" maxlength="1000">
                        <button type="button" wire:click="removeSpec({{ $i }})" class="btn btn-ghost btn-sm" aria-label="O'chirish">✕</button>
                    </div>
                    @error("specs.{$i}")<div class="invalid-feedback block!">{{ $message }}</div>@enderror
                </div>
                @endforeach
                <div><button type="button" wire:click="addSpec" class="btn btn-ghost btn-sm">+ Xususiyat qo'shish</button></div>

                <details class="rounded-xl border border-line px-4 py-3">
                    <summary class="cursor-pointer text-[13px] font-semibold text-ink">PDF yoki jadvaldan ro'yxat qo'yish</summary>
                    <label for="specs-paste" class="mt-3 mb-2 block text-[13px] text-muted">Har qatorda bittadan: «Nomi: qiymati». Jadvalda bor nomning qiymati yangilanadi.</label>
                    <textarea id="specs-paste" wire:model="specsPaste" rows="6" class="form-input" placeholder="Paper roll diameter: 80mm&#10;Cutter life: 1.5 million cuts"></textarea>
                    <button type="button" wire:click="pasteSpecs" class="btn btn-ghost btn-sm mt-2">Jadvalga qo'shish</button>
                </details>
            </div>
        </div>
    </div>

    {{-- ═══ TAB: Photo ═══ --}}
    <div style="{{ $activeTab === 'photo' ? '' : 'display:none' }}">
        <div class="card" style="padding:24px">

            @php $totalPhotos = count($existingPhotos) + count($newPhotos) + count($pickedPhotos); @endphp
            <div style="font-size:13px;margin-bottom:16px;color:{{ $totalPhotos < $this->minPhotos() ? 'var(--red)' : 'var(--green)' }}">
                {{ $totalPhotos }} / {{ $this->minPhotos() }} ta rasm — kamida {{ $this->minPhotos() }} ta rasm talab qilinadi
            </div>

            @if(count($existingPhotos))
            <div style="margin-bottom:16px">
                <div style="font-size:11px;font-weight:600;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);margin-bottom:8px">Joriy rasmlar</div>
                <div style="display:flex;gap:12px;flex-wrap:wrap">
                    @foreach($existingPhotos as $p)
                    <div style="position:relative">
                        <img src="{{ $p['url'] }}" style="width:120px;height:120px;object-fit:contain;border:1px solid var(--line);border-radius:12px;padding:6px">
                        <button type="button" wire:click="removeExistingPhoto({{ $p['id'] }})"
                                style="position:absolute;top:-8px;right:-8px;width:24px;height:24px;border-radius:50%;background:var(--red);color:#fff;border:2px solid #fff;cursor:pointer;font-size:14px;line-height:1">
                            ×
                        </button>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(count($newPhotos))
            <div style="margin-bottom:16px">
                <div style="font-size:11px;font-weight:600;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);margin-bottom:8px">Yangi rasmlar (preview)</div>
                <div style="display:flex;gap:12px;flex-wrap:wrap">
                    @foreach($newPhotos as $index => $upload)
                    <div style="position:relative">
                        <img src="{{ $upload->temporaryUrl() }}" style="width:120px;height:120px;object-fit:contain;border:1.5px solid var(--blue);border-radius:12px;padding:6px">
                        <button type="button" wire:click="removeNewPhoto({{ $index }})"
                                style="position:absolute;top:-8px;right:-8px;width:24px;height:24px;border-radius:50%;background:var(--red);color:#fff;border:2px solid #fff;cursor:pointer;font-size:14px;line-height:1">
                            ×
                        </button>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(count($pickedPhotos))
            <div style="margin-bottom:16px">
                <div style="font-size:11px;font-weight:600;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);margin-bottom:8px">Serverdan tanlangan</div>
                <div style="display:flex;gap:12px;flex-wrap:wrap">
                    @foreach($pickedPhotos as $index => $path)
                    <div style="position:relative" wire:key="picked-{{ $path }}">
                        <img src="{{ \App\Livewire\Admin\ImageLibrary::publicUrl($path) }}" style="width:120px;height:120px;object-fit:contain;border:1.5px dashed var(--blue);border-radius:12px;padding:6px">
                        <button type="button" wire:click="removePickedPhoto({{ $index }})"
                                style="position:absolute;top:-8px;right:-8px;width:24px;height:24px;border-radius:50%;background:var(--red);color:#fff;border:2px solid #fff;cursor:pointer;font-size:14px;line-height:1">
                            ×
                        </button>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div style="margin-bottom:16px">
                <button type="button" wire:click="openImageLibrary" class="btn btn-ghost">
                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    Serverdagi rasmlardan tanlash
                </button>
            </div>

            <div class="form-group">
                <label class="form-label" for="f-newPhotos">Rasm qo'shish (JPG, PNG, WebP — har biri max 2MB)</label>
                <input id="f-newPhotos" type="file" wire:model="newPhotos" accept="image/*" multiple
                       class="form-input {{ $errors->has('newPhotos') || $errors->has('newPhotos.*') ? 'is-invalid' : '' }}">
                @error('newPhotos')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
                @error('newPhotos.*')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
            </div>

            <div wire:loading wire:target="newPhotos" style="margin-top:8px;font-size:13px;color:var(--blue)">
                Yuklanmoqda...
            </div>
        </div>
    </div>

    {{-- ═══ TAB: Spare parts and accessories of a printer ═══ --}}
    @unless($this->isPart)
    <div @class(['hidden' => $activeTab !== 'parts'])>
        <div class="card">
            <div class="card-header flex-wrap">
                <div class="card-title">Ehtiyot va qo'shimcha qismlar</div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="refreshParts" class="btn btn-ghost">Ro'yxatni yangilash</button>
                    @foreach(['accessories' => "+ Qo'shimcha qurilma", 'spare-parts' => '+ Ehtiyot qism'] as $root => $label)
                    @if($rootId = $this->categories->firstWhere('slug', $root)?->id)
                    <a href="{{ route('admin.products.create', array_filter(['category' => $rootId, 'printer' => $productId])) }}" target="_blank" rel="noopener" class="btn btn-ghost">{{ $label }}</a>
                    @endif
                    @endforeach
                </div>
            </div>
            <div class="flex flex-col gap-3 p-5">
                @if($this->partGroups->isEmpty())
                <p class="m-0 text-sm text-ink-soft">Katalogda hali qismlar yo'q. Yuqoridagi tugmalar bilan birinchisini qo'shing, so'ng "Ro'yxatni yangilash"ni bosing.</p>
                @else
                @include('parts._printer-picker', ['field' => 'parts', 'groups' => $this->partGroups, 't' => ['search' => "Qism nomi yoki artikuli bo'yicha qidirish", 'chosen' => 'Tanlangan', 'all' => 'Hammasi']])
                @endif
                <div class="form-hint">Belgilangan qismlar shu printer sahifasida ko'rinadi. Qism sahifasidagi printerlar ro'yxati bilan bir xil bog'lanish: qaysi biri qulay bo'lsa, o'shanda belgilang. O'zgarishlar "Saqlash" bosilgach saqlanadi.</div>
            </div>
        </div>
    </div>
    @endunless

    {{-- ═══ Publishing ═══ --}}
    <div class="card mt-5 p-5">
        @if($partRequestId)
        <div class="text-sm font-semibold text-ink">Saqlangach, qism saytda chop etiladi</div>
        <div class="form-hint">Taklif muallifiga qism katalogga qo'shilgani haqida xabar boradi.</div>
        @else
        <label class="flex cursor-pointer items-start gap-3">
            <input type="checkbox" wire:model="isPublished" class="mt-0.5 size-4 shrink-0 accent-blue">
            <span>
                <span class="block text-sm font-semibold text-ink">Saytda chop etish</span>
                <span class="form-hint block">Belgilanmasa, mahsulot qoralama bo'lib qoladi: uni saytda xaridorlar, kabinetda dilerlar ko'rmaydi.</span>
            </span>
        </label>
        @endif
    </div>

    {{-- ═══ Actions ═══ --}}
    <div style="display:flex;align-items:center;gap:12px;margin-top:20px">
        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
            <svg viewBox="0 0 24 24" wire:loading.remove><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <svg viewBox="0 0 24 24" wire:loading style="animation:spin 1s linear infinite"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
            <span wire:loading.remove>{{ $productId ? 'Saqlash' : "Qo'shish" }}</span>
            <span wire:loading>Saqlanmoqda...</span>
        </button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-ghost">Bekor qilish</a>
        @if($productId)
        <div style="margin-left:auto;font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--faint)">
            ID: {{ $productId }}
        </div>
        @endif
    </div>

</form>

<livewire:admin.image-library />

<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>
</div>
