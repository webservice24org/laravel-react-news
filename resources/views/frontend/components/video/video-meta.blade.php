<div class="mt-4 flex flex-wrap items-center gap-5 text-sm text-gray-500">

    <span>
        
        {{ bangla_date($video->published_at) }}
    </span>

    <span>
        👁 {{ number_format($video->view_count) }} Views
    </span>

</div>