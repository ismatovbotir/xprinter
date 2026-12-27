{{-- One downloadable file row. Expects $file; optional $type (product_file.type) and $model (model number shown in lists). --}}
<li>
  <a href="{{ $file->download_url }}" class="dl-file" rel="nofollow">
    <div class="dl-file-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
    </div>
    <div class="dl-file-info">
      <div class="dl-file-name">{{ $file->name }}</div>
      @if($file->description)<div class="dl-file-desc">{{ \Illuminate\Support\Str::limit($file->description, 160) }}</div>@endif
      <div class="dl-file-meta">
        @if(!empty($model))<span>{{ $model }}</span>@endif
        @if($file->version)<span>v{{ ltrim($file->version, 'vV') }}</span>@endif
        @if($file->file_type)<span>{{ strtoupper($file->file_type) }}</span>@endif
        <span>{{ $file->size_formatted }}</span>
        @if(isset($file->pivot) && $file->pivot->language)<span>{{ strtoupper($file->pivot->language) }}</span>@endif
        @if($file->file_updated_at)<span>{{ __('driver_types.updated', ['date' => $file->file_updated_at->format('d.m.Y')]) }}</span>@endif
        @if($file->download_count > 0)<span>↓ {{ number_format($file->download_count, 0, '.', ' ') }}</span>@endif
      </div>
    </div>
    <div class="dl-file-tags">
      @if(!empty($type))<span class="dl-tag dl-tag-type">{{ \App\Models\File::TYPES[$type] ?? strtoupper($type) }}</span>@endif
      @if($file->kind)<span class="dl-tag">{{ __('driver_types.'.$file->printer_type) }}</span>@endif
      @foreach($file->osLabels() as $os)<span class="dl-tag">{{ $os }}</span>@endforeach
      <span class="dl-file-btn">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        {{ __('drivers.download') }}
      </span>
    </div>
  </a>
</li>
