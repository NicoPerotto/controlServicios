<x-filament::widget>
    <x-filament::card class="w-full">
        <h2 class="text-2xl font-bold">¡Bienvenido, {{ $userName }}!</h2>

        @if (count($organizations) > 0)
            <p class="text-l font-bold">Tu organización asociada es:
                   @foreach ($organizations as $organizationName)
                    {{ $organizationName }} 
                @endforeach

        @else
            Por el momento no tienes ninguna organización asociada.
        @endif
    </p>
    </x-filament::card>
</x-filament::widget>