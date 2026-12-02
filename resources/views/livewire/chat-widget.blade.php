<div class="chatbot" x-data="{ open: false }" x-on:chatbot-pending.window="$wire.answer()">
    <button type="button" class="chatbot-toggle" x-on:click="open = !open"
            :aria-expanded="open" aria-label="{{ __('chat.toggle') }}">
        <img x-show="!open" src="{{ asset('images/chat-mascot.webp') }}" alt="" width="60" height="60" loading="lazy">
        <svg x-show="open" x-cloak viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>

    <div class="chatbot-panel" x-show="open" x-cloak x-transition.opacity>
        <div class="chatbot-head">
            <div class="chatbot-head-main">
                <img src="{{ asset('images/chat-mascot.webp') }}" alt="" width="36" height="36" class="chatbot-avatar" loading="lazy">
                <div>
                    <div class="chatbot-title">{{ __('chat.title') }}</div>
                    <div class="chatbot-sub">{{ __('chat.subtitle') }}</div>
                </div>
            </div>
            @if($messages && ! $needsContact)
                <button type="button" class="chatbot-clear" wire:click="clear">{{ __('chat.clear') }}</button>
            @endif
        </div>

        @if($needsContact)
            {{-- Contacts first: one short form, then the chat remembers this browser. --}}
            <form wire:submit="saveContact" class="flex flex-col gap-2.5 overflow-y-auto p-4" novalidate>
                <p class="mb-1 text-[13.5px] leading-snug text-ink-soft">{{ __('chat.intro') }}</p>

                <label class="flex flex-col gap-1 text-[12px] font-semibold text-muted">
                    {{ __('chat.country') }}
                    <select wire:model.live="countryId" class="h-10 rounded-lg border border-line bg-white px-3 text-[14px] font-normal text-ink focus:border-blue focus:outline-none">
                        @foreach($countries as $c)
                            <option value="{{ $c['id'] }}">{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                </label>

                @if($regions)
                <label class="flex flex-col gap-1 text-[12px] font-semibold text-muted">
                    {{ __('chat.region') }}
                    <select wire:model="regionId" @class(['h-10 rounded-lg border bg-white px-3 text-[14px] font-normal text-ink focus:border-blue focus:outline-none', 'border-red' => $errors->has('regionId'), 'border-line' => ! $errors->has('regionId')])>
                        <option value="">{{ __('chat.choose') }}</option>
                        @foreach($regions as $r)
                            <option value="{{ $r['id'] }}">{{ $r['name'] }}</option>
                        @endforeach
                    </select>
                    @error('regionId')<span class="text-[12px] font-normal text-red">{{ $message }}</span>@enderror
                </label>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    <label class="flex flex-col gap-1 text-[12px] font-semibold text-muted">
                        {{ __('chat.first_name') }}
                        <input type="text" wire:model="firstName" maxlength="100" autocomplete="given-name"
                               @class(['h-10 rounded-lg border px-3 text-[14px] font-normal text-ink focus:border-blue focus:outline-none', 'border-red' => $errors->has('firstName'), 'border-line' => ! $errors->has('firstName')])>
                    </label>
                    <label class="flex flex-col gap-1 text-[12px] font-semibold text-muted">
                        {{ __('chat.last_name') }}
                        <input type="text" wire:model="lastName" maxlength="100" autocomplete="family-name"
                               @class(['h-10 rounded-lg border px-3 text-[14px] font-normal text-ink focus:border-blue focus:outline-none', 'border-red' => $errors->has('lastName'), 'border-line' => ! $errors->has('lastName')])>
                    </label>
                </div>
                @if($errors->has('firstName') || $errors->has('lastName'))
                    <span class="-mt-1 text-[12px] text-red">{{ $errors->first('firstName') ?: $errors->first('lastName') }}</span>
                @endif

                <label class="flex flex-col gap-1 text-[12px] font-semibold text-muted">
                    {{ __('chat.phone') }}
                    <input type="tel" wire:model="phone" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="+998 90 123 45 67"
                           @class(['h-10 rounded-lg border px-3 font-mono text-[14px] font-normal text-ink focus:border-blue focus:outline-none', 'border-red' => $errors->has('phone'), 'border-line' => ! $errors->has('phone')])>
                    @error('phone')<span class="text-[12px] font-normal text-red">{{ $message }}</span>@enderror
                </label>

                <label class="flex cursor-pointer items-start gap-2 text-[12px] leading-snug text-muted">
                    <input type="checkbox" wire:model="consent" class="mt-0.5 h-4 w-4 shrink-0 accent-blue">
                    <span>{{ __('chat.consent') }}</span>
                </label>
                @error('consent')<span class="-mt-1 text-[12px] text-red">{{ $message }}</span>@enderror

                <button type="submit" class="mt-1 h-11 rounded-full bg-blue text-[14px] font-semibold text-white shadow-btn transition hover:bg-blue-hi disabled:opacity-60"
                        wire:loading.attr="disabled" wire:target="saveContact">
                    {{ __('chat.start') }}
                </button>
            </form>
        @else
            <div class="chatbot-body" x-ref="body"
                 x-init="$watch('open', v => v && $nextTick(() => $refs.body.scrollTop = $refs.body.scrollHeight))"
                 x-effect="$wire.messages; $wire.pending; $nextTick(() => $refs.body.scrollTop = $refs.body.scrollHeight)">
                <div class="chatbot-msg chatbot-msg-bot">
                    {{ __('chat.greeting', ['name' => $customerName]) }}
                    @guest
                        <button type="button" wire:click="forgetMe" class="mt-1.5 block text-[12px] text-muted underline hover:text-blue">
                            {{ __('chat.not_you', ['name' => $customerName]) }}
                        </button>
                    @endguest
                </div>

                @foreach($messages as $msg)
                    <div wire:key="msg-{{ $loop->index }}" @class(['chatbot-msg', 'chatbot-msg-user' => $msg['role'] === 'user', 'chatbot-msg-bot' => $msg['role'] !== 'user'])>
                        {!! $this->format($msg['content']) !!}
                    </div>
                @endforeach

                @if($pending)
                    <div class="chatbot-msg chatbot-msg-bot chatbot-typing"><span></span><span></span><span></span></div>
                @endif
            </div>

            @if($telegramUrl)
                <a href="{{ $telegramUrl }}" target="_blank" rel="noopener"
                   class="mx-3 mb-2 flex items-center justify-center gap-2 rounded-full border border-line bg-bg-soft py-1.5 text-[12.5px] font-semibold text-ink-soft hover:border-blue hover:text-blue">
                    <svg viewBox="0 0 24 24" class="h-4 w-4 fill-current" aria-hidden="true"><path d="M21.9 4.3 18.7 19.4c-.2 1.1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.3-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 13 1.4 11.5c-1-.3-1.1-1 .2-1.5L20.6 2.7c.9-.3 1.6.2 1.3 1.6z"/></svg>
                    {{ __('chat.continue_telegram') }}
                </a>
            @endif

            <form class="chatbot-form" wire:submit="send">
                <input type="text" wire:model="input" maxlength="{{ \App\Livewire\ChatWidget::MAX_LENGTH }}" autocomplete="off"
                       placeholder="{{ __('chat.placeholder') }}" @disabled($pending)>
                <button type="submit" @disabled($pending) aria-label="{{ __('chat.send') }}">
                    <svg viewBox="0 0 24 24"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                </button>
            </form>
            @error('input')<div class="px-3 pb-2 text-[12px] text-red">{{ $message }}</div>@enderror
        @endif
    </div>
</div>
