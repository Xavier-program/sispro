<x-guest-layout>

    <div class="mb-6 text-center">
        <h1 class="text-3xl font-bold text-gray-800">
            ASISPRO
        </h1>

        <p class="text-sm text-gray-500 mt-2">
            Control inteligente de asistencia laboral
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- CORREO -->
        <div>
            <x-input-label for="email" value="Correo electrónico" />

            <x-text-input
                id="email"
                class="block mt-1 w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
            />

            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- CONTRASEÑA -->
        <div class="mt-4">
            <x-input-label for="password" value="Contraseña" />

            <div class="relative mt-1">
                <x-text-input
                    id="password"
                    class="block w-full pr-16"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                />
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- RECORDAR SESIÓN -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                    name="remember"
                >

                <span class="ms-2 text-sm text-gray-600">
                    Recordar mi sesión
                </span>
            </label>
        </div>

        <!-- BOTONES -->
        <div class="flex items-center justify-between mt-5">

            @if (Route::has('password.request'))
                <a
                    class="underline text-sm text-gray-600 hover:text-gray-900"
                    href="{{ route('password.request') }}"
                >
                    ¿Olvidaste tu contraseña?
                </a>
            @endif

            <x-primary-button>
                Iniciar sesión
            </x-primary-button>

        </div>

    </form>

    <!-- REGISTRO EMPRESARIAL -->
    <div class="mt-7 pt-5 border-t border-gray-200 text-center">

        <p class="text-sm text-gray-600 mb-3">
            ¿Todavía no tienes una cuenta empresarial?
        </p>

        <a
            href="{{ route('company.register') }}"
            class="inline-flex items-center justify-center w-full px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition"
        >
            Registrar mi empresa
        </a>

        <p class="text-xs text-gray-400 mt-4">
            ASISPRO © 2026 · Sistema de control de asistencia
        </p>

    </div>

</x-guest-layout>
