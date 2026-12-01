<form action="{{ route('panel.logout') }}" method="post">
    @csrf
    <button type="submit">Cerrar sesión</button>
</form>
