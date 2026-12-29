<div class="lead-form-wrap service-form-wrap" data-form-feedback>
  @if($code)
    <div class="lead-done" role="status">
      <strong>✓ {{ __('service.sent_title') }}</strong>
      <p>{{ __('service.sent_code') }} <span class="service-code">{{ $code }}</span></p>
      <p>{{ $centers ? __('service.sent_centers', ['count' => $centers]) : __('service.sent_admin') }}</p>
      @include('requests._sent')
      <button type="button" class="pub-btn pub-btn-ghost" wire:click="$set('code', null)">{{ __('leads.another') }}</button>
    </div>
  @else
  <form wire:submit="submit" class="lead-form" novalidate>
    <fieldset class="m-0 border-0 p-0">
      <legend class="mb-2 text-[13px] font-semibold text-ink">{{ __('services.kind') }}</legend>
      <div class="grid gap-2 sm:grid-cols-3">
        @foreach(array_keys(\App\Models\ServiceRequest::KINDS) as $k)
        <label class="flex cursor-pointer items-start gap-2 rounded-xl border border-solid border-line bg-surface p-3 has-checked:border-blue has-checked:bg-bg-blue has-focus-visible:outline-2 has-focus-visible:outline-blue">
          <input type="radio" name="sr-kind" value="{{ $k }}" wire:model.live="kind" class="mt-1 accent-blue">
          <span>
            <span class="block text-sm font-semibold text-ink">{{ __("services.kinds.{$k}") }}</span>
            <span class="block text-xs text-muted">{{ __("services.kind_hints.{$k}") }}</span>
          </span>
        </label>
        @endforeach
      </div>
      @error('kind')<span class="lead-error">{{ $message }}</span>@enderror
    </fieldset>

    <div class="lead-row">
      <div class="lead-field">
        <label for="sr-model">{{ __('service.model') }}</label>
        <select id="sr-model" wire:model.live="productId" class="lead-input">
          <option value="">{{ __('service.choose_model') }}</option>
          @foreach($products as $category => $items)
            <optgroup label="{{ $category }}">
              @foreach($items as $p)<option value="{{ $p->id }}">{{ $p->model_number }}</option>@endforeach
            </optgroup>
          @endforeach
          <option value="other">{{ __('service.other_model') }}</option>
        </select>
        @error('productId')<span class="lead-error">{{ $message }}</span>@enderror
        @if($productId === 'other')
          <input type="text" wire:model="modelText" class="lead-input" maxlength="100" placeholder="XP-...">
          @error('modelText')<span class="lead-error">{{ $message }}</span>@enderror
        @endif
      </div>
      <div class="lead-field">
        <label for="sr-region">{{ __('leads.region') }}</label>
        <select id="sr-region" wire:model="regionId" class="lead-input">
          <option value="">—</option>
          @foreach($regions as $id => $regionName)<option value="{{ $id }}">{{ $regionName }}</option>@endforeach
        </select>
        @error('regionId')<span class="lead-error">{{ $message }}</span>@enderror
      </div>
    </div>

    <div class="lead-field">
      <label for="sr-problem">{{ __($kind === 'repair' ? 'service.problem' : 'services.need') }}</label>
      <textarea id="sr-problem" wire:model="problem" class="lead-input" rows="4" maxlength="2000" placeholder="{{ $kind === 'setup' || $kind === 'maintenance' ? __("services.placeholders.{$kind}") : __('service.problem_placeholder') }}"></textarea>
      @error('problem')<span class="lead-error">{{ $message }}</span>@enderror
    </div>

    @if($kind === 'repair' && ! $compact)
    <div class="lead-row">
      <div class="lead-field">
        <label for="sr-serial">{{ __('service.serial') }}</label>
        <input id="sr-serial" type="text" wire:model="serial" class="lead-input" maxlength="64" autocomplete="off" placeholder="{{ __('service.serial_placeholder') }}">
        <span class="lead-hint">{{ __('service.serial_hint') }}</span>
        @error('serial')<span class="lead-error">{{ $message }}</span>@enderror
      </div>
      <div class="lead-field">
        <label for="sr-date">{{ __('service.purchase_date') }}</label>
        <input id="sr-date" type="date" wire:model="purchaseDate" class="lead-input" max="{{ now()->toDateString() }}">
        @error('purchaseDate')<span class="lead-error">{{ $message }}</span>@enderror
      </div>
    </div>

    <div class="lead-row">
      <div class="lead-field">
        <label for="sr-bought">{{ __('service.bought_from') }}</label>
        <select id="sr-bought" wire:model.live="boughtFrom" class="lead-input">
          <option value="">{{ __('service.dont_know') }}</option>
          @foreach($dealers as $id => $dealerName)<option value="{{ $id }}">{{ $dealerName }}</option>@endforeach
          <option value="other">{{ __('service.other_seller') }}</option>
        </select>
        @if($boughtFrom === 'other')
          <input type="text" wire:model="boughtFromText" class="lead-input" maxlength="150" placeholder="{{ __('service.other_seller_placeholder') }}">
        @endif
      </div>
      <div class="lead-field">
        <label for="sr-receipt">{{ __('service.receipt') }}</label>
        <input id="sr-receipt" type="file" wire:model="receipt" accept="image/*,application/pdf" class="lead-input">
        <span class="lead-hint" wire:loading wire:target="receipt">{{ __('leads.sending') }}</span>
        <span class="lead-hint">{{ __('service.receipt_hint') }}</span>
        @error('receipt')<span class="lead-error">{{ $message }}</span>@enderror
      </div>
    </div>
    @endif

    <div class="lead-row">
      <div class="lead-field">
        <label for="sr-name">{{ __('leads.name') }}</label>
        <input id="sr-name" type="text" wire:model="name" class="lead-input" autocomplete="name" maxlength="120">
        @error('name')<span class="lead-error">{{ $message }}</span>@enderror
      </div>
      <div class="lead-field">
        <label for="sr-phone">{{ __('leads.phone') }}</label>
        <input id="sr-phone" type="tel" wire:model="phone" class="lead-input" autocomplete="tel" placeholder="+998 90 123 45 67" maxlength="30">
        @error('phone')<span class="lead-error">{{ $message }}</span>@enderror
      </div>
    </div>

    <div class="lead-hp" aria-hidden="true"><label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label></div>

    <div class="lead-actions">
      <button type="submit" class="pub-btn pub-btn-primary" wire:loading.attr="disabled" wire:target="submit,receipt">
        <span wire:loading.remove wire:target="submit">{{ __('service.send') }}</span>
        <span wire:loading wire:target="submit">{{ __('leads.sending') }}</span>
      </button>
      <span class="lead-hint">{{ __($kind === 'repair' && ! $compact ? 'service.privacy' : 'services.privacy') }}</span>
    </div>
    @if($compact && $kind === 'repair')
    <p class="text-[13px] text-muted">{{ __('services.more') }} <a href="{{ route('support.service') }}" class="font-semibold text-blue">{{ __('services.more_link') }} →</a></p>
    @endif
  </form>
  @endif
</div>
