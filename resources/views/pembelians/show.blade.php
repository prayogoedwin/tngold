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
            <button id="btnPrint" type="button"
                class="bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500 text-white font-medium py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors flex items-center justify-center cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                {{ __('Print Thermal') }}
            </button>

            @if(auth()->user()->hasPermission('edit-' . $table))
            <a href="{{ route($table . '.edit', $pembelian->id) }}">
                <x-button type="primary">{{ __('Edit Pembelian') }}</x-button>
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
                    <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Informasi Pembelian</h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">No. Invoice</label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $pembelian->no_invoice }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Customer</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $pembelian->nama_pembeli }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tanggal Transaksi</label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">{{ $pembelian->tanggal->format('d F Y H:i') }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Keterangan</label>
                            <div class="text-md text-gray-900 dark:text-gray-100">{{ $pembelian->keterangan ?? '-' }}</div>
                        </div>
                    </div>
                </div>


                <div class="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-bold text-gray-700 dark:text-gray-300 uppercase mb-4">
                        Transaksi Pembelian
                    </h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Nominal
                            </label>
                            <div class="text-lg font-bold text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($transaksi->nominal ?? 0, 0, ',', '.') }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Tanggal Transaksi
                            </label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">
                                {{ $transaksi->tanggal->format('d F Y') ?? '-' }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Kategori Transaksi
                            </label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">
                                {{ $transaksi->transaksiKategori?->name ?? '-' }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                Toko
                            </label>
                            <div class="text-md font-semibold text-gray-900 dark:text-gray-100">
                                {{ $transaksi->toko?->name ?? '-' }}
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="mt-4">
                <h3 class="text-sm font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-4">Daftar Produk</h3>
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">Asal Emas</th>
                                <th class="px-4 py-3 text-center">Kadar</th>
                                <th class="px-4 py-3 text-center">Satuan</th>
                                <th class="px-4 py-3 text-center">Harga Per Satuan</th>
                                <th class="px-4 py-3 text-center">Berat</th>
                                <th class="px-4 py-3 text-center">Sub Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($pembelian->details as $detail)
                            <tr class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-900/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                    {{ $detail->emas_asal->name }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $detail->kadar->name }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $detail->satuan }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    Rp {{ number_format($detail->harga_per_satuan, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $detail->berat }}
                                </td>
                                <td class="px-4 py-3 text-center font-semibold text-gray-900 dark:text-white">
                                    Rp {{ number_format($detail->total_harga, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700">
                            <tr class="font-semibold text-gray-900 dark:text-white">
                                <td class="px-4 py-3 text-right" colspan="4">Total:</td>
                                <td class="px-4 py-3 text-center">{{ $pembelian->totalBerat() }}</td>
                                <td class="px-4 py-3 text-center font-bold">
                                    Rp {{ number_format($pembelian->totalHarga(), 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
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

    @php
        $toko = $pembelian->tokoOne() ?? $transaksi?->toko;
        $receiptData = [
            'no_invoice' => $pembelian->no_invoice,
            'status' => $pembelian->status,
            'tanggal' => $pembelian->tanggal?->toIso8601String(),
            'nama_pembeli' => $pembelian->nama_pembeli,
            'no_hp_pembeli' => $pembelian->no_hp_pembeli,
            'keterangan' => $pembelian->keterangan,
            'kasir' => $pembelian->createdBy?->name,
            'total_berat' => $pembelian->totalBerat(),
            'total_harga' => $pembelian->totalHarga(),
            'toko' => [
                'name' => $toko?->name ?? config('app.name', 'Toko Emas'),
                'address' => $toko?->address,
                'phone' => $toko?->phone,
            ],
            'details' => $pembelian->details->map(fn ($d) => [
                'emas_asal' => $d->emas_asal?->name ?? '-',
                'kadar' => $d->kadar?->name ?? '-',
                'satuan' => $d->satuan ?? 'gr',
                'harga_per_satuan' => (float) $d->harga_per_satuan,
                'berat' => (float) $d->berat,
                'total_harga' => (float) $d->total_harga,
            ])->values(),
        ];
    @endphp

    <script>
        // ============ ESC/POS Commands ============
        const ESC = 0x1B;
        const GS = 0x1D;
        const LF = 0x0A;

        const ESCPOS = {
            init: [ESC, 0x40], // Initialize
            alignLeft: [ESC, 0x61, 0x00],
            alignCenter: [ESC, 0x61, 0x01],
            alignRight: [ESC, 0x61, 0x02],
            boldOn: [ESC, 0x45, 0x01],
            boldOff: [ESC, 0x45, 0x00],
            doubleOn: [ESC, 0x21, 0x30], // Double width + height
            doubleOff: [ESC, 0x21, 0x00],
            underlineOn: [ESC, 0x2D, 0x01],
            underlineOff: [ESC, 0x2D, 0x00],
            feed: [LF],
            feedLines: (n) => [ESC, 0x64, n], // Feed n lines
            cut: [GS, 0x56, 0x42, 0x00], // Full cut
            cutPartial: [GS, 0x56, 0x01], // Partial cut
        };

        const RECEIPT_DATA = @json($receiptData);
        const btnPrint = document.getElementById('btnPrint');

        let device = null;
        let epOut = null;
        let ifaceNum = null;

        // ============ Helper: Text to Uint8Array ============
        function textBytes(text) {
            return new TextEncoder().encode(text);
        }

        function concatBytes(...arrays) {
            const total = arrays.reduce((sum, a) => sum + a.length, 0);
            const out = new Uint8Array(total);
            let off = 0;
            for (const a of arrays) {
                out.set(a, off);
                off += a.length;
            }
            return out;
        }

        // ============ Format Line (kiri-kanan) ============
        // width: 32 untuk 58mm, 48 untuk 80mm
        function lineLR(left, right, width = 32) {
            const space = width - left.length - right.length;
            if (space <= 0) return left + ' ' + right + '\n';
            return left + ' '.repeat(space) + right + '\n';
        }

        function divider(char = '-', width = 32) {
            return char.repeat(width) + '\n';
        }

        // ============ Kirim Bytes ke Printer ============
        async function sendBytes(bytes) {
            if (!device || epOut === null) throw new Error('Printer belum connect');
            const CHUNK = 512;
            for (let i = 0; i < bytes.length; i += CHUNK) {
                await device.transferOut(epOut, bytes.slice(i, i + CHUNK));
            }
        }

        // ============ Setting default ============
        const DEFAULT_SETTING = {
            print_title: null, // null = pakai nama toko
            width: 32, // 58mm = 32, 80mm = 48
            timezone: 'Asia/Jakarta',
            footer: ['Terima kasih', 'Sampai jumpa kembali'],
        };

        const rp = (n) => 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');

        // Printer thermal tidak bisa emoji / karakter non-ASCII
        const ascii = (s) => String(s ?? '').replace(/[^\x20-\x7E\n]/g, '');

        function fmtDate(iso, tz) {
            if (!iso) return { tgl: '-', jam: '-' };
            const d = new Date(iso);
            const tgl = d.toLocaleDateString('id-ID', {
                timeZone: tz,
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
            const jam = d.toLocaleTimeString('id-ID', {
                timeZone: tz,
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }).replace('.', ':');
            return { tgl, jam };
        }

        function wrapText(text, width) {
            const words = ascii(text).split(/\s+/).filter(Boolean);
            const lines = [];
            let cur = '';
            for (const w of words) {
                if ((cur + ' ' + w).trim().length > width) {
                    if (cur) lines.push(cur);
                    cur = w;
                } else {
                    cur = (cur + ' ' + w).trim();
                }
            }
            if (cur) lines.push(cur);
            return lines.join('\n') + '\n';
        }

        // ============ Build Struk Pembelian ============
        function buildReceipt(data, setting = {}) {
            const S = { ...DEFAULT_SETTING, ...setting };
            const W = S.width;
            const t = (s) => textBytes(ascii(s));
            const toko = data.toko || {};

            const waktu = fmtDate(data.tanggal, S.timezone);
            const dicetak = fmtDate(new Date().toISOString(), S.timezone);

            const p = [];
            const push = (...a) => p.push(...a);

            push(new Uint8Array(ESCPOS.init));

            // ----- Header -----
            push(new Uint8Array(ESCPOS.alignCenter), new Uint8Array(ESCPOS.boldOn), new Uint8Array(ESCPOS.doubleOn));
            push(t((S.print_title || toko.name || 'TOKO EMAS') + '\n'));
            push(new Uint8Array(ESCPOS.doubleOff), new Uint8Array(ESCPOS.boldOff));
            if (S.print_title && toko.name) push(t(toko.name + '\n'));
            if (toko.address) push(t(wrapText(toko.address, W)));
            if (toko.phone) push(t('Telp: ' + toko.phone + '\n'));
            push(t(divider('=', W)));

            // ----- Info Pembelian -----
            push(new Uint8Array(ESCPOS.alignLeft));
            push(t(lineLR('No', data.no_invoice || '-', W)));
            if (data.status) push(t(lineLR('Status', String(data.status).toUpperCase(), W)));
            push(t(lineLR('Tgl', `${waktu.tgl} ${waktu.jam}`, W)));
            if (data.kasir) push(t(lineLR('Kasir', data.kasir, W)));
            push(t(divider('-', W)));

            // ----- Customer -----
            push(t(lineLR('Customer', data.nama_pembeli || '-', W)));
            if (data.no_hp_pembeli) push(t(lineLR('No. HP', data.no_hp_pembeli, W)));
            push(t(divider('-', W)));

            // ----- Items -----
            for (const it of (data.details || [])) {
                push(t(wrapText(`${it.emas_asal} - ${it.kadar}`, W)));
                const left = `  ${it.berat} ${it.satuan} x ${Number(it.harga_per_satuan).toLocaleString('id-ID')}`;
                const right = Number(it.total_harga).toLocaleString('id-ID');
                push(t(lineLR(left, right, W)));
            }
            push(t(divider('-', W)));

            // ----- Total -----
            push(t(lineLR('Total Berat', String(data.total_berat ?? 0), W)));
            push(new Uint8Array(ESCPOS.boldOn));
            push(t(lineLR('TOTAL', rp(data.total_harga), W)));
            push(new Uint8Array(ESCPOS.boldOff));
            if (data.keterangan) {
                push(t(divider('-', W)));
                push(t(wrapText('Ket: ' + data.keterangan, W)));
            }
            push(t(divider('=', W)));

            // ----- Footer -----
            push(new Uint8Array(ESCPOS.alignCenter));
            (Array.isArray(S.footer) ? S.footer : [S.footer]).forEach(f => push(t(f + '\n')));
            push(t(`Dicetak: ${dicetak.tgl} ${dicetak.jam}\n`));

            push(new Uint8Array(ESCPOS.feedLines(4)));
            push(new Uint8Array(ESCPOS.cut));

            return concatBytes(...p);
        }

        async function connectPrinter() {
            if (device && device.opened && epOut !== null) return;

            try {
                device = await navigator.usb.requestDevice({ filters: [] });
                await device.open();
                if (device.configuration === null) await device.selectConfiguration(1);

                // Cari interface yang punya endpoint bulk OUT (prioritas class 7 = printer)
                let found = null;
                for (const iface of device.configuration.interfaces) {
                    for (const alt of iface.alternates) {
                        const ep = alt.endpoints.find(e => e.direction === 'out' && e.type === 'bulk');
                        if (ep && (!found || alt.interfaceClass === 7)) {
                            found = {
                                num: iface.interfaceNumber,
                                alt: alt.alternateSetting,
                                ep: ep.endpointNumber
                            };
                        }
                    }
                }
                if (!found) throw new Error('Endpoint OUT tidak ditemukan');

                await device.claimInterface(found.num);
                if (found.alt !== 0) await device.selectAlternateInterface(found.num, found.alt);

                ifaceNum = found.num;
                epOut = found.ep;
            } catch (err) {
                try {
                    await device?.close();
                } catch {}
                device = null;
                epOut = null;
                ifaceNum = null;
                throw err;
            }
        }

        // ============ Print ============
        btnPrint.addEventListener('click', async () => {
            if (!('usb' in navigator)) {
                alert('Browser tidak mendukung Web USB API. Gunakan Chrome/Edge terbaru untuk mencetak dengan printer Thermal.');
                return;
            }

            try {
                await connectPrinter();
                const bytes = buildReceipt(RECEIPT_DATA);
                await sendBytes(bytes);
                alert('Struk berhasil dicetak!');
            } catch (err) {
                console.error(err);
                alert('Gagal print: ' + err.message);
            }
        });
    </script>
</x-layouts.app>