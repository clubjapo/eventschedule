<x-app-guest-layout page-title="ClubJapo Eventos">
    <div class="w-full text-center">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">ClubJapo Eventos</h1>
        <p class="mt-4 text-gray-600 dark:text-gray-400">
            El área de organización está en preparación y, de momento, sólo está disponible para administradores de ClubJapo.
        </p>
        <form method="POST" action="{{ route('logout') }}" class="mt-8">
            @csrf
            <button type="submit" class="font-medium text-red-700 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300">
                Cerrar sesión
            </button>
        </form>
    </div>
</x-app-guest-layout>
