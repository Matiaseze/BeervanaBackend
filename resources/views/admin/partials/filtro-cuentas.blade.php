<div class="bv-accounts-head" id="{{ $grupo }}">
    <h2>{{ ucfirst($grupo) }} <span>{{ $total }}</span></h2>
    <nav aria-label="Estado de {{ $grupo }}" class="bv-accounts-filter">
        @foreach (['activos'=>'Activos','todos'=>'Todos','bloqueados'=>'Bloqueados'] as $valor=>$texto)
            <a href="{{ route('usuarios.index', array_merge(request()->only(['q','personal','clientes', $grupo === 'personal' ? 'page' : 'personal_page']), [$grupo=>$valor])) }}#{{ $grupo }}"
               @if($seleccion === $valor) aria-current="page" @endif>{{ $texto }}</a>
        @endforeach
    </nav>
</div>
