@props(['baris' => 6])
<div {{ $attributes->merge(['class' => 'space-y-5 p-6']) }} aria-hidden="true">
    @for ($i = 0; $i < $baris; $i++)
        <div class="flex gap-5"><span class="kerangka h-5 w-10"></span><span class="kerangka h-5 flex-1"></span><span class="kerangka h-5 w-32"></span><span class="kerangka h-5 flex-2"></span><span class="kerangka h-5 w-24"></span></div>
    @endfor
</div>
