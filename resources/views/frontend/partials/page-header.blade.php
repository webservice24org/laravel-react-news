<div class="mb-8 border-l-4 border-red-600 pl-5">

    <h1 class="text-4xl font-bold text-gray-900">

        {{ $title }}

    </h1>

    @isset($description)

        <p class="mt-3 text-gray-600">

            {{ $description }}

        </p>

    @endisset

</div>