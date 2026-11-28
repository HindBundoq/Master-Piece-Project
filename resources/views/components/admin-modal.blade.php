{{--
    Reusable modal. Usage:
    <x-admin-modal show="modalOpen" close="closeModal()" title="'New category'"> ... </x-admin-modal>
    "show", "close" and "title" are Alpine expressions of the page component.
--}}
@props(['show', 'close', 'title', 'maxWidth' => 'max-w-lg'])

<div x-cloak x-show="{{ $show }}" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4 sm:items-center"
     @keydown.escape.window="{{ $show }} && {{ $close }}">
    <div x-show="{{ $show }}" x-transition
         class="card my-8 w-full {{ $maxWidth }}"
         role="dialog" aria-modal="true"
         @click.outside="{{ $close }}">
        <div class="flex items-center justify-between border-b border-brand-border px-6 py-4">
            <h2 class="text-lg font-semibold" x-text="{{ $title }}"></h2>
            <button type="button" class="btn-icon" @click="{{ $close }}" aria-label="Close">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="px-6 py-5">
            {{ $slot }}
        </div>
    </div>
</div>
