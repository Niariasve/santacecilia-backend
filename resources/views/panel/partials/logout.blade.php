<form action="{{ route('panel.logout') }}" method="post">
    @csrf
    <button type="submit" class="nav-link w-full cursor-pointer text-left">Cerrar sesión</button>
</form>
