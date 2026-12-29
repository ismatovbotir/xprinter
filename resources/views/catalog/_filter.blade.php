<label class="cat-sort-option {{ $feature['active'] ? 'active' : '' }}">
  <input type="checkbox" name="has[]" value="{{ $feature['id'] }}" @checked($feature['active']) onchange="this.form.submit()">
  @if($icon)<x-picture :of="$feature['parameter']" class="size-4 shrink-0" />@endif{{ $feature['name'] }}
  <span class="ml-auto font-mono text-xs text-muted">{{ $feature['count'] }}</span>
</label>
