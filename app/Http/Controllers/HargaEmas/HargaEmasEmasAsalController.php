<?php

namespace App\Http\Controllers\HargaEmas;

use App\Http\Controllers\Controller;
use App\Models\HargaEmas\HargaEmasEmasAsal;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class HargaEmasEmasAsalController extends Controller
{
    protected HargaEmasEmasAsal $model;

    public function __construct()
    {
        $this->model = new HargaEmasEmasAsal();
    }

    public function index()
    {
        $structure = (new HargaEmasEmasAsal())->structure();
        return view('dynamiccrud.index', $structure);
    }

    public function indexTable(Request $request)
    {
        if (request()->ajax()) {
            $objects = HargaEmasEmasAsal::query();

            return DataTables::of($objects)
                ->addIndexColumn()
                ->addColumn('actions', function ($row) {
                    $actions = '';

                    if (auth()->user()->hasPermission('show-harga-emas-emas-asal')) {
                        $actions .= '<a href="' . route('harga-emas-emas-asal.show', $row) . '" class="text-green-600 dark:text-green-400 hover:underline mr-3">View</a>';
                    }

                    if (auth()->user()->hasPermission('edit-harga-emas-emas-asal')) {
                        $actions .= '<a href="' . route('harga-emas-emas-asal.edit', $row) . '" class="text-blue-600 dark:text-blue-400 hover:underline mr-3">Edit</a>';
                    }

                    if (auth()->user()->hasPermission('delete-harga-emas-emas-asal')) {
                        $actions .= '<form action="' . route('harga-emas-emas-asal.destroy', $row) . '" method="POST" class="inline" onsubmit="return confirm(\'Are you sure?\')">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Delete</button>
                        </form>';
                    }

                    return $actions;
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '';
                })
                ->rawColumns(['actions'])
                ->make(true);
        }
    }

    public function show(HargaEmasEmasAsal $hargaEmasEmasAsal)
    {
        $structure = $hargaEmasEmasAsal->structure();
        $data = $hargaEmasEmasAsal;
        return view('dynamiccrud.show', array_merge($structure, ['data' => $data]));
    }

    public function create()
    {
        $structure = (new HargaEmasEmasAsal())->structure();
        return view('dynamiccrud.create', $structure);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
        ]);

        HargaEmasEmasAsal::create($validatedData);

        return redirect()->route('harga-emas-emas-asal.index')->with('success', 'Emas Asal created successfully.');
    }

    public function edit(HargaEmasEmasAsal $hargaEmasEmasAsal)
    {
        $structure = $hargaEmasEmasAsal->structure();
        $data = $hargaEmasEmasAsal;
        return view('dynamiccrud.edit', array_merge($structure, ['data' => $data]));
    }

    public function update(Request $request, HargaEmasEmasAsal $hargaEmasEmasAsal)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
        ]);

        $hargaEmasEmasAsal->update($validatedData);

        return redirect()->route('harga-emas-emas-asal.index')->with('success', 'Emas Asal updated successfully.');
    }

    public function destroy(HargaEmasEmasAsal $hargaEmasEmasAsal)
    {
        $hargaEmasEmasAsal->delete();
        return redirect()->route('harga-emas-emas-asal.index')->with('success', 'Emas Asal deleted successfully.');
    }
}
