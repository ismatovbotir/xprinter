<div class="chatbot" x-data="{
        open: false,
        toggle() {
            this.open = ! this.open;
            this.open ? $nextTick(() => ($refs.name ?? $refs.input)?.focus()) : $refs.toggle.focus();
        },
     }"
     x-on:chatbot-pending.window="$wire.answer().then(() => $nextTick(() => $refs.input?.focus()))" x-on:keydown.escape="if (open) toggle()">
    <button type="button" class="chatbot-toggle" x-ref="toggle" x-on:click="toggle()"
            :aria-expanded="open" aria-controls="chatbot-panel" aria-label="{{ __('chat.toggle') }}" x-bind:aria-label="open ? @js(__('chat_ask.close')) : @js(__('chat.toggle'))">
        <img x-show="!open" src="{{ asset('images/chat-mascot.webp') }}" alt="" width="60" height="60" loading="lazy">
        <svg x-show="open" x-cloak viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>

    <div class="chatbot-panel" id="chatbot-panel" role="dialog" aria-labelledby="chatbot-title" x-show="open" x-cloak x-transition.opacity>
        <div class="chatbot-head">
            <div class="chatbot-head-main">
                <img src="{{ asset('images/chat-mascot.webp') }}" alt="" width="36" height="36" class="chatbot-avatar" loading="lazy">
                <div>
                    <div class="chatbot-title" id="chatbot-title">{{ __('chat.title') }}</div>
                    <div class="chatbot-sub">{{ __('chat.subtitle') }}</div>
                </div>
            </div>
            @if($messages && ! $needsContact)
                <button type="button" class="chatbot-clear" wire:click="clear">{{ __('chat.clear') }}</button>
            @endif
        </div>

        @if($needsContact)
            {{-- The question is typed; name and phone are needed for the answer. The browser is remembered after that. --}}
            <form wire:submit="saveContact" class="flex flex-col gap-3 overflow-y-auto p-4" novalidate x-init="$nextTick(() => $refs.name.focus())">
                <div class="chatbot-msg chatbot-msg-user">{{ $input }}</div>
                <p class="m-0 text-[13.5px] leading-snug text-ink-soft">{{ __('chat_ask.contact') }}</p>

                <label class="flex flex-col gap-1 text-[12px] font-semibold text-muted">
                    {{ __('chat.first_name') }}
                    <input type="text" x-ref="name" wire:model="firstName" maxlength="100" autocomplete="given-name" @error('firstName') aria-invalid="true" @enderror
                           @class(['h-11 rounded-lg border px-3 text-[14px] font-normal text-ink focus:border-blue focus:outline-2 focus:outline-blue', 'border-red' => $errors->has('firstName'), 'border-line' => ! $errors->has('firstName')])>
                    @error('firstName')<span class="text-[12px] font-normal text-[#c62a4a]">{{ $message }}</span>@enderror
                </label>

                <label class="flex flex-col gap-1 text-[12px] font-semibold text-muted">
                    {{ __('chat.phone') }}
                    <input type="tel" wire:model="phone" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="+998 90 123 45 67" @error('phone') aria-invalid="true" @enderror
                           @class(['h-11 rounded-lg border px-3 text-[14px] font-normal text-ink focus:border-blue focus:outline-2 focus:outline-blue font-mono', 'border-red' => $errors->has('phone'), 'border-line' => ! $errors->has('phone')])>
                    @error('phone')<span class="text-[12px] font-normal text-[#c62a4a]">{{ $message }}</span>@enderror
                </label>

                @if($regions)
                <label class="flex flex-col gap-1 text-[12px] font-semibold text-muted">
                    {{ __('chat_ask.region') }}
                    <select wire:model="regionId" class="h-11 rounded-lg border px-3 text-[14px] font-normal text-ink focus:border-blue focus:outline-2 focus:outline-blue border-line bg-white">
                        <option value="">{{ __('chat.choose') }}</option>
                        @foreach($regions as $r)
                            <option value="{{ $r['id'] }}">{{ $r['name'] }}</option>
                        @endforeach
                    </select>
                </label>
                @endif

                <label class="flex cursor-pointer items-start gap-2 text-[12px] leading-snug text-muted">
                    <input type="checkbox" wire:model="consent" class="mt-0.5 h-4 w-4 shrink-0 accent-blue" @error('consent') aria-invalid="true" @enderror>
                    <span>{{ __('chat.consent') }}</span>
                </label>
                @error('consent')<span class="-mt-1 text-[12px] text-[#c62a4a]">{{ $message }}</span>@enderror

                <button type="submit" class="h-11 shrink-0 cursor-pointer rounded-full border-0 bg-blue text-[14px] font-semibold text-white shadow-btn transition hover:bg-blue-hi disabled:opacity-60"
                        wire:loading.attr="disabled" wire:target="saveContact">
                    {{ __('chat_ask.get') }}
                </button>
                <button type="button" wire:click="editQuestion" class="cursor-pointer border-0 bg-transparent p-1 text-[13px] font-semibold text-blue">{{ __('chat_ask.change') }}</button>
            </form>
        @else
            <div class="chatbot-body" x-ref="body" role="log" aria-live="polite"
                 x-init="$watch('open', v => v && $nextTick(() => $refs.body.scrollTop = $refs.body.scrollHeight))"
                 x-effect="$wire.messages; $wire.pending; $nextTick(() => $refs.body.scrollTop = $refs.body.scrollHeight)">
                <div class="chatbot-msg chatbot-msg-bot">
                    {{ $customerName === null ? __('chat_ask.hello') : __('chat.greeting', ['name' => $customerName]) }}
                    @if(auth()->guest() && $customerName !== null)
                        <button type="button" wire:click="forgetMe" class="mt-1.5 block cursor-pointer border-0 bg-transparent p-0 text-[12px] text-muted underline hover:text-blue">
                            {{ __('chat.not_you', ['name' => $customerName]) }}
                        </button>
                    @endif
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
                <input type="text" x-ref="input" wire:model="input" aria-label="{{ __('chat.placeholder') }}" maxlength="{{ \App\Livewire\ChatWidget::MAX_LENGTH }}" autocomplete="off"
                       placeholder="{{ __('chat.placeholder') }}" @disabled($pending)>
                <button type="submit" @disabled($pending) aria-label="{{ __('chat.send') }}">
                    <svg viewBox="0 0 24 24"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                </button>
            </form>
            @error('input')<div class="px-3 pb-2 text-[12px] text-[#c62a4a]">{{ $message }}</div>@enderror
        @endif
    </div>
</div>
