{{-- Shown instead of an AI button while the assistant is off or has no key. --}}
<div class="card mb-4 flex flex-wrap items-center gap-4 px-5 py-4">
  <button type="button" class="btn btn-primary opacity-50" disabled>✦ AI bilan yozish</button>
  <span class="min-w-60 flex-1 text-xs text-muted">
    {{ config('services.anthropic.key') ? "AI yordamchi o'chiq." : "AI uchun .env faylida ANTHROPIC_API_KEY yo'q." }}
    <a href="{{ route('admin.ai.edit') }}" class="text-blue">AI sozlamalari →</a>
  </span>
</div>
