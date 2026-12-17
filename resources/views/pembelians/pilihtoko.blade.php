<x-layouts.app>
    <div class="mb-6 flex items-center text-sm">
        <a href="{{ route('dashboard') }}"
            class="text-blue-600 dark:text-blue-400 hover:underline">{{ __('Dashboard') }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-gray-500 dark:text-gray-400">{{ __('Kasir') }}</span>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ __('Pilih Toko') }}</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">{{ __('') }}</p>
    </div>

    <div class="container">
        <h2>Pilih Toko untuk Kasir</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($tokos as $toko)
            <div class="col-lg-2 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-4">
                <div class="card">
                    <div class="card-body">
                        <h5>{{ $toko->name }}</h5>
                        <p>{{ $toko->alamat }}</p>
                        <button type="button" onclick="openKodeAksesModal({{ $toko->id }})" class=" w-100 flex-1 bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md transition duration-200">
                            Pilih Toko Ini
                        </button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <div id="kode-akses-modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 p-6 rounded shadow-lg">
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Enter Access Code</h2>
            <form id="tokos-form" method="POST" action="{{ route('pembelians.simpantoko') }}">
                @csrf

                <input type="hidden" name="_method" value="POST">
                <input type="hidden" name="toko_id" id="toko-id">
                <div class="mb-4">
                    <label for="kode_akses" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Access Code</label>
                    <input type="text" name="kode_akses" id="kode_akses" class="mt-1 block w-full border border-gray-300 dark:border-gray-700 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-gray-100">
                </div>
                <div class="flex justify-end">
                    <button type="button" onclick="closeKodeAksesModal()" class="mr-2 px-4 py-2 bg-gray-300 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Masuk</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openKodeAksesModal(id) {
            document.getElementById('toko-id').value = id;
            document.getElementById('kode-akses-modal').classList.remove('hidden');
        }

        function closeKodeAksesModal() {
            document.getElementById('kode-akses-modal').classList.add('hidden');
        }
    </script>
</x-layouts.app>