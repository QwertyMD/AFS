<aside class="sidebar">
    <div class="logo">
        Task Manager
    </div>
    <nav>
        @auth
        <a href="{{ route('tasks.index') }}"
            class="nav-link {{ request()->routeIs('tasks.index') ? 'active' : '' }}">
            Tasks
        </a>

        <a href="{{ route('tasks.create') }}"
            class="nav-link {{ request()->routeIs('tasks.create') ? 'active' : '' }}">
            Create Task
        </a>

        <div class="nav-link">Logged In As: {{ auth()->user()->name }}</div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <x-button type="submit" variant="outline">Log out</x-button>
        </form>
        @endauth

        @guest
        <a href="{{ route('login') }}" class="nav-link">Log in</a>
        <a href="{{ route('register') }}" class="nav-link">Register</a>
        @endguest
    </nav>

</aside>