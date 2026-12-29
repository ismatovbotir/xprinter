@extends('layouts.admin')
@section('title', $unit->exists ? 'Birlikni tahrirlash' : "Birlik qo'shish")

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-title">{{ $unit->exists ? 'Birlikni tahrirlash' : "Birlik qo'shish" }}</h1>
    <div class="page-subtitle"><a href="{{ route('admin.units.index') }}" class="text-blue no-underline">← Birliklar ro'yxatiga qaytish</a></div>
  </div>
</div>

<div class="card">
  <form method="POST" action="{{ $unit->exists ? route('admin.units.update', $unit) : route('admin.units.store') }}" class="p-7">
    @csrf
    @if($unit->exists) @method('PUT') @endif
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
      @foreach(['uz' => ["O'zbekcha", 'Rulon'], 'ru' => ['Ruscha', 'Рулон'], 'en' => ['English', 'Roll']] as $lang => [$label, $example])
      <div class="form-group">
        <label class="form-label" for="f-name_{{ $lang }}">{{ $label }} <span class="text-red">*</span></label>
        <input id="f-name_{{ $lang }}" type="text" name="name_{{ $lang }}" maxlength="50" required class="form-input @error("name_$lang") error @enderror"
               value="{{ old("name_$lang", $unit->exists ? $unit->name($lang) : '') }}" placeholder="{{ $example }}">
        @error("name_$lang")<span class="form-error">{{ $message }}</span>@enderror
      </div>
      @endforeach
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Saqlash</button>
      <a href="{{ route('admin.units.index') }}" class="btn btn-ghost">Bekor qilish</a>
    </div>
  </form>
</div>
@endsection
