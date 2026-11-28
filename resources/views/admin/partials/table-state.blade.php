{{-- Loading + empty states for a table. $colspan = number of columns --}}
<tr x-show="loading">
    <td colspan="{{ $colspan }}" class="px-4 py-10 text-center text-sm text-brand-muted">
        <span class="material-symbols-outlined animate-spin align-middle" aria-hidden="true">progress_activity</span>
        Loading...
    </td>
</tr>
<tr x-show="!loading && items.length === 0" x-cloak>
    <td colspan="{{ $colspan }}" class="px-4 py-10 text-center text-sm text-brand-muted">
        No results. Try another search or clear the filters.
    </td>
</tr>
