@if(($homepageSettings['show_advertisements'] ?? true))
    <div class="mx-auto max-w-7xl mt-2 px-4">
        @include('frontend.components.advertisement', [
            'ad' => $ads['footer'] ?? null
        ])
    </div>
@endif
<footer class="mt-16 bg-[#b80000] text-gray-300">

    {{-- Top Footer --}}
    <div class="mx-auto max-w-7xl px-4 py-14">

        <div class="grid gap-10 lg:grid-cols-4">

            {{-- Logo + About --}}
            <div>

                @if($officeInfo?->editor_title || $officeInfo?->editor_name)
                    <p class="text-center text-md font-semibold text-white">
                        @if($officeInfo?->editor_title)
                            <span class="text-gray-300">{{ $officeInfo->editor_title }}:</span>
                        @endif

                        @if($officeInfo?->editor_name)
                            <span>{{ $officeInfo->editor_name }}</span>
                        @endif
                    </p>
                @endif

                @if(isset($logos['footer']))

                    <img src="{{ asset('storage/' . $logos['footer']->path) }}" alt="{{ $logos['footer']->alt }}"
                        class="mb-5 h-14">

                @endif





            </div>

            {{-- Office --}}
            <div>

                <h3 class="mb-4 text-md font-bold text-white">

                    যোগাযোগ

                </h3>

                <div class="space-y-3 text-sm">

                    @if($officeInfo?->office_address)

                        <p>

                            <span className="mr-2"><i class="fa-brands fa-rockrms"></i></span>
                            <span>
                                {{ $officeInfo->office_address }}
                            </span>

                        </p>

                    @endif

                    @if($officeInfo?->mobile)

                        <p>

                            <i class="fa-brands fa-whatsapp"></i>

                            {{ $officeInfo->mobile }}

                        </p>

                    @endif

                    @if($officeInfo?->phone)

                        <p>

                            <i class="fa-brands fa-viber"></i>

                            {{ $officeInfo->phone }}

                        </p>

                    @endif

                    @if($officeInfo?->email)

                        <p>

                            <i class="fa-brands fa-yahoo"></i>

                            <a href="mailto:{{ $officeInfo->email }}" class="hover:text-white">

                                {{ $officeInfo->email }}

                            </a>

                        </p>

                    @endif

                </div>

            </div>

            {{-- Pages --}}
            @include('partials.footer-menu')


            <div class="mt-8">

                @include('frontend.components.date-archive')

            </div>

        </div>

    </div>

    {{-- Bottom Footer --}}
    <div class="border-t border-gray-400">

        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-5 text-sm md:flex-row">

            <p className="text-sm text-white font-bold">

                © {{ date('Y') }}

                {{ $seo?->site_name }}

                {{ $seo?->copyright_credit }}

            </p>

            @include('partials.footer-social')

            <p className="text-sm text-white font-bold">

                Website Debveloped by <a href="https://webservicebd.org" target="__blank">MicroWeb Technology</a>

            </p>
        </div>

    </div>

</footer>