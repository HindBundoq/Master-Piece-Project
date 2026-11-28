{{-- Pagination for any crudPage: uses meta from the API (Laravel paginator) --}}
<div x-show="meta && meta.total > 0" class="flex flex-col items-center justify-between gap-3 border-t border-brand-border px-4 py-3 text-sm text-brand-muted sm:flex-row">
    <p>
        Showing <span class="font-medium text-brand-ink" x-text="meta?.from"></span>
        to <span class="font-medium text-brand-ink" x-text="meta?.to"></span>
        of <span class="font-medium text-brand-ink" x-text="meta?.total"></span>
    </p>
    <div class="flex items-center gap-2">
        <button type="button" class="btn-secondary" :disabled="!meta || meta.current_page <= 1" @click="load(meta.current_page - 1)">
            <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span> Previous
        </button>
        <span>Page <span x-text="meta?.current_page"></span> / <span x-text="meta?.last_page"></span></span>
        <button type="button" class="btn-secondary" :disabled="!meta || meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">
            Next <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        </button>
    </div>
</div>
