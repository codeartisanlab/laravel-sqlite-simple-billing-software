@if ($paginator->hasPages() || $paginator->total() > 0)
    <div class="flex flex-col gap-3 border-t border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500">
            Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
        </p>
        @if ($paginator->hasPages())
            <div class="pagination-teal">
                {{ $paginator->links() }}
            </div>
        @endif
    </div>
@endif
