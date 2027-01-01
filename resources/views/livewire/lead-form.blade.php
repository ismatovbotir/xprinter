<div class="lead-form-wrap" data-form-feedback>
  @if($done)
    <div class="lead-done" role="status">
      <strong>✓ {{ __('leads.thanks') }}</strong>
      <p>{{ $done }}</p>
      @include('requests._sent')
      <button type="button" class="pub-btn pub-btn-ghost" wire:click="$set('done', null)">{{ __('leads.another') }}</button>
    </div>
  @else
  <form wire:submit="submit" class="lead-form" novalidate>
    @unless($fixedCompanyId || $platform)
    <div class="lead-field">
      <label for="lead-target-{{ $this->getId() }}">{{ __('leads.dealer') }}</label>
      <select id="lead-target-{{ $this->getId() }}" wire:model.live="target" class="lead-input">
        @if($dealers)
          <option value="">{{ __('leads.choose_dealer') }}</option>
          @foreach($dealers as $id => $dealerName)
            <option value="{{ $id }}">{{ $dealerName }}</option>
          @endforeach
        @endif
        <option value="region">{{ __('leads.any_dealer') }}</option>
      </select>
      @if($chosen = $this->chosenVersion())<span class="lead-hint">{{ __('front.col_version') }}: <b class="text-ink">{{ $chosen }}</b></span>@endif
      @error('target')<span class="lead-error">{{ $message }}</span>@enderror
    </div>
    @endunless

    @if($shops = $this->shops())
    <div class="lead-field">
      <label for="lead-shop-{{ $this->getId() }}">{{ __('locations.shop') }}</label>
      <select id="lead-shop-{{ $this->getId() }}" wire:model="addressId" class="lead-input">
        <option value="">{{ __('locations.choose_shop') }}</option>
        @foreach($shops as $id => $shopName)
          <option value="{{ $id }}">{{ $shopName }}</option>
        @endforeach
      </select>
      @error('addressId')<span class="lead-error">{{ $message }}</span>@enderror
    </div>
    @endif

    @if($target === 'region')
    <div class="lead-field">
      <label for="lead-region-{{ $this->getId() }}">{{ __('leads.region') }}</label>
      <select id="lead-region-{{ $this->getId() }}" wire:model="regionId" class="lead-input">
        <option value="">—</option>
        @foreach($regions as $id => $regionName)
          <option value="{{ $id }}">{{ $regionName }}</option>
        @endforeach
      </select>
      @error('regionId')<span class="lead-error">{{ $message }}</span>@enderror
      <span class="lead-hint">{{ __($platform ? 'requests.platform_hint' : 'leads.region_hint') }}</span>
    </div>
    @endif

    <div class="lead-row">
      <div class="lead-field">
        <label for="lead-name-{{ $this->getId() }}">{{ __('leads.name') }}</label>
        <input id="lead-name-{{ $this->getId() }}" type="text" wire:model="name" class="lead-input" autocomplete="name" maxlength="120">
        @error('name')<span class="lead-error">{{ $message }}</span>@enderror
      </div>
      <div class="lead-field">
        <label for="lead-phone-{{ $this->getId() }}">{{ __('leads.phone') }}</label>
        <input id="lead-phone-{{ $this->getId() }}" type="tel" wire:model="phone" class="lead-input" autocomplete="tel" placeholder="+998 90 123 45 67" maxlength="30">
        @error('phone')<span class="lead-error">{{ $message }}</span>@enderror
      </div>
    </div>

    <div class="lead-field">
      <label for="lead-msg-{{ $this->getId() }}">{{ __('leads.message') }}</label>
      <textarea id="lead-msg-{{ $this->getId() }}" wire:model="message" class="lead-input" rows="3" maxlength="1000" placeholder="{{ __('leads.message_placeholder') }}"></textarea>
    </div>

    <div class="lead-hp" aria-hidden="true">
      <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
    </div>

    <div class="lead-actions">
      <button type="submit" class="pub-btn pub-btn-primary" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="submit">{{ __('leads.send') }}</span>
        <span wire:loading wire:target="submit">{{ __('leads.sending') }}</span>
      </button>
      <span class="lead-hint">{{ __('leads.privacy') }}</span>
    </div>
  </form>
  @endif
</div>
