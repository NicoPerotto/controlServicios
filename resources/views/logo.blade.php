<div id="pDivLogo"style="display: flex; align-items: center; width: 100%; padding: 1%; gap: 1%;">
    <!-- Logo (1/4 del ancho) -->
    <div style="width: 25%; text-align: center;">
        <img  src="{{ asset('images/logo2.png') }}" alt="logo claro" style="width: 80%;"
        >
    </div>
    <!-- Texto (3/4 del ancho) -->
    <div style="width: 75%; font-weight: bold; font-size: calc(100%); line-height: calc(100%);" >
        {{ \Filament\Facades\Filament::getBrandName() }}
        <br> <!-- Oculta el salto de línea en pantallas pequeñas -->
        <span  style="color: gray; font-size: 0.875rem;">
            Municipalidad de Río Cuarto
        </span>
    </div>
</div>