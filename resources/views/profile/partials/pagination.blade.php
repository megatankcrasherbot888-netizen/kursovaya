@if($items->hasPages())
    <div class="pagination-wrapper">
        <div class="pagination-desktop">
            {{ $items->onEachSide(2)->links('vendor.pagination.custom') }}
        </div>
        <div class="pagination-mobile">
            {{ $items->onEachSide(1)->links('vendor.pagination.custom') }}
        </div>
    </div>
@endif
