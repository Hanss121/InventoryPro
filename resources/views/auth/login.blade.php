<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login</title>
        <link href="{{ asset('css/output.css') }}" rel="stylesheet">
        @vite('resources/css/app.css')
        <script src="https://cdn.tailwindcss.com"></script>
    </head>

    <body class="flex min-h-screen items-center justify-center bg-gray-50">

        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl transition-transform hover:scale-105">
            <!-- Logo / Brand -->
            <div class="mb-6 flex justify-center">
                <div class="flex w-[200px] items-center justify-center text-xl font-bold text-white">
                    <img src="{{ asset('images/logo.png') }}" alt="">
                </div>
            </div>

            <h2 class="mb-6 text-lg font-semibold text-gray-800">Selamat Datang, Silakan Login
            </h2>

            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-100 px-4 py-2 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form class="space-y-5" method="POST" action="{{ route('login.post') }}">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                    <input
                        class="w-full rounded-lg border border-gray-300 p-3 text-sm placeholder-gray-400 transition focus:border-blue-500 focus:ring-1 focus:ring-blue-200"
                        name="email" type="email" placeholder="masukkan email" required>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Password</label>
                    <input
                        class="w-full rounded-lg border border-gray-300 p-3 text-sm placeholder-gray-400 transition focus:border-blue-500 focus:ring-1 focus:ring-blue-200"
                        name="password" type="password" placeholder="Masukkan password" required>
                </div>

                <button
                    class="w-full rounded-lg bg-blue-600 py-3 font-semibold text-white shadow transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-200 focus:ring-offset-1">
                    Login
                </button>
            </form>
        </div>

    </body>

</html>
