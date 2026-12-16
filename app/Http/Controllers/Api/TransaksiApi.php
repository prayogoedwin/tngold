<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transaksi\Transaksi;
use App\Models\Transaksi\TransaksiKategori;
use App\Models\Transaksi\TransaksiTipe;
use App\Models\Toko;
use OpenApi\Attributes as OA;

class TransaksiApi extends Controller
{
    protected Transaksi $model;

    public function __construct()
    {
        $this->model = new Transaksi();
    }

    #[OA\Get(
        path: '/transaksis',
        operationId: 'getTransaksiList',
        summary: 'Get list of transactions',
        description: 'Retrieves all transactions belonging to a specific store. Requires the view-transaksis permission.',
        tags: ['Transaksi'],
        security: [['bearerAuth' => []]],
        parameters: [

            new OA\Parameter(
                name: 'per_page',
                description: 'Number of items per page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', example: 10)
            ),
            new OA\Parameter(
                name: 'page',
                description: 'Page number',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'search',
                description: 'Search query',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'tipe',
                description: 'Filter by transaksi tipe',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'toko_id',
                in: 'query',
                description: 'ID of the store (toko). kalau dari aplikasi pembelian maka ini akan otomatis diisi dengan toko yang terkait dengan user.',
                required: false,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Transaksis retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Transaksis retrieved successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'toko_id', type: 'integer', example: 1),
                                    new OA\Property(property: 'tipe', type: 'string', example: 'IN'),
                                    new OA\Property(property: 'nominal', type: 'number', example: 500000),
                                    new OA\Property(property: 'keterangan', type: 'string', example: 'Penjualan emas 1 gram'),
                                    new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                    new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z')
                                ]
                            )
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - missing permission view-transaksis',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The toko id field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'toko_id',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The toko id field is required.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function indexPembelian(Request $request)
    {

        $per_page = $request->integer('per_page', 10);
        $page = $request->integer('page', 1);
        $searchQuery = $request->string('search');
        $tipe = $request->integer('tipe');


        $user = $request->user();
        $toko_id = $user->tokos->first()->id;

        $transaksis = Transaksi::where('toko_id', $toko_id);

        if ($tipe) {

            $transaksis->where('transaksi_tipe_id', $tipe);
        }

        if ($searchQuery != '') {
            $transaksis->where(function ($query) use ($searchQuery) {
                $query->where('kode', 'like', "%{$searchQuery}%")
                    ->orWhere('keterangan', 'like', "%{$searchQuery}%")
                    ->orWhere('tanggal', 'like', "%{$searchQuery}%")
                    ->orWhere('nominal', 'like', "%{$searchQuery}%")
                    ->orWhereHas('transaksiKategori', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%");
                    });
            });
        }

        $transaksis->orderBy('id', 'desc');

        $transaksis = $transaksis->paginate($per_page, ['*'], 'page', $page);

        $data = $transaksis->getCollection()
            ->map(
                fn(Transaksi $t) =>
                $t->transformed()
            );

        $output = $transaksis->toArray();
        $output['data'] = $data;

        return $this->apiResponseOk(
            data: $output,
            message: 'Transaksis retrieved successfully.'
        );
    }
    public function indexInternal(Request $request)
    {
        $transaksis = Transaksi::query();
        $per_page = $request->integer('per_page', 10);
        $page = $request->integer('page', 1);

        $tipe = $request->integer('tipe');
        $searchQuery = $request->string('search');

        $toko_id = $request->integer('toko_id');

        if ($toko_id) {
            $transaksis->where('toko_id', $toko_id);
        }

        if ($tipe) {
            $transaksis->where('transaksi_tipe_id', $tipe);
        }

        if ($searchQuery != '') {
            $transaksis->where(function ($query) use ($searchQuery) {
                $query->where('kode', 'like', "%{$searchQuery}%")
                    ->orWhere('keterangan', 'like', "%{$searchQuery}%")
                    ->orWhere('tanggal', 'like', "%{$searchQuery}%")
                    ->orWhere('nominal', 'like', "%{$searchQuery}%")
                    ->orWhereHas('transaksiKategori', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%");
                    });
            });
        }

        $transaksis->orderBy('id', 'desc');

        $transaksis = $transaksis->paginate($per_page, ['*'], 'page', $page);

        $data = $transaksis->getCollection()
            ->map(
                fn(Transaksi $t) =>
                $t->transformed()
            );

        $output = $transaksis->toArray();
        $output['data'] = $data;

        return $this->apiResponseOk(
            data: $output,
            message: 'Transaksis retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/transaksis/current-saldo',
        operationId: 'getTransaksiCurrentSaldo',
        summary: 'Get current balance',
        description: 'Retrieves the current balance (saldo) of a specific store. Requires the view-transaksis permission.',
        tags: ['Transaksi'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'toko_id',
                in: 'query',
                description: 'ID of the store (toko). kalau dari aplikasi pembelian maka ini akan otomatis diisi dengan toko yang terkait dengan user.',
                required: false,
                schema: new OA\Schema(type: 'integer')
            ),

        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Current saldo retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'current_saldo', type: 'number', example: 15000000)
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - missing permission view-transaksis',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The selected toko id is invalid.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'toko_id',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The selected toko id is invalid.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function getCurrentSaldoPembelian(Request $request)
    {
        $user = $request->user();
        $toko_id = $user->tokos->first()->id;


        $saldo = $this->model->currentSaldo($toko_id);
        $total_nominal_transaksi_masuk = $this->model->transaksiMasuk()->where('toko_id', $toko_id)->sum('nominal');
        $total_nominal_transaksi_keluar = $this->model->transaksiKeluar()->where('toko_id', $toko_id)->sum('nominal');


        return $this->apiResponseOk(
            data: [
                'current_saldo' => $saldo,
                'total_nominal_transaksi_masuk' => $total_nominal_transaksi_masuk,
                'total_nominal_transaksi_keluar' => $total_nominal_transaksi_keluar
            ],
            message: 'Current saldo retrieved successfully.'
        );
    }

    public function getCurrentSaldoInternal(Request $request)
    {
        $validated = $request->validate([
            'toko_id' => ['nullable', 'integer', 'exists:tokos,id'],
        ]);
        $toko_id = $validated['toko_id'] ?? null;

        if ($toko_id) {

            $saldo = $this->model->currentSaldo($toko_id);
            $total_nominal_transaksi_masuk = $this->model->transaksiMasuk()->where('toko_id', $toko_id)->sum('nominal');
            $total_nominal_transaksi_keluar = $this->model->transaksiKeluar()->where('toko_id', $toko_id)->sum('nominal');
        } else {
            $saldo = $this->model->currentSaldoAll();
            $total_nominal_transaksi_masuk = $this->model->transaksiMasuk()->sum('nominal');
            $total_nominal_transaksi_keluar = $this->model->transaksiKeluar()->sum('nominal');
        }

        

        return $this->apiResponseOk(
            data: [
                'current_saldo' => $saldo,
                'total_nominal_transaksi_masuk' => $total_nominal_transaksi_masuk,
                'total_nominal_transaksi_keluar' => $total_nominal_transaksi_keluar,
            ],
            message: 'Current saldo retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/transaksis/saldo-pertoko',
        operationId: 'getTransaksiSaldoPerToko',
        summary: 'Get current balance per store',
        description: 'Retrieves the current balance (saldo) of a specific store (toko). Requires the view-transaksis permission.',
        tags: ['Transaksi'],
        security: [['bearerAuth' => []]],
       
        responses: [
            new OA\Response(
                response: 200,
                description: 'Current saldo retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'current_saldo', type: 'number', example: 15000000)
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - missing permission view-transaksis',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The selected toko id is invalid.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'toko_id',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The selected toko id is invalid.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function getSaldoPerToko()
    {
        $saldoPerToko = [];
        $tokos = Toko::with('users')->get();
        foreach ($tokos as $toko) {
            $saldoPerToko[$toko->id] = [
                'current_saldo' => $toko->currentSaldo(),
                'initial_toko' => $toko->initial,
                'admin' => $toko->users->pluck('name')->join(', '),
                'pembelian_hari_ini' => $toko->pembelians()
                    ->whereDate('created_at', now())
                    ->get()
                    ->sum(fn($pembelian) => $pembelian->totalHarga()),
            ];
        }

        return $this->apiResponseOk(
            data: $saldoPerToko ?? [],
            
            message: 'Saldo per toko retrieved successfully.'
        );
    }


    #[OA\Get(
        path: '/transaksis/{transaksi}',
        operationId: 'getTransaksiDetail',
        summary: 'Get transaction detail',
        description: 'Retrieves a single transaction by its ID. Requires the show-transaksis permission.',
        tags: ['Transaksi'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'transaksi',
                description: 'ID of the transaction',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Transaksi retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Transaksi retrieved successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'toko_id', type: 'integer', example: 1),
                                new OA\Property(property: 'tipe', type: 'string', example: 'IN'),
                                new OA\Property(property: 'nominal', type: 'number', example: 500000),
                                new OA\Property(property: 'keterangan', type: 'string', example: 'Penjualan emas 1 gram'),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z')
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - missing permission show-transaksis',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Transaksi not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Transaksi] 1')
                    ]
                )
            )
        ]
    )]
    public function show(Transaksi $transaksi)
    {
        $data = $transaksi;
        return $this->apiResponseOk(
            data: $data->transformed(),
            message: 'Transaksi retrieved successfully.'
        );
    }

    #[OA\Post(
        path: '/transaksis',
        operationId: 'createTransaksi',
        summary: 'Create transaction',
        description: 'Creates a new transaction. Requires the create-transaksis permission.',
        tags: ['Transaksi'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['toko_id', 'transaksi_kategori_id', 'type', 'nominal'],
                properties: [
                    new OA\Property(property: 'toko_id', type: 'integer', example: 1),
                    new OA\Property(property: 'transaksi_kategori_id', type: 'integer', example: 1),
                    new OA\Property(property: 'transaksi_tipe_id', type: 'integer', example: 1),
                    new OA\Property(property: 'nominal', type: 'number', example: 500000),
                    new OA\Property(property: 'keterangan', type: 'string', nullable: true, example: 'Penjualan emas 1 gram')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Transaksi created successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Transaksi created successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'toko_id', type: 'integer', example: 1),
                                new OA\Property(property: 'transaksi_kategori_id', type: 'integer', example: 1),
                                new OA\Property(property: 'transaksi_tipe_id', type: 'integer', example: 1),
                                new OA\Property(property: 'tanggal', type: 'string', example: '2024-06-28'),
                                new OA\Property(property: 'nominal', type: 'number', example: 500000),
                                new OA\Property(property: 'keterangan', type: 'string', example: 'Penjualan emas 1 gram'),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z')
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - missing permission create-transaksis',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The nominal field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'nominal',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The nominal field is required.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function storePembelian(Request $request)
    {
        $user = $request->user();
        $request->merge(['toko_id' => $user->tokos->first()->id]);

        $tanggal = now();
        $request->merge(['tanggal' => $tanggal]);



        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        //validasi tambahan
        $choosenTransaksiKategori = TransaksiKategori::find($validatedData['transaksi_kategori_id']);
        $choosenTransaksiTipe = TransaksiTipe::find($validatedData['transaksi_tipe_id']);
        if ($choosenTransaksiKategori->type !== $choosenTransaksiTipe->name) {
            return $this->apiResponseError(
                message: 'Type Transaksi Harus mengikuti kategori yang dipilih',
                status: 422
            );
        }
        //jika type transaksi adalah OUT, pastikan nominal tidak melebihi saldo saat ini
        if ($choosenTransaksiTipe->name === 'OUT') {
            $currentSaldo = (new Transaksi())->currentSaldo($validatedData['toko_id']);
            if ($validatedData['nominal'] > $currentSaldo) {
                return $this->apiResponseError(
                    message: 'Nominal transaksi melebihi saldo yang tersedia.',
                    status: 422
                );
            }
        }


        $transaksi = Transaksi::create($validatedData);

        return $this->apiResponseOk(
            data: $transaksi->transformed(),
            message: 'Transaksi created successfully.'
        );
    }
    public function storeInternal(Request $request)
    {


        $tanggal = now();
        $request->merge(['tanggal' => $tanggal]);

        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        //validasi tambahan
        $choosenTransaksiKategori = TransaksiKategori::find($validatedData['transaksi_kategori_id']);
        $choosenTransaksiTipe = TransaksiTipe::find($validatedData['transaksi_tipe_id']);
        if ($choosenTransaksiKategori->type !== $choosenTransaksiTipe->name) {
            return $this->apiResponseError(
                message: 'Type Transaksi Harus mengikuti kategori yang dipilih',
                status: 422
            );
        }
        //jika type transaksi adalah OUT, pastikan nominal tidak melebihi saldo saat ini
        if ($choosenTransaksiTipe->name === 'OUT') {
            $currentSaldo = (new Transaksi())->currentSaldo($validatedData['toko_id']);
            if ($validatedData['nominal'] > $currentSaldo) {
                return $this->apiResponseError(
                    message: 'Nominal transaksi melebihi saldo yang tersedia.',
                    status: 422
                );
            }
        }


        $transaksi = Transaksi::create($validatedData);

        return $this->apiResponseOk(
            data: $transaksi->transformed(),
            message: 'Transaksi created successfully.'
        );
    }

    #[OA\Put(
        path: '/transaksis/{transaksi}',
        operationId: 'updateTransaksi',
        summary: 'Update transaction',
        description: 'Updates an existing transaction. Requires the edit-transaksis permission.',
        tags: ['Transaksi'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'transaksi',
                description: 'ID of the transaction',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['toko_id', 'transaksi_kategori_id', 'type', 'tanggal', 'nominal'],
                properties: [
                    new OA\Property(property: 'toko_id', type: 'integer', example: 1),
                    new OA\Property(property: 'transaksi_kategori_id', type: 'integer', example: 1),
                    new OA\Property(property: 'type', type: 'string', example: 'keluar'),
                    new OA\Property(property: 'tanggal', type: 'string', example: '2024-06-28'),
                    new OA\Property(property: 'nominal', type: 'number', example: 750000),
                    new OA\Property(property: 'keterangan', type: 'string', nullable: true, example: 'Pembelian emas 1 gram')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Transaksi updated successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Transaksi updated successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'toko_id', type: 'integer', example: 1),
                                new OA\Property(property: 'transaksi_kategori_id', type: 'integer', example: 1),
                                new OA\Property(property: 'type', type: 'string', example: 'keluar'),
                                new OA\Property(property: 'tanggal', type: 'string', example: '2024-06-28'),
                                new OA\Property(property: 'nominal', type: 'number', example: 750000),
                                new OA\Property(property: 'keterangan', type: 'string', example: 'Pembelian emas 1 gram'),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-02T00:00:00.000000Z')
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - missing permission edit-transaksis',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Transaksi not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Transaksi] 1')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The nominal field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'nominal',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The nominal field is required.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function update(Request $request, Transaksi $transaksi)
    {
        
        $tanggal = now();
        $request->merge(['tanggal' => $tanggal]);

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),
            'type' => ['nullable', 'string']
        ]);

        //validasi tambahan
        $choosenTransaksiKategori = TransaksiKategori::find($validatedData['transaksi_kategori_id']);
        $choosenTransaksiTipe = TransaksiTipe::find($validatedData['transaksi_tipe_id']);
        if ($choosenTransaksiKategori->type !== $choosenTransaksiTipe->name) {
            return $this->apiResponseError(
                message: 'Type Transaksi Harus mengikuti kategori yang dipilih',
                status: 422
            );
        }

        $transaksi->update($validatedData);

        return $this->apiResponseOk(
            data: $transaksi->transformed(),
            message: 'Transaksi updated successfully.'
        );
    }

    #[OA\Delete(
        path: '/transaksis/{transaksi}',
        operationId: 'deleteTransaksi',
        summary: 'Delete transaction',
        description: 'Deletes a transaction. Requires the delete-transaksis permission.',
        tags: ['Transaksi'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'transaksi',
                description: 'ID of the transaction',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Transaksi deleted successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Transaksi deleted successfully.')
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - missing permission delete-transaksis',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Transaksi not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Transaksi] 1')
                    ]
                )
            )
        ]
    )]
    public function destroy(Transaksi $transaksi)
    {
        $transaksi->delete();
        return $this->apiResponseOk(
            data: null,
            message: 'Transaksi deleted successfully.'
        );
    }
}
