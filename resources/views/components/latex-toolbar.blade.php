@props(['targetId' => 'question_text'])

<div x-data="{
    latexPreview: '',
    updatePreview() {
        const el = document.getElementById('{{ $targetId }}');
        this.latexPreview = el ? el.value : '';
        this.$nextTick(() => {
            if (typeof window.renderSistaLatex === 'function') {
                const previewEl = document.getElementById('latex-preview-box-{{ $targetId }}');
                if (previewEl) window.renderSistaLatex(previewEl);
            }
        });
    },
    insertLatex(snippet) {
        const el = document.getElementById('{{ $targetId }}');
        if (!el) return;
        const start = el.selectionStart || 0;
        const end = el.selectionEnd || 0;
        const text = el.value;
        el.value = text.substring(0, start) + snippet + text.substring(end);
        el.selectionStart = el.selectionEnd = start + snippet.length;
        el.focus();
        this.updatePreview();
    }
}" x-init="
    const targetEl = document.getElementById('{{ $targetId }}');
    if (targetEl) {
        targetEl.addEventListener('input', () => updatePreview());
        updatePreview();
    }
" class="space-y-2 mt-2">
    <!-- Quick LaTeX Toolbar Bar -->
    <div class="p-2.5 bg-[#F3F3EF] dark:bg-[#191C1A] rounded-xl border border-[#E5E5DF] dark:border-[#272B29] flex flex-wrap items-center gap-1.5 text-xs">
        <span class="text-xs font-medium text-[#646966] dark:text-[#9FA5A1] me-1 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-[#06684C] dark:text-[#3FB984]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
            LaTeX Saintek:
        </span>

        <button type="button" @click="insertLatex('\\frac{a}{b}')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors" title="Sisipkan Pecahan">
            \frac{a}{b}
        </button>

        <button type="button" @click="insertLatex('\\sqrt{x}')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors" title="Sisipkan Akar">
            \sqrt{x}
        </button>

        <button type="button" @click="insertLatex('x^{2}')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors" title="Sisipkan Pangkat">
            x^{2}
        </button>

        <button type="button" @click="insertLatex('\\int_{a}^{b}')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors" title="Sisipkan Integral">
            \int_{a}^{b}
        </button>

        <button type="button" @click="insertLatex('\\sum_{i=1}^{n}')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors" title="Sisipkan Sigma">
            \sum_{i=1}^{n}
        </button>

        <button type="button" @click="insertLatex('\\vec{F}')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors" title="Sisipkan Vektor">
            \vec{F}
        </button>

        <button type="button" @click="insertLatex('\\ce{H2SO4}')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#06684C] dark:text-[#3FB984] transition-colors" title="Sisipkan Reaksi Kimia (mhchem)">
            \ce{Kimia}
        </button>

        <button type="button" @click="insertLatex('\\alpha')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors">
            \alpha
        </button>

        <button type="button" @click="insertLatex('\\beta')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors">
            \beta
        </button>

        <button type="button" @click="insertLatex('\\pi')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors">
            \pi
        </button>

        <button type="button" @click="insertLatex('\\theta')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors">
            \theta
        </button>

        <button type="button" @click="insertLatex('\\infty')" class="px-2 py-1 bg-white dark:bg-[#111211] hover:bg-[#06684C]/8 dark:hover:bg-[#3FB984]/12 font-mono text-[11px] font-medium rounded-md border border-[#E5E5DF] dark:border-[#272B29] text-[#141715] dark:text-[#EDEDEB] transition-colors">
            \infty
        </button>
    </div>

    <!-- Live Rendered LaTeX Math Preview Box -->
    <div x-show="latexPreview.length > 0" class="p-3 bg-white dark:bg-[#111211] rounded-xl border border-[#E5E5DF] dark:border-[#272B29]">
        <div class="flex justify-between items-center mb-1.5 border-b border-[#E5E5DF] dark:border-[#272B29] pb-1.5">
            <span class="text-xs font-medium text-[#06684C] dark:text-[#3FB984]">Pratinjau Formula Matematika / Saintek</span>
            <span class="text-[11px] font-mono text-[#646966] dark:text-[#9FA5A1]">Gunakan $...$ atau $$...$$</span>
        </div>
        <div id="latex-preview-box-{{ $targetId }}" class="text-sm font-medium text-[#141715] dark:text-[#EDEDEB] min-h-[1.5rem]" x-text="latexPreview">
        </div>
    </div>
</div>
