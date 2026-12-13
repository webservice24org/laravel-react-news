@if ($paginator->hasPages())

<div class="mt-10">

    {{ $paginator->onEachSide(1)->links() }}

</div>

@endif