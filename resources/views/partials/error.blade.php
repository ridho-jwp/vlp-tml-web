{{-- Dipakai oleh errors/401, 403, 404, 500, 503 --}}
<div class="h-svh">
    <div class="m-auto flex h-full w-full flex-col items-center justify-center gap-2">
        <h1 class="text-[7rem] leading-tight font-bold">{{ $code }}</h1>
        <span class="font-medium">{{ $heading }}</span>
        <p class="text-center text-muted-foreground">{!! $text !!}</p>
        <div class="mt-6 flex gap-4">
            @if (!empty($learn))
                <a href="#" class="btn btn-outline">Learn more</a>
            @else
                <button type="button" class="btn btn-outline" data-go-back>Go Back</button>
                <a href="{{ url('/') }}" class="btn">Back to Home</a>
            @endif
        </div>
    </div>
</div>
