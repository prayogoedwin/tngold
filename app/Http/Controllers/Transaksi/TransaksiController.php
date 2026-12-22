<?php

namespace App\Http\Controllers\Transaksi;

use Illuminate\Http\Request;
use Carbon\Carbon;

use App\Http\Controllers\Controller;
use App\Models\Transaksi\Transaksi;
use App\Models\Transaksi\TransaksiKategori;
use Yajra\DataTables\Facades\DataTables;

// this is not real controller, just a template for dynamic CRUD operations
class TransaksiController extends Controller
{
    protected Transaksi $model;


    public function __construct()
    {
        $this->model = new Transaksi();
    }


    public function index()
    {
        $structure = (new Transaksi())->structure();

        // filter toko hanya untuk user yang tidak dibatasi ke satu toko (super admin / owner)
        $tokoOptions = auth()->user()->isRestrictedToAToko()
            ? []
            : \App\Models\Toko::orderBy('name')->pluck('name', 'id')->toArray();

        return view('transaksi.index', array_merge($structure, ['tokoOptions' => $tokoOptions]));
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {

            $transaksis = Transaksi::query()->with('transaksiKategori', 'toko', 'transaksiTipe');

            //jika user restricted ke toko tertentu, filter transaksi berdasarkan toko yang dipilih
            if (auth()->user()->isRestrictedToAToko()) {
                $selectedTokoId = session('selected_toko_id');
                $transaksis->where('toko_id', $selectedTokoId);
            }

            //apply filters based on request parameters
            if($request->filled(['startdate','enddate'])) {
                $start = Carbon::parse($request->startdate)->toDateString();
                $end   = Carbon::parse($request->enddate)->toDateString();

                $transaksis->whereBetween('tanggal', [$start, $end]);
            }
            
            if($request->filled('toko_id') && ! auth()->user()->isRestrictedToAToko()) {
                $transaksis->where('toko_id', $request->toko_id);
            }

            if($request->filled('type')) {
                $transaksis->where('transaksi_tipe_id', $request->type);
            }
            
            return DataTables::of($transaksis)
                ->addIndexColumn()
                
                ->addColumn('actions', function ($row) {
                    $actions = '';
                    
                    if (auth()->user()->hasPermission('show-transaksis')) {
                        $actions .= '<a href="' . route('transaksis.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }
                    
                    if (auth()->user()->hasPermission('edit-transaksis')) {
                        $actions .= '<a href="' . route('transaksis.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }
                    
                    if (auth()->user()->hasPermission('delete-transaksis')) {
                        $actions .= '<form action="' . route('transaksis.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }
                    
                    return $actions;
                })
                ->editColumn('nominal', function ($row) {
                    //rata kanan
                    return  '<div style="text-align: right;">' . $this->formatRupiah($row->nominal) . '</div>';
                })
                ->editColumn('tanggal', function ($row) {
                    return $row->tanggal ? $row->tanggal->format('Y-m-d') : '';
                })
                ->rawColumns(['actions', 'nominal'])
                ->make(true);
        }
    }

    public function show(Transaksi $transaksi)
    {
        $structure = $transaksi->structure();
        $data = $transaksi;

        // transaksi dari pembelian: tampilkan juga detail pembeliannya
        $pembelians = $transaksi->pembelians()->with('details.emas_asal', 'details.kadar')->get();

        return view('dynamiccrud.show', array_merge($structure, [
            'data' => $data,
            'pembelians' => $pembelians,
            'extraView' => $pembelians->isNotEmpty() ? 'transaksi.partials.detail-pembelian' : null,
        ]));
    }

    public function createPemasukan()
    {
        $structure = (new Transaksi())->structure();
        $structure['columns'][1]['options'] = TransaksiKategori::where('type', 'IN')->pluck('name', 'id')->toArray();

        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }
    public function createPengeluaran()
    {
        $structure = (new Transaksi())->structure();
        $structure['columns'][1]['options'] = TransaksiKategori::where('type', 'OUT')->pluck('name', 'id')->toArray();
        // dd($structure);
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $transaksiKategori = TransaksiKategori::find($validatedData['transaksi_kategori_id']);

        $validatedData['transaksi_tipe_id'] = $transaksiKategori->type == 'IN' ? 1 : 2;

        $transaksi = Transaksi::create($validatedData);

        return redirect()->route('transaksis.index')->with('success', 'Transaksi created successfully.');
    }

    public function edit(Transaksi $transaksi)
    {
        $structure = $transaksi->structure();
        $data = $transaksi;
        return view('dynamiccrud.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, Transaksi $transaksi)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $transaksiKategori = TransaksiKategori::find($validatedData['transaksi_kategori_id']);
        $validatedData['transaksi_tipe_id'] = $transaksiKategori->type == 'IN' ? 1 : 2;


        $transaksi->update($validatedData);

        return redirect()->route('transaksis.index')->with('success', 'Transaksi updated successfully.');
    }

    public function destroy(Transaksi $transaksi)
    {
        $transaksi->delete();
        return redirect()->route('transaksis.index')->with('success', 'Transaksi deleted successfully.');
    }
}
