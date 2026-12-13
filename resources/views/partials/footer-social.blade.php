<div class="flex flex-wrap gap-3">

    @if($socials?->facebook_url)
        <a href="{{ $socials->facebook_url }}" target="_blank"
           class="rounded-full bg-blue-600 p-2 text-white hover:opacity-90 transition">
            <i class="fa-brands fa-facebook"></i>
        </a>
    @endif

    @if($socials?->twitter_url)
        <a href="{{ $socials->twitter_url }}" target="_blank"
           class="rounded-full bg-gray-600 p-2 text-white hover:opacity-90 transition">
            <i class="fa-brands fa-x-twitter"></i>
        </a>
    @endif

    @if($socials?->pinterest_url)
        <a href="{{ $socials->pinterest_url }}" target="_blank"
           class="rounded-full bg-red-500 p-2 text-white hover:opacity-90 transition">
            <i class="fa-brands fa-pinterest"></i>
        </a>
    @endif

    @if($socials?->tiktok_url)
        <a href="{{ $socials->tiktok_url }}" target="_blank"
           class="rounded-full bg-gray-700 p-2 text-white hover:opacity-90 transition">
            <i class="fa-brands fa-tiktok"></i>
        </a>
    @endif

     @if($socials?->instagram_url)
        <a href="{{ $socials->instagram_url }}" target="_blank"
           class="rounded-full bg-pink-600 p-2 text-white hover:opacity-90 transition">
            <i class="fa-brands fa-instagram"></i>
        </a>
    @endif

    @if($socials?->youtube_url)
        <a href="{{ $socials->youtube_url }}" target="_blank"
           class="rounded-full bg-red-600 p-2 text-white hover:opacity-90 transition">
            <i class="fa-brands fa-youtube"></i>
        </a>
    @endif

    @if($socials?->whatsapp_url)
        <a href="{{ $socials->whatsapp_url }}" target="_blank"
           class="rounded-full bg-green-600 p-2 text-white hover:opacity-90 transition">
            <i class="fa-brands fa-square-whatsapp"></i>
        </a>
    @endif

</div>