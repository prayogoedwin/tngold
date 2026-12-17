<x-layouts.app>
    <div class="mb-6 flex items-center text-sm">
        <a href="{{ route('dashboard') }}"
            class="text-blue-600 dark:text-blue-400 hover:underline">{{ __('Dashboard') }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <a href="{{ route($table . '.index') }}"
            class="text-blue-600 dark:text-blue-400 hover:underline">{{ $title }}</a>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
        <span class="text-gray-500 dark:text-gray-400">{{ __('View') }}</span>
    </div>

    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">View {{ $title }}</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $title }} details</p>
        </div>
        <div class="flex gap-2">
            @if(auth()->user()->hasPermission('edit-' . $table))
            <a href="{{ route($table . '.edit', $data->id) }}">
                <x-button type="primary">{{ __('Edit Toko') }}</x-button>
            </a>
            @endif

            <a href="{{ route($table . '.index') }}">
                <x-button type="secondary">{{ __('Kembali') }}</x-button>
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 border-b border-gray-100 dark:border-gray-700 pb-6">
                <div>
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Informasi Toko</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Nama Toko</label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $data->name }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Kode</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $data->code ?? '-' }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Alamat</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $data->address }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Telepon</label>
                            <div class="text-md text-gray-900 dark:text-gray-100">{{ $data->phone ?? '-' }}</div>
                        </div>
                    </div>
                </div>


                <div class="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase mb-4">
                        Finansial Toko
                    </h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Saldo Saat ini
                            </label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($data->currentSaldo() ?? 0, 0, ',', '.') }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Total Pembelian
                            </label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">
                                {{ $data->pembelians()->count() ?? 0 }}
                            </div>
                        </div>


                    </div>
                </div>

            </div>

            <div class="mt-4">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Admin Toko</h3>
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3 text-center">Nama Admin</th>
                                <th class="px-4 py-3 text-center">Email</th>
                                <th class="px-4 py-3 text-center">Role</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($data->users->take(5) as $index => $user)
                            <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <a href="{{ route('users.show', $user) }}">{{ $user->name }}</a>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $user->email }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $user->roles->pluck('name')->join(', ') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        
                    </table>
                </div>
            </div>

            <div class="mt-4">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">5 Riwayat Pembelian Terbaru</h3>
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">No Invoice</th>
                                <th class="px-4 py-3 text-center">Nama Pembeli</th>
                                <th class="px-4 py-3 text-center">Tanggal</th>
                                <th class="px-4 py-3 text-center">Total Berat</th>
                                <th class="px-4 py-3 text-center">Total Harga</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($data->pembelians->take(5) as $pembelian)
                            <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    <a href="{{route('pembelians.show', $pembelian)}}">{{ $pembelian->no_invoice }}</a>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $pembelian->nama_pembeli }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $pembelian->tanggal ? $pembelian->tanggal->format('Y-m-d') : '' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    {{ $pembelian->totalBerat() }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    Rp {{ number_format($pembelian->totalHarga(), 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        
                    </table>
                </div>
            </div>

            <div class="mt-4">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">5 Riwayat Transaksi Terbaru</h3>
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3 text-center">Kategori Transaksi</th>
                                <th class="px-4 py-3 text-center">Tipe</th>
                                <th class="px-4 py-3 text-center">Nominal</th>
                                <th class="px-4 py-3 text-center">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($data->transaksis->take(5) as $pembelian)
                            <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    <a href="{{route('transaksis.show', $pembelian)}}">{{ $pembelian->kode }}</a>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $pembelian->transaksiKategori->name}}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $pembelian->transaksiTipe->name }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    Rp {{ number_format($pembelian->nominal, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $pembelian->tanggal ? $pembelian->tanggal->format('Y-m-d') : '' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        
                    </table>
                </div>
            </div>

            <div class="mt-8 flex gap-3">
                <a href="{{ route($table . '.index') }}">
                    <x-button type="primary">Kembali ke Daftar</x-button>
                </a>
            </div>
        </div>
    </div>

    
</x-layouts.app>