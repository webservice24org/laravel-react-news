<div class="rounded-xl border border-gray-200 bg-white shadow-sm">

    <div class="border-b px-4 py-3">

        <h3 class="font-semibold text-gray-900">
            আর্কাইভ
        </h3>

    </div>

    <form
        action="#"
        class="space-y-4 p-4"
        id="archiveDateForm"
    >

        <input
            type="date"
            id="archiveDate"
            class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500"
        >

        <button
            type="submit"
            class="w-full rounded-lg bg-red-600 py-2 font-medium text-white transition hover:bg-red-700"
        >
            আর্কাইভ দেখুন
        </button>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('archiveDateForm');
    const input = document.getElementById('archiveDate');

    if (!form || !input) return;

    form.addEventListener('submit', function (e) {

        e.preventDefault();

        if (!input.value) return;

        window.location.href = "{{ url('/archive') }}/" + input.value;

    });

});
</script>