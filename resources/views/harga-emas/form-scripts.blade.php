{{-- Hitung otomatis Harga Beli (per miligram) dari Harga per Gram --}}
<script>
    (function () {
        const MG_PER_GRAM = {{ \App\Models\HargaEmas\HargaEmas::MILIGRAM_PER_GRAM }};
        const hargaGram = document.getElementById('harga_per_gram');
        const jumlah = document.getElementById('jumlah');
        const hargaBeli = document.getElementById('harga_beli');
        if (!hargaGram || !hargaBeli) return;

        function hitung() {
            const perGram = parseFloat(hargaGram.value);
            const qty = Math.max(parseInt(jumlah?.value, 10) || 1, 1);
            hargaBeli.value = isNaN(perGram) ? '' : Math.round(perGram / MG_PER_GRAM * qty);
        }

        hargaGram.addEventListener('input', hitung);
        jumlah?.addEventListener('input', hitung);
        if (hargaGram.value !== '') hitung();
    })();
</script>
