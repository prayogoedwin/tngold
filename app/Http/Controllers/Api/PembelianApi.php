<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HargaEmas\HargaEmas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Pembelian\Pembelian;
use App\Models\Transaksi\Transaksi;
use OpenApi\Attributes as OA;

class PembelianApi extends Controller
{
    protected Pembelian $model;

    public function __construct()
    {
        $this->model = new Pembelian();
    }

    #[OA\Get(
        path: '/pembelians',
        operationId: 'getPembelianList',
        summary: 'Get list of purchases',
        description: 'Retrieves all purchase records. Requires the view-pembelians permission.',
        tags: ['Pembelian'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                description: 'Number of items per page',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 10)
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                description: 'Page number',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
            new OA\Parameter(
                name: 'search',
                description: 'Search query',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', example: '')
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
                description: 'Pembelian retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Pembelian retrieved successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'no_invoice', type: 'string', example: 'INV-PB-0001'),
                                    new OA\Property(property: 'status', type: 'string', example: 'draft/cancelled/completed'),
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
                description: 'Forbidden - missing permission view-pembelians',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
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


        $user = $request->user();
        $toko_id = $user->tokos->first()->id;

        $pembelians = Pembelian::whereHas('toko', function ($query) use ($toko_id) {
            $query->where('id', $toko_id);
        });

        if ($searchQuery != '') {
            $pembelians->where(function ($query) use ($searchQuery) {
                $query->where('no_invoice', 'like', "%{$searchQuery}%")
                    ->orWhere('nama_pembeli', 'like', "%{$searchQuery}%")
                    ->orWhere('no_hp_pembeli', 'like', "%{$searchQuery}%")
                    ->orWhere('keterangan', 'like', "%{$searchQuery}%")
                    ->orWhere('tanggal', 'like', "%{$searchQuery}%")
                    ->orWhere('status', 'like', "%{$searchQuery}%");
            });
        }

        $pembelians = $pembelians->orderBy('id', 'desc');

        $pembelians = $pembelians->paginate($per_page, ['*'], 'page', $page);

        $data = $pembelians->getCollection()
            ->map(
                fn(Pembelian $pembelian) =>
                $pembelian->transformed()
            );

        $output = $pembelians->toArray();
        $output['data'] = $data;

        return $this->apiResponseOk(
            data: $output,
            message: 'Pembelian retrieved successfully.'
        );
    }
    public function indexInternal(Request $request)
    {
        $per_page = $request->integer('per_page', 10);
        $page = $request->integer('page', 1);
        $searchQuery = $request->string('search');

        $pembelians = Pembelian::query();

        if ($request->filled('toko_id')) {
            $toko_id = $request->integer('toko_id');
            $pembelians->whereHas('toko', function ($query) use ($toko_id) {
                $query->where('id', $toko_id);
            });
        }

        if ($searchQuery != '') {
            $pembelians->where(function ($query) use ($searchQuery) {
                $query->where('no_invoice', 'like', "%{$searchQuery}%")
                    ->orWhere('nama_pembeli', 'like', "%{$searchQuery}%")
                    ->orWhere('no_hp_pembeli', 'like', "%{$searchQuery}%")
                    ->orWhere('keterangan', 'like', "%{$searchQuery}%")
                    ->orWhere('tanggal', 'like', "%{$searchQuery}%")
                    ->orWhere('status', 'like', "%{$searchQuery}%");
            });
        }

        $pembelians = $pembelians->orderBy('id', 'desc');

        $pembelians = $pembelians->paginate($per_page, ['*'], 'page', $page);

        $data = $pembelians->getCollection()
            ->map(
                fn(Pembelian $pembelian) =>
                $pembelian->transformed()
            );

        $output = $pembelians->toArray();
        $output['data'] = $data;

        return $this->apiResponseOk(
            data: $output,
            message: 'Pembelian retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/pembelians/total-nominal',
        operationId: 'getTotalNominalPembelian',
        summary: 'Get total nominal pembelian',
        description: 'Retrieves the total nominal of pembelian for a specific store. Requires the view-transaksis permission.',
        tags: ['Pembelian'],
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
                description: 'Total nominal pembelian retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'total_nominal_pembelian', type: 'number', example: 15000000)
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
    public function getNominalTotalPembelianPembelian(Request $request)
    {
        $user = $request->user();
        $request->merge(['toko_id' => $user->tokos->first()->id]);

        $request->validate([
            'toko_id' => 'required|integer|exists:tokos,id'
        ]);

        $pembelians = Pembelian::whereHas('toko', fn($query) => $query->where('id', $request->toko_id))->get();

        $totalNominal = 0;
        $totalBerat = 0;
        foreach ($pembelians as $pembelian) {
            $totalNominal += $pembelian->totalHarga();
            $totalBerat += $pembelian->totalBerat();
        }

        $totalCount = $pembelians->count();



        return $this->apiResponseOk(
            data: ['total_nominal_pembelian' => $totalNominal, 'total_count' => $totalCount, 'total_berat' => $totalBerat],
            message: 'Total nominal pembelian retrieved successfully.'
        );
    }

    public function getNominalTotalPembelianInternal(Request $request)
    {
        $validated = $request->validate([
            'toko_id' => ['nullable', 'integer', 'exists:tokos,id'],
        ]);

        $toko_id = $validated['toko_id'] ?? null;

        // Query dasar dengan optional filter toko_id
        $query = Pembelian::query()
            ->when($toko_id, function ($query) use ($toko_id) {
                $query->whereHas('toko', fn($q) => $q->where('id', $toko_id));
            });

        $pembelians = (clone $query)->get();

        $totalNominal = $pembelians->sum(
            fn(Pembelian $pembelian) => $pembelian->totalHarga()
        );

        $totalCount = $pembelians->count();

        $totalBerat = $pembelians->sum(
            fn(Pembelian $pembelian) => $pembelian->totalBerat()
        );



        return $this->apiResponseOk(
            data: [
                'total_nominal_pembelian' => $totalNominal,
                'total_count' => $totalCount,
                'total_berat' => $totalBerat,

            ],
            message: 'Total nominal pembelian retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/pembelians/statistik-hari-ini',
        operationId: 'getStatistikPembelianHariIni',
        summary: 'Get statistik pembelian hari ini',
        description: 'Retrieves statistik pembelian for today including total nominal, total count, and total berat for a specific store. Requires the view-transaksis permission.',
        tags: ['Pembelian'],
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
                description: 'Total nominal pembelian retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'total_nominal_pembelian', type: 'number', example: 15000000),
                        new OA\Property(property: 'total_count', type: 'number', example: 10),
                        new OA\Property(property: 'total_berat', type: 'number', example: 25)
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
    public function getStatistikHariIni(Request $request)
    {
        $validated = $request->validate([
            'toko_id' => ['nullable', 'integer', 'exists:tokos,id'],
        ]);

        $toko_id = $validated['toko_id'] ?? null;

        // Query dasar dengan optional filter toko_id
        $query = Pembelian::query()
            ->when($toko_id, function ($query) use ($toko_id) {
                $query->whereHas('toko', fn($q) => $q->where('id', $toko_id));
            });

        // dd($query->get());

        // Pembelian hari ini
        $pembelianHariIni = (clone $query)
            ->whereDate('created_at', now()->toDateString())
            ->get();

        $pembelian_hari_ini = [
            'total_count' => $pembelianHariIni->count(),
            'total_nominal' => $pembelianHariIni->sum(
                fn(Pembelian $pembelian) => $pembelian->totalHarga()
            ),
            'total_berat' => $pembelianHariIni->sum(
                fn(Pembelian $pembelian) => $pembelian->totalBerat()
            ),
        ];


        return $this->apiResponseOk(
            data: $pembelian_hari_ini,
            message: 'Total nominal pembelian retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/pembelians/statistik-7hari',
        operationId: 'getStatistikPembelian7Hari',
        summary: 'Get statistik pembelian 7 hari',
        description: 'Retrieves statistik pembelian for the last 7 days including total nominal, total count, and total berat for a specific store. Requires the view-transaksis permission.',
        tags: ['Pembelian'],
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
                description: 'Total nominal pembelian retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'total_nominal_pembelian', type: 'number', example: 15000000),
                        new OA\Property(property: 'total_count', type: 'number', example: 10),
                        new OA\Property(property: 'total_berat', type: 'number', example: 25)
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
    public function getStatistik7HariTerakhir(Request $request)
    {
        $validated = $request->validate([
            'toko_id' => ['nullable', 'integer', 'exists:tokos,id'],
        ]);

        $toko_id = $validated['toko_id'] ?? null;

        // Query dasar dengan optional filter toko_id
        $query = Pembelian::query()
            ->when($toko_id, function ($query) use ($toko_id) {
                $query->whereHas('toko', fn($q) => $q->where('id', $toko_id));
            });

        $pembelian7HariTerakhir = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();

            $pembelianHari = (clone $query)
                ->whereDate('created_at', $date)
                ->get();

            $pembelian7HariTerakhir[$date] = [
                'nama_hari' => now()->subDays($i)->locale('id')->isoFormat('dddd'),
                'total_nominal' => $pembelianHari->sum(
                    fn(Pembelian $pembelian) => $pembelian->totalHarga()
                ),
            ];
        }

        return $this->apiResponseOk(
            data: $pembelian7HariTerakhir,
            message: 'Total nominal pembelian 7 hari terakhir retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/pembelians/{pembelian}',
        operationId: 'getPembelianDetail',
        summary: 'Get purchase detail',
        description: 'Retrieves a single purchase along with its related transaction (if the purchase has been completed). Requires the show-pembelians permission.',
        tags: ['Pembelian'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'pembelian',
                description: 'ID of the purchase',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Pembelian retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Pembelian retrieved successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'no_invoice', type: 'string', example: 'INV-PB-0001'),
                                new OA\Property(property: 'status', type: 'string', example: 'completed'),
                                new OA\Property(
                                    property: 'details',
                                    type: 'array',
                                    items: new OA\Items(
                                        type: 'object',
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 1),
                                            new OA\Property(property: 'emas_asal', type: 'string', example: 'Perhiasan bekas'),
                                            new OA\Property(property: 'kadar', type: 'string', example: '24K'),
                                            new OA\Property(property: 'satuan', type: 'string', example: 'gram'),
                                            new OA\Property(property: 'jumlah', type: 'number', example: 10),
                                            new OA\Property(property: 'harga_per_satuan', type: 'number', example: 1250000),
                                            new OA\Property(property: 'total_harga', type: 'number', example: 12500000)
                                        ]
                                    )
                                ),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z')
                            ]
                        ),
                        new OA\Property(
                            property: 'transaksi',
                            type: 'object',
                            nullable: true,
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 5),
                                new OA\Property(property: 'type', type: 'string', example: 'OUT'),
                                new OA\Property(property: 'transaksi_kategori_id', type: 'integer', example: 4),
                                new OA\Property(property: 'tanggal', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'toko_id', type: 'integer', example: 1),
                                new OA\Property(property: 'nominal', type: 'number', example: 12500000),
                                new OA\Property(property: 'keterangan', type: 'string', example: 'Pembelian #INV-PB-0001')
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
                description: 'Forbidden - missing permission show-pembelians',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Pembelian not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Pembelian\\Pembelian] 1')
                    ]
                )
            )
        ]
    )]
    public function show(Pembelian $pembelian)
    {
        $transaksi = $pembelian->transaksiOne();

        $data = $pembelian->transformed();

        $data['details'] = $pembelian->details()->get()->map(function ($detail) {
            return $detail->transformed();
        });

        return $this->apiResponseOk(
            data: [
                'data' => $data,
                'transaksi' => $transaksi->transformed() ?? null,
            ],
            message: 'Pembelian retrieved successfully.'
        );
    }

    #[OA\Post(
        path: '/pembelians',
        operationId: 'createPembelian',
        summary: 'Create purchase',
        description: 'Creates a new purchase with its detail items and attaches it to a store. If the status is "completed", an outgoing transaction (type OUT) is automatically created. Requires the create-pembelians permission.',
        tags: ['Pembelian'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['toko_id', 'details'],
                properties: [
                    new OA\Property(property: 'nama_pembeli', type: 'string', example: 'John Doe'),
                    new OA\Property(property: 'no_hp_pembeli', type: 'string', example: '081234567890'),
                    new OA\Property(property: 'keterangan', type: 'string', example: 'Pembelian untuk keperluan toko'),
                    new OA\Property(
                        property: 'details',
                        type: 'array',
                        minItems: 1,
                        items: new OA\Items(
                            type: 'object',
                            required: ['emas_asal_id', 'kadar_id', 'berat'],
                            properties: [
                                new OA\Property(property: 'emas_asal_id', type: 'string', example: '1'),
                                new OA\Property(property: 'kadar_id', type: 'integer', example: 1),
                                new OA\Property(property: 'berat', type: 'number', example: 1),
                                new OA\Property(property: 'keterangan', type: 'string', example: 'Pembelian untuk keperluan toko')

                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Pembelian created successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Pembelian created successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'status', type: 'string', example: 'draft/cancelled/completed'),
                                new OA\Property(
                                    property: 'details',
                                    type: 'array',
                                    items: new OA\Items(
                                        type: 'object',
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 1),
                                            new OA\Property(property: 'emas_asal_id', type: 'integer', example: 1),
                                            new OA\Property(property: 'kadar_id', type: 'integer', example: 1),
                                            new OA\Property(property: 'berat', type: 'number', example: 10),
                                            new OA\Property(property: 'harga_per_satuan', type: 'number', example: 1250000),
                                            new OA\Property(property: 'total_harga', type: 'number', example: 12500000)
                                        ]
                                    )
                                ),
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
                description: 'Forbidden - missing permission create-pembelians',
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
                        new OA\Property(property: 'message', type: 'string', example: 'The details field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'details',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The details field is required.')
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
        // dd($request->all());


        $user = $request->user();
        $request->merge(['toko_id' => $user->tokos->first()->id]);

        $tanggal = now();
        $request->merge(['tanggal' => $tanggal]);

        $status = 'completed';
        $request->merge(['status' => $status]);


        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),

            'toko_id' => ['required', 'exists:tokos,id'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.emas_asal_id' => ['required', 'integer'],
            'details.*.kadar_id' => ['required', 'integer'],

            'details.*.berat' => ['required', 'numeric'],
            'details.*.keterangan' => ['nullable', 'string']
        ]);

        $selectedTokoId = $validatedData['toko_id'];

        //validasi dulu, barang yang dibeli tidak boleh melebihi saldo yang tersedia
        if (isset($validatedData['status']) && $validatedData['status'] === 'completed') {
            $totalHarga = collect($validatedData['details'])->sum('total_harga');
            $currentSaldo = (new Transaksi())->currentSaldo($selectedTokoId);
            if ($totalHarga > $currentSaldo) {
                return $this->apiResponseError(
                    message: 'Total harga pembelian melebihi saldo yang tersedia.',
                    status: 422
                );
            }
        }

        //fill jumlah dan satuan ambil dari harga emas
        for ($i = 0; $i < count($validatedData['details']); $i++) {
            $hargaEmas = HargaEmas::where('emas_asal_id', $validatedData['details'][$i]['emas_asal_id'])
                ->where('kadar_id', $validatedData['details'][$i]['kadar_id'])
                ->first();

            // dd($hargaEmas);

            if ($hargaEmas) {
                $validatedData['details'][$i]['jumlah'] = $hargaEmas->jumlah;
                $validatedData['details'][$i]['satuan'] = $hargaEmas->satuan;
                $validatedData['details'][$i]['harga_per_satuan'] = $hargaEmas->harga_beli;
                $validatedData['details'][$i]['total_harga'] = $hargaEmas->harga_beli * $validatedData['details'][$i]['berat'];
            }
        }
        // dd($validatedData);

        $pembelian = DB::transaction(function () use ($validatedData, $selectedTokoId) {

            // Simpan data pembelian
            $pembelian = Pembelian::create(
                collect($validatedData)->except('details')->toArray()
            );

            // Simpan semua detail pembelian
            $pembelian->details()->createMany(
                $validatedData['details']
            );

            $pembelian->toko()->attach($selectedTokoId);

            //jika status pembelian adalah 'completed', buat transaksi
            if (isset($validatedData['status']) && $validatedData['status'] === 'completed') {
                // Buat data transaksi terkait pembelian
                $transaksi = Transaksi::create([
                    'transaksi_tipe_id' => 2, // OUT
                    'transaksi_kategori_id' => 4, // Pembelian
                    'tanggal' => now(),
                    'toko_id' => $selectedTokoId,
                    'nominal' => $pembelian->totalHarga(),
                    'keterangan' => 'Pembelian #' . $pembelian->no_invoice,
                ]);

                $pembelian->transaksi()->attach($transaksi->id);
            }


            //buat aktivitas
            \App\Models\Aktivitas\Aktivitas::create([
                'user_id' => $pembelian->created_by,
                'toko_id' => $selectedTokoId,
                'tipe' => 'creating',
                'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Pembelian')->first()->id,
                'data_id' => $pembelian->id,
                'waktu' => now(),
                'judul' => $pembelian->createdBy->name . ' membuat pembelian ' . $pembelian->no_invoice,
                'keterangan' => $pembelian->toko->first()->name . ' . Rp' . number_format($pembelian->totalHarga(), 0, ',', '.')
            ]);

            return $pembelian;
        });

        return $this->apiResponseOk(
            data: $pembelian->transformed(),
            message: 'Pembelian created successfully.'
        );
    }
    public function storeInternal(Request $request)
    {
        $tanggal = now();
        $request->merge(['tanggal' => $tanggal]);

        $status = "completed";
        $request->merge(['status' => $status]);

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),

            'toko_id' => ['required', 'exists:tokos,id'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.emas_asal_id' => ['required', 'integer'],
            'details.*.kadar_id' => ['required', 'integer'],

            'details.*.berat' => ['required', 'numeric'],
            'details.*.keterangan' => ['nullable', 'string']
        ]);

        $selectedTokoId = $validatedData['toko_id'];

        //validasi dulu, barang yang dibeli tidak boleh melebihi saldo yang tersedia
        if (isset($validatedData['status']) && $validatedData['status'] === 'completed') {
            $totalHarga = collect($validatedData['details'])->sum('total_harga');
            $currentSaldo = (new Transaksi())->currentSaldo($selectedTokoId);
            if ($totalHarga > $currentSaldo) {
                return $this->apiResponseError(
                    message: 'Total harga pembelian melebihi saldo yang tersedia.',
                    status: 422
                );
            }
        }

        //fill jumlah dan satuan ambil dari harga emas
        for ($i = 0; $i < count($validatedData['details']); $i++) {
            $hargaEmas = HargaEmas::where('emas_asal_id', $validatedData['details'][$i]['emas_asal_id'])
                ->where('kadar_id', $validatedData['details'][$i]['kadar_id'])
                ->first();

            // dd($hargaEmas);

            if ($hargaEmas) {
                $validatedData['details'][$i]['jumlah'] = $hargaEmas->jumlah;
                $validatedData['details'][$i]['satuan'] = $hargaEmas->satuan;
                $validatedData['details'][$i]['harga_per_satuan'] = $hargaEmas->harga_beli;
                $validatedData['details'][$i]['total_harga'] = $hargaEmas->harga_beli * $validatedData['details'][$i]['berat'];
            }
        }
        // dd($validatedData);

        $pembelian = DB::transaction(function () use ($validatedData, $selectedTokoId) {

            // Simpan data pembelian
            $pembelian = Pembelian::create(
                collect($validatedData)->except('details')->toArray()
            );

            // Simpan semua detail pembelian
            $pembelian->details()->createMany(
                $validatedData['details']
            );

            $pembelian->toko()->attach($selectedTokoId);

            //jika status pembelian adalah 'completed', buat transaksi
            if (isset($validatedData['status']) && $validatedData['status'] === 'completed') {
                // Buat data transaksi terkait pembelian
                $transaksi = Transaksi::create([
                    'transaksi_tipe_id' => 2, // OUT
                    'transaksi_kategori_id' => 4, // 4 = Pembelian
                    'tanggal' => now(),
                    'toko_id' => $selectedTokoId,
                    'nominal' => $pembelian->totalHarga(),
                    'keterangan' => 'Pembelian #' . $pembelian->no_invoice,
                ]);

                $pembelian->transaksi()->attach($transaksi->id);
            }


            //buat aktivitas
            \App\Models\Aktivitas\Aktivitas::create([
                'user_id' => $pembelian->created_by,
                'toko_id' => $selectedTokoId,
                'tipe' => 'creating',
                'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Pembelian')->first()->id,
                'data_id' => $pembelian->id,
                'waktu' => now(),
                'judul' => $pembelian->createdBy->name . ' membuat pembelian ' . $pembelian->no_invoice,
                'keterangan' => $pembelian->toko->first()->name . ' . Rp' . number_format($pembelian->totalHarga(), 0, ',', '.')
            ]);

            return $pembelian;
        });

        return $this->apiResponseOk(
            data: $pembelian->transformed(),
            message: 'Pembelian created successfully.'
        );
    }

    #[OA\Put(
        path: '/pembelians/{pembelian}',
        operationId: 'updatePembelian',
        summary: 'Update purchase',
        description: 'Updates an existing purchase and replaces all of its detail items. If the status changes from non-completed to "completed", an outgoing transaction (type OUT) is automatically created. Requires the edit-pembelians permission.',
        tags: ['Pembelian'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'pembelian',
                description: 'ID of the purchase',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['toko_id', 'details'],
                properties: [
                    new OA\Property(property: 'nama_pembeli', type: 'string', example: 'John Doe'),
                    new OA\Property(property: 'no_hp_pembeli', type: 'string', example: '081234567890'),
                    new OA\Property(property: 'keterangan', type: 'string', example: 'Pembelian untuk keperluan toko'),
                    new OA\Property(
                        property: 'details',
                        type: 'array',
                        minItems: 1,
                        items: new OA\Items(
                            type: 'object',
                            required: ['emas_asal', 'kadar', 'satuan', 'jumlah', 'harga_per_satuan', 'total_harga'],
                            properties: [
                                new OA\Property(property: 'emas_asal', type: 'string', example: 'Perhiasan bekas'),
                                new OA\Property(property: 'kadar', type: 'string', example: '24K'),
                                new OA\Property(property: 'satuan', type: 'string', example: 'gram'),
                                new OA\Property(property: 'jumlah', type: 'number', example: 1),
                                new OA\Property(property: 'harga_per_satuan', type: 'number', example: 1250000),
                                new OA\Property(property: 'berat', type: 'number', example: 1),
                                new OA\Property(property: 'total_harga', type: 'number', example: 12500000),
                                new OA\Property(property: 'keterangan', type: 'string', example: 'Pembelian untuk keperluan toko')
                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Pembelian updated successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Pembelian updated successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'no_invoice', type: 'string', example: 'INV-PB-0001'),
                                new OA\Property(property: 'status', type: 'string', example: 'completed'),
                                new OA\Property(
                                    property: 'details',
                                    type: 'array',
                                    items: new OA\Items(
                                        type: 'object',
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 2),
                                            new OA\Property(property: 'emas_asal', type: 'string', example: 'Perhiasan bekas'),
                                            new OA\Property(property: 'kadar', type: 'string', example: '24K'),
                                            new OA\Property(property: 'satuan', type: 'string', example: 'gram'),
                                            new OA\Property(property: 'jumlah', type: 'number', example: 10),
                                            new OA\Property(property: 'harga_per_satuan', type: 'number', example: 1250000),
                                            new OA\Property(property: 'total_harga', type: 'number', example: 12500000)
                                        ]
                                    )
                                ),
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
                description: 'Forbidden - missing permission edit-pembelians',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Pembelian not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Pembelian\\Pembelian] 1')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The details field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'details',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The details field is required.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function updatePembelian(Request $request, Pembelian $pembelian)
    {
        $user = $request->user();
        $request->merge(['toko_id' => $user->tokos->first()->id]);

        $tanggal = now();
        $request->merge(['tanggal' => $tanggal]);

        $status = 'completed';
        $request->merge(['status' => $status]);

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),

            'toko_id' => ['required', 'exists:tokos,id'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.emas_asal_id' => ['required', 'integer'],
            'details.*.kadar_id' => ['required', 'integer'],

            'details.*.berat' => ['required', 'numeric'],
            'details.*.keterangan' => ['nullable', 'string']
        ]);

        //jika status pembelian sebelumnya bukan 'completed' dan status baru adalah 'completed', perlu buat transaksi
        $perlu_buat_transaksi = $pembelian->status !== 'completed' && isset($validatedData['status']) && $validatedData['status'] === 'completed';

        $selectedTokoId = $validatedData['toko_id'];

        if ($perlu_buat_transaksi) {
            $totalHarga = collect($validatedData['details'])->sum('total_harga');
            $currentSaldo = (new Transaksi())->currentSaldo($selectedTokoId);
            if ($totalHarga > $currentSaldo) {
                return $this->apiResponseError(
                    message: 'Total harga pembelian melebihi saldo yang tersedia.',
                    status: 422
                );
            }
        }

        //fill jumlah dan satuan ambil dari harga emas
        for ($i = 0; $i < count($validatedData['details']); $i++) {
            $hargaEmas = HargaEmas::where('emas_asal_id', $validatedData['details'][$i]['emas_asal_id'])
                ->where('kadar_id', $validatedData['details'][$i]['kadar_id'])
                ->first();

            // dd($hargaEmas);

            if ($hargaEmas) {
                $validatedData['details'][$i]['jumlah'] = $hargaEmas->jumlah;
                $validatedData['details'][$i]['satuan'] = $hargaEmas->satuan;
                $validatedData['details'][$i]['harga_per_satuan'] = $hargaEmas->harga_beli;
                $validatedData['details'][$i]['total_harga'] = $hargaEmas->harga_beli * $validatedData['details'][$i]['berat'];
            }
        }

        $pembelian = DB::transaction(function () use ($validatedData, $pembelian, $perlu_buat_transaksi, $selectedTokoId, $user) {

            // Simpan data pembelian
            $pembelian->update(
                collect($validatedData)->except('details')->toArray()
            );
            $pembelian = $pembelian->fresh();

            //hapus detail pembelian lama jika ada
            $pembelian->details()->delete();

            // Simpan semua detail pembelian
            $pembelian->details()->createMany(
                $validatedData['details']
            );

            //jika status pembelian adalah 'completed', buat transaksi
            if ($perlu_buat_transaksi) {
                // Buat data transaksi terkait pembelian
                $transaksi = Transaksi::create([
                    'type' => 'OUT',
                    'transaksi_kategori_id' => 4, // Ganti dengan ID kategori yang sesuai
                    'tanggal' => now(),
                    'toko_id' => $selectedTokoId,
                    'nominal' => $pembelian->totalHarga(),
                    'keterangan' => 'Pembelian #' . $pembelian->no_invoice,
                ]);
                $pembelian->transaksi()->attach($transaksi->id);
            }

            //buat aktivitas
            \App\Models\Aktivitas\Aktivitas::create([
                'user_id' => $user->id,
                'toko_id' => $selectedTokoId,
                'tipe' => 'editing',
                'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Pembelian')->first()->id,
                'data_id' => $pembelian->id,
                'waktu' => now(),
                'judul' => $user->name . ' mengedit pembelian ' . $pembelian->no_invoice,
                'keterangan' => $pembelian->toko->first()->name . ' . Rp' . number_format($pembelian->totalHarga(), 0, ',', '.')
            ]);

            return $pembelian;
        });

        return $this->apiResponseOk(
            data: $pembelian->transformed(),
            message: 'Pembelian updated successfully.'
        );
    }
    public function updateInternal(Request $request, Pembelian $pembelian)
    {



        $tanggal = now();
        $request->merge(['tanggal' => $tanggal]);

        $status = 'completed';
        $request->merge(['status' => $status]);

        $validatedData = $request->validate([
            ...$this->model->getValidationRules(),

            'toko_id' => ['required', 'exists:tokos,id'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.emas_asal_id' => ['required', 'integer'],
            'details.*.kadar_id' => ['required', 'integer'],

            'details.*.berat' => ['required', 'numeric'],
            'details.*.keterangan' => ['nullable', 'string']
        ]);

        //jika status pembelian sebelumnya bukan 'completed' dan status baru adalah 'completed', perlu buat transaksi
        $perlu_buat_transaksi = $pembelian->status !== 'completed' && isset($validatedData['status']) && $validatedData['status'] === 'completed';

        $selectedTokoId = $validatedData['toko_id'];

        if ($perlu_buat_transaksi) {
            $totalHarga = collect($validatedData['details'])->sum('total_harga');
            $currentSaldo = (new Transaksi())->currentSaldo($selectedTokoId);
            if ($totalHarga > $currentSaldo) {
                return $this->apiResponseError(
                    message: 'Total harga pembelian melebihi saldo yang tersedia.',
                    status: 422
                );
            }
        }

        //fill jumlah dan satuan ambil dari harga emas
        for ($i = 0; $i < count($validatedData['details']); $i++) {
            $hargaEmas = HargaEmas::where('emas_asal_id', $validatedData['details'][$i]['emas_asal_id'])
                ->where('kadar_id', $validatedData['details'][$i]['kadar_id'])
                ->first();

            // dd($hargaEmas);

            if ($hargaEmas) {
                $validatedData['details'][$i]['jumlah'] = $hargaEmas->jumlah;
                $validatedData['details'][$i]['satuan'] = $hargaEmas->satuan;
                $validatedData['details'][$i]['harga_per_satuan'] = $hargaEmas->harga_beli;
                $validatedData['details'][$i]['total_harga'] = $hargaEmas->harga_beli * $validatedData['details'][$i]['berat'];
            }
        }

        $pembelian = DB::transaction(function () use ($validatedData, $pembelian, $perlu_buat_transaksi, $selectedTokoId) {

            // Simpan data pembelian
            $pembelian->update(
                collect($validatedData)->except('details')->toArray()
            );
            $pembelian = $pembelian->fresh();

            //hapus detail pembelian lama jika ada
            $pembelian->details()->delete();

            // Simpan semua detail pembelian
            $pembelian->details()->createMany(
                $validatedData['details']
            );

            //jika status pembelian adalah 'completed', buat transaksi
            if ($perlu_buat_transaksi) {
                // Buat data transaksi terkait pembelian
                $transaksi = Transaksi::create([
                    'type' => 'OUT',
                    'transaksi_kategori_id' => 4, // Ganti dengan ID kategori yang sesuai
                    'tanggal' => now(),
                    'toko_id' => $selectedTokoId,
                    'nominal' => $pembelian->totalHarga(),
                    'keterangan' => 'Pembelian #' . $pembelian->no_invoice,
                ]);
                $pembelian->transaksi()->attach($transaksi->id);
            }


            //buat aktivitas
            $user = auth()->user();
            \App\Models\Aktivitas\Aktivitas::create([
                'user_id' => $pembelian->updated_by,
                'toko_id' => $selectedTokoId,
                'tipe' => 'editing',
                'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Pembelian')->first()->id,
                'data_id' => $pembelian->id,
                'waktu' => now(),
                'judul' => $user->name . ' mengedit pembelian ' . $pembelian->no_invoice,
                'keterangan' => $pembelian->toko->first()->name . ' . Rp' . number_format($pembelian->totalHarga(), 0, ',', '.')
            ]);
            return $pembelian;
        });

        return $this->apiResponseOk(
            data: $pembelian->transformed(),
            message: 'Pembelian updated successfully.'
        );
    }

    #[OA\Delete(
        path: '/pembelians/{pembelian}',
        operationId: 'deletePembelian',
        summary: 'Delete purchase',
        description: 'Deletes a purchase record. Requires the delete-pembelians permission.',
        tags: ['Pembelian'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'pembelian',
                description: 'ID of the purchase',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Pembelian deleted successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Pembelian deleted successfully.')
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
                description: 'Forbidden - missing permission delete-pembelians',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Pembelian not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Pembelian\\Pembelian] 1')
                    ]
                )
            )
        ]
    )]
    public function destroy(Request $request, Pembelian $pembelian)
    {
        $user = $request->user();

        //buat aktivitas
        \App\Models\Aktivitas\Aktivitas::create([
            'user_id' => $user->id,
            'toko_id' => $pembelian->toko->first()->id,
            'tipe' => 'deleting',
            'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Pembelian')->first()->id,
            'data_id' => $pembelian->id,
            'waktu' => now(),
            'judul' => $user->name . ' menghapus pembelian ' . $pembelian->no_invoice,
            'keterangan' => $pembelian->toko->first()->name . ' . Rp' . number_format($pembelian->totalHarga(), 0, ',', '.')
        ]);


        $pembelian->delete();
        return $this->apiResponseOk(
            data: null,
            message: 'Pembelian deleted successfully.'
        );
    }
}
