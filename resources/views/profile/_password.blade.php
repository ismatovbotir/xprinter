{{-- Change own password: every role. --}}
<div class="card self-start">
  <div class="card-header"><div class="card-title">{{ __('staff.password_title') }}</div></div>
  <form method="POST" action="{{ route('profile.password') }}" class="flex flex-col gap-4 p-6">
    @csrf @method('PUT')
    @foreach(['current_password' => ['staff.current_password', 'current-password'], 'password' => ['staff.new_password', 'new-password'], 'password_confirmation' => ['cabinet.password_confirm', 'new-password']] as $field => [$text, $fill])
    <div class="form-group">
      <label class="form-label" for="pw-{{ $field }}">{{ __($text) }}</label>
      <input id="pw-{{ $field }}" type="password" name="{{ $field }}" required autocomplete="{{ $fill }}"
             class="form-input @error($field, 'changePassword') error @enderror">
      @error($field, 'changePassword')<span class="form-error">{{ $message }}</span>@enderror
    </div>
    @endforeach
    <div><button type="submit" class="btn btn-primary">{{ __('staff.password_save') }}</button></div>
  </form>
</div>
