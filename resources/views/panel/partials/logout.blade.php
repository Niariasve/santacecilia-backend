<form action="{{ route('panel.logout') }}" method="post">
    @csrf
    <button type="submit" class="btn-secondary">Cerrar sesión</button>
</form>
