@extends('layouts.app')
@php $t = $term->t(); @endphp
@section('title', ($t?->title ?? __('terms.title')) . ' v' . $term->version)
@section('description', __('terms.meta_description'))
@section('og_title', ($t?->title ?? __('terms.title')) . ' — Xprinter.uz')
@section('og_description', __('terms.meta_description'))
@if($current?->id !== $term->id)
@push('styles')<meta name="robots" content="noindex">@endpush
@endif

@push('schema')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
    ['@type'=>'ListItem','position'=>1,'name'=>__('meta.home'),'item'=>url('/')],
    ['@type'=>'ListItem','position'=>2,'name'=>__('front.for_partners'),'item'=>route('partners.join')],
    ['@type'=>'ListItem','position'=>3,'name'=>__('terms.title'),'item'=>route('partners.terms')],
]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
<div class="pub-page-header">
  <div class="container">
    <h1>{{ $t?->title ?? __('terms.title') }}</h1>
    <p>{{ __('terms.version_line', ['v' => $term->version, 'date' => $term->published_at?->format('d.m.Y')]) }}</p>
  </div>
</div>

<section class="section">
  <div class="container terms-layout">
    <article class="terms-body">
      @if($current && $current->id !== $term->id)
        <div class="terms-archived">{{ __('terms.archived') }} <a href="{{ route('partners.terms') }}">{{ __('terms.see_current', ['v' => $current->version]) }}</a></div>
      @endif
      {!! \App\Support\SafeHtml::clean($t?->body) !!}
    </article>

    <aside class="terms-aside">
      <div class="terms-aside-card">
        <h3>{{ __('terms.join_title') }}</h3>
        <p><strong>{{ __('front.plan_title', ['months' => max(1, intdiv((int) config('subscription.trial_days'), 30))]) }}.</strong>
          {{ __('front.plan_text', ['price' => \App\Services\Pricing::format($siteSettings->subscriptionPrice())]) }}</p>
        <a href="{{ route('partners.join') }}" class="pub-btn pub-btn-primary pub-btn-sm">{{ __('join.cta') }}</a>
      </div>
      @if($versions->count() > 1)
      <div class="terms-aside-card">
        <h3>{{ __('terms.versions') }}</h3>
        <ul>
          @foreach($versions as $v)
            <li>
              @if($v->id === $term->id)<strong>v{{ $v->version }}</strong>
              @else<a href="{{ route('partners.terms', $current?->id === $v->id ? [] : ['v' => $v->version]) }}">v{{ $v->version }}</a>@endif
              <span>{{ $v->published_at?->format('d.m.Y') }}</span>
            </li>
          @endforeach
        </ul>
      </div>
      @endif
    </aside>
  </div>
</section>
@endsection
