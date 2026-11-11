@props([
    'items' => [],
    'title' => null,
    'openFirst' => false,
    'isDark' => false,
])

<div class="faq-accordion space-y-4 my-6" x-data="{ active: {{ $openFirst ? '0' : 'null' }} }">
    @if(!empty($title))
        <h3 class="text-2xl font-bold tracking-tight mb-4 {{ $isDark ? 'text-white' : 'text-slate-900' }}">
            {{ $title }}
        </h3>
    @endif
    <div class="space-y-3">
        @foreach($items as $iIdx => $item)
            <div class="rounded-2xl border transition-all duration-200 overflow-hidden {{ $isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white' }}">
                <button
                    type="button"
                    class="w-full px-6 py-4 flex items-center justify-between text-left font-bold transition {{ $isDark ? 'text-white hover:text-white/80' : 'text-slate-900 hover:text-slate-700' }}"
                    @click="active = active === {{ $iIdx }} ? null : {{ $iIdx }}"
                >
                    <span class="text-base sm:text-lg">{{ is_array($item) ? ($item['question'] ?? '') : ($item->question ?? '') }}</span>
                    <span class="ml-4 flex-shrink-0 text-xl font-mono" x-text="active === {{ $iIdx }} ? '−' : '+'"></span>
                </button>
                <div x-show="active === {{ $iIdx }}" x-collapse class="px-6 pb-5 pt-1 text-sm sm:text-base leading-relaxed {{ $isDark ? 'text-white/70' : 'text-slate-600' }}">
                    {!! nl2br(e(is_array($item) ? ($item['answer'] ?? '') : ($item->answer ?? ''))) !!}
                </div>
            </div>
        @endforeach
    </div>
</div>

