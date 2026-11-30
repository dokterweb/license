<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard') - HPP License Server</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <style>
        body {
            background: #f5f6fa;
        }

        .sidebar {
            min-height: 100vh;
            background: #212529;
        }

        .sidebar .nav-link {
            color: #adb5bd;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 5px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: #343a40;
            color: white;
        }

        .stat-card {
            border: 0;
            border-radius: 12px;
        }
    </style>

    @stack('styles')
</head>
<body>

<div class="container-fluid">
    <div class="row">

        <aside class="col-md-2 sidebar p-3">

            <h5 class="text-white fw-bold mb-4">
                <i class="fa fa-key me-2"></i> HPP SERVER
            </h5>

            <div class="nav flex-column">

                <a href="{{ route('dashboard') }}"
                   class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="fa fa-dashboard me-2"></i> Dashboard
                </a>

                <a href="{{ route('admin.licenses.index') }}"
                class="nav-link {{ request()->routeIs('admin.licenses.*') ? 'active' : '' }}">
                    <i class="fa fa-key me-2"></i>
                    License
                </a>

                <a href="#" class="nav-link">
                    <i class="fa fa-box me-2"></i> Produk
                </a>

                <a href="#" class="nav-link">
                    <i class="fa fa-history me-2"></i> Log Aktivitas
                </a>

            </div>

        </aside>

        <main class="col-md-10 p-0">

            <nav class="navbar bg-white border-bottom px-4 py-3">

                <span class="fw-semibold">
                    @yield('page-title', 'Dashboard')
                </span>

                <div class="ms-auto d-flex align-items-center gap-3">

                    <span class="text-muted">
                        {{ auth()->user()->name }}
                    </span>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf

                        <button class="btn btn-outline-danger btn-sm">
                            <i class="fa fa-sign-out-alt me-1"></i>
                            Logout
                        </button>
                    </form>

                </div>

            </nav>

            <div class="p-4">

                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                @yield('content')

            </div>

        </main>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@stack('scripts')

</body>
</html>
