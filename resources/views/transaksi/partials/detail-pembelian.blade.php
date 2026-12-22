{{-- Detail pembelian yang terkait dengan transaksi ini --}}
@foreach ($pembelians as $pembelian)
<div class="mt-6 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
    <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 dark:border-gray-700">
        <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">
            Detail Pembelian #{{ $pembelian->no_invoice }}
        </h3>
        @if (auth()->user()->hasPermission('show-pembelians'))
        <a href="{{ route('pembelians.show', $pembelian) }}" class="text-sm text-blue-600 dark:text-blue-400 hover:underline">
            Lihat Pembelian &rarr;
        </a>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
            <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3">Asal Emas</th>
                    <th class="px-4 py-3 text-center">Kadar</th>
                    <th class="px-4 py-3 text-right">Harga per Gram</th>
                    <th class="px-4 py-3 text-right">Berat (gram)</th>
                    <th class="px-4 py-3 text-right">Sub Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($pembelian->details as $detail)
                <tr class="bg-white dark:bg-gray-800">
                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $detail->emas_asal?->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-center">{{ $detail->kadar?->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-right">Rp {{ number_format($detail->harga_per_satuan, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-right">{{ rtrim(rtrim(number_format($detail->berat, 3, ',', '.'), '0'), ',') }}</td>
                    <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-white">Rp {{ number_format($detail->total_harga, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 dark:bg-gray-700">
                <tr class="font-semibold text-gray-900 dark:text-white">
                    <td class="px-4 py-3 text-right" colspan="3">Total ({{ $pembelian->details->count() }} item):</td>
                    <td class="px-4 py-3 text-right">{{ rtrim(rtrim(number_format($pembelian->totalBerat(), 3, ',', '.'), '0'), ',') }} gram</td>
                    <td class="px-4 py-3 text-right font-bold">Rp {{ number_format($pembelian->totalHarga(), 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endforeach
