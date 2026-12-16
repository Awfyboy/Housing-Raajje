@if ($paginator->hasPages())
    <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px;">
        <div style="color: #a0aec0;">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </div>
        <div style="display: flex; gap: 0.25rem;">
            @if ($paginator->onFirstPage())
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
            @endif
            <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $paginator->currentPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
            @else
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
            @endif
        </div>
    </div>
@endif