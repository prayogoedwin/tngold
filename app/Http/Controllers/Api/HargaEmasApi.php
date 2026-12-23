<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HargaEmas\HargaEmas;
use App\Models\HargaEmas\HargaEmasEmasAsal;
use App\Models\HargaEmas\HargaEmasKadar;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class HargaEmasApi extends Controller
{
    protected HargaEmas $model;

    public function __construct()
    {
        $this->model = new HargaEmas();
    }

    #[OA\Get(
        path: '/harga-emas',
        operationId: 'getHargaEmasList',
        summary: 'Get list of gold prices',
        description: 'Retrieves all gold price data. Requires the view-harga-emas permission.',
        tags: ['Harga Emas'],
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
                name: 'kategori',
                description: 'Filter by kategori',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Harga Emas retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Harga Emas retrieved successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'nama_produk', type: 'string', example: 'Emas Batangan 1 gram'),
                                    new OA\Property(property: 'harga_beli', type: 'number', example: 1250000),
                                    new OA\Property(property: 'harga_jual', type: 'number', example: 1350000),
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
                description: 'Forbidden - missing permission view-harga-emas',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            )
        ]
    )]
    public function index(Request $request)
    {
        $per_page = $request->integer('per_page', 10);
        $page = $request->integer('page', 1);
        $searchQuery = $request->string('search');
        $kategori = $request->integer('kategori');


        // hanya harga toko user (aplikasi android) / ?toko_id= untuk user internal
        $hargaEmas = HargaEmas::query()
            ->with('toko')
            ->forToko($this->tokoIdRequest($request));

        if ($kategori) {
            $hargaEmas->where('emas_asal_id', $kategori);
        }


        if ($searchQuery) {
            $hargaEmas->where(function ($query) use ($searchQuery) {
                $query->where('name', 'like', "%{$searchQuery}%")
                    ->orWhere('sumber', 'like', "%{$searchQuery}%")
                    ->orWhere('keterangan', 'like', "%{$searchQuery}%")
                    ->orWhereHas('emasAsal', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%");
                    })
                    ->orWhereHas('kadar', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%");
                    });
            });
        }
        $hargaEmas = $hargaEmas->paginate($per_page, ['*'], 'page', $page);


        $data = $hargaEmas->getCollection()
            ->map(
                fn(HargaEmas $h) =>
                $h->transformed()
            );

        $output = $hargaEmas->toArray();
        $output['data'] = $data;

        return $this->apiResponseOk(
            data: $output,
            message: 'Harga Emas retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/harga-emas/cek-harga',
        operationId: 'cekHargaEmas',
        summary: 'Get gold price detail',
        description: 'Retrieves a single gold price along with its latest 20 price history records. Requires the show-harga-emas permission.',
        tags: ['Harga Emas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'emas_asal_id',
                description: 'ID emas asal menurut master',
                in: 'query',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'kadar_id',
                description: 'ID kadar menurut master',
                in: 'query',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'berat',
                description: 'Berat emas',
                in: 'query',
                required: true,
                schema: new OA\Schema(type: 'number', example: 1.5)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Harga Emas detail retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'nama_produk', type: 'string', example: 'Emas Batangan 1 gram'),
                                new OA\Property(property: 'harga_beli', type: 'number', example: 1250000),
                                new OA\Property(property: 'harga_jual', type: 'number', example: 1350000),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z')
                            ]
                        ),
                        new OA\Property(
                            property: 'hargaHistoryData',
                            type: 'array',
                            description: 'Latest 20 price history records',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 100),
                                    new OA\Property(property: 'harga_emas_id', type: 'integer', example: 1),
                                    new OA\Property(property: 'harga_beli', type: 'number', example: 1240000),
                                    new OA\Property(property: 'harga_jual', type: 'number', example: 1340000),
                                    new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-06-30T00:00:00.000000Z')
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
                description: 'Forbidden - missing permission show-harga-emas',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Harga Emas not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\HargaEmas] 1')
                    ]
                )
            )
        ]
    )]
    public function cekHarga(Request $request)
    {
        // berat dalam gram, boleh desimal ("0,5" / 0.5)
        $request->merge(['berat' => \App\Services\PembelianCalculator::normalizeBerat($request->input('berat'))]);

        $validatedData = $request->validate([
            'emas_asal_id' => ['required', 'string'],
            'kadar_id' => ['required', 'integer'],
            'berat' => ['required', 'numeric', 'gt:0'],
        ]);


        $tokoId = $this->tokoIdRequest($request);
        if (!$tokoId) {
            return $this->apiResponseError(
                message: 'toko_id wajib diisi untuk user yang tidak terikat toko.',
                status: 422
            );
        }

        $hargaEmas = HargaEmas::where('toko_id', $tokoId)
            ->where('emas_asal_id', $validatedData['emas_asal_id'])
            ->where('kadar_id', $validatedData['kadar_id'])
            ->first();

        if (!$hargaEmas) {
            return $this->apiResponseError(
                message: 'Harga Emas not found.',
                status: 404
            );
        }

        $berat = (float) $validatedData['berat'];
        $totalHarga = \App\Services\PembelianCalculator::hitungTotal((float) $hargaEmas->harga_beli, $berat);


        return $this->apiResponseOk(
            data: [
                'data' => $hargaEmas->transformed(),
                'total_harga' => $totalHarga,
                'berat' => $berat,
                'waktu_cek' => now()
            ],
            message: 'Harga Emas retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/harga-emas/{hargaEmas}',
        operationId: 'getHargaEmasDetail',
        summary: 'Get gold price detail',
        description: 'Retrieves a single gold price along with its latest 20 price history records. Requires the show-harga-emas permission.',
        tags: ['Harga Emas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'hargaEmas',
                description: 'ID of the gold price',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Harga Emas detail retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'nama_produk', type: 'string', example: 'Emas Batangan 1 gram'),
                                new OA\Property(property: 'harga_beli', type: 'number', example: 1250000),
                                new OA\Property(property: 'harga_jual', type: 'number', example: 1350000),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z')
                            ]
                        ),
                        new OA\Property(
                            property: 'hargaHistoryData',
                            type: 'array',
                            description: 'Latest 20 price history records',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 100),
                                    new OA\Property(property: 'harga_emas_id', type: 'integer', example: 1),
                                    new OA\Property(property: 'harga_beli', type: 'number', example: 1240000),
                                    new OA\Property(property: 'harga_jual', type: 'number', example: 1340000),
                                    new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-06-30T00:00:00.000000Z')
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
                description: 'Forbidden - missing permission show-harga-emas',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Harga Emas not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\HargaEmas] 1')
                    ]
                )
            )
        ]
    )]
    public function show(Request $request, HargaEmas $hargaEmas)
    {
        $this->pastikanAkses($request, $hargaEmas);

        $structure = $hargaEmas->structure();
        $data = $hargaEmas;

        $hargaHistoryData = $data->hargaEmasHistories()->limit(20)->get();

        return $this->apiResponseOk(
            data: [
                'data' => $data->transformed(),
                'hargaHistoryData' => $hargaHistoryData->map->transformed(),
            ],
            message: 'Harga Emas retrieved successfully.'
        );
    }



    #[OA\Post(
        path: '/harga-emas',
        operationId: 'createHargaEmas',
        summary: 'Create gold price',
        description: 'Creates a new gold price record. Requires the create-harga-emas permission.',
        tags: ['Harga Emas'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['emas_asal', 'kadar_id', 'satuan', 'jumlah', 'harga_beli'],
                properties: [
                    new OA\Property(property: 'emas_asal', type: 'string', example: 'Perhiasan'),
                    new OA\Property(property: 'kadar', type: 'string', example: '18K'),
                    new OA\Property(property: 'satuan', type: 'string', example: 'gram'),
                    new OA\Property(property: 'jumlah', type: 'number', example: 1),
                    new OA\Property(property: 'harga_beli', type: 'number', example: 1250000)
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Harga Emas created successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Harga Emas created successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'emas_asal_id', type: 'integer', example: 1),
                                new OA\Property(property: 'kadar_id', type: 'integer', example: 1),
                                new OA\Property(property: 'satuan', type: 'string', example: 'gram'),
                                new OA\Property(property: 'jumlah', type: 'number', example: 1),
                                new OA\Property(property: 'harga_beli', type: 'number', example: 1250000),
                                new OA\Property(property: 'toko_id', type: 'number', example: 1),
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
                description: 'Forbidden - missing permission create-harga-emas',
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
                        new OA\Property(property: 'message', type: 'string', example: 'The nama produk field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'nama_produk',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The nama produk field is required.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'nullable|string|max:255',
            'emas_asal' => 'required|string',
            'kadar' => 'required|string',
            'satuan' => 'required|string',
            'jumlah' => 'required|numeric',
            'harga_beli' => 'required|numeric',
            'toko_id' => 'nullable|integer|exists:tokos,id',
        ]);

        // user terikat toko selalu tokonya sendiri; user internal wajib kirim toko_id
        $validatedData['toko_id'] = $this->tokoIdRequest($request);
        if (!$validatedData['toko_id']) {
            throw ValidationException::withMessages(['toko_id' => 'toko_id wajib diisi.']);
        }

        $emasAsal = HargaEmasEmasAsal::where('name', $validatedData['emas_asal'])->first();
        //jika belum ada maka buat
        if (!$emasAsal) {
            $emasAsal = HargaEmasEmasAsal::create([
                'name' => $validatedData['emas_asal']
            ]);
        }

        $kadar = HargaEmasKadar::where('name', $validatedData['kadar'])->first();
        //jika belum ada maka buat
        if (!$kadar) {
            $kadar = HargaEmasKadar::create([
                'name' => $validatedData['kadar']
            ]);
        }

        $validatedData['emas_asal_id'] = $emasAsal->id;
        $validatedData['kadar_id'] = $kadar->id;
        unset($validatedData['emas_asal']);
        unset($validatedData['kadar']);

        HargaEmas::assertUnik($validatedData);

        $hargaEmas = HargaEmas::create($validatedData);

        return $this->apiResponseOk(
            data: $hargaEmas->transformed(),
            message: 'Harga Emas created successfully.'
        );
    }

    #[OA\Put(
        path: '/harga-emas/{hargaEmas}',
        operationId: 'updateHargaEmas',
        summary: 'Update gold price',
        description: 'Updates an existing gold price record. Requires the edit-harga-emas permission.',
        tags: ['Harga Emas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'hargaEmas',
                description: 'ID of the gold price',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['emas_asal', 'kadar', 'satuan', 'jumlah', 'harga_beli'],
                properties: [
                    new OA\Property(property: 'emas_asal', type: 'string', example: 'Emas Murni'),
                    new OA\Property(property: 'kadar', type: 'string', example: '24K'),
                    new OA\Property(property: 'satuan', type: 'string', example: 'gram'),
                    new OA\Property(property: 'jumlah', type: 'number', example: 1),
                    new OA\Property(property: 'toko_id', type: 'number', example: 1),
                    new OA\Property(property: 'harga_beli', type: 'number', example: 1260000)
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Harga Emas updated successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Harga Emas updated successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'emas_asal_id', type: 'integer', example: 1),
                                new OA\Property(property: 'kadar_id', type: 'integer', example: 1),
                                new OA\Property(property: 'satuan', type: 'string', example: 'gram'),
                                new OA\Property(property: 'jumlah', type: 'number', example: 1),
                                new OA\Property(property: 'sumber', type: 'string', example: 'Official'),
                                new OA\Property(property: 'harga_beli', type: 'number', example: 1260000),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-02T00:00:00.000000Z'),
                                new OA\Property(property: 'created_by', type: 'string', example: 'Rina'),
                                new OA\Property(property: 'updated_by', type: 'string', example: 'Rina')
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
                description: 'Forbidden - missing permission edit-harga-emas',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Harga Emas not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\HargaEmas] 1')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The harga beli field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'harga_beli',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The harga beli field is required.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function update(Request $request, HargaEmas $hargaEmas)
    {
        $this->pastikanAkses($request, $hargaEmas);

        $validatedData = $request->validate([
            'name' => 'nullable|string|max:255',
            'emas_asal' => 'required|string',
            'kadar' => 'required|string',
            'satuan' => 'required|string',
            'jumlah' => 'required|numeric',
            'harga_beli' => 'required|numeric'
        ]);

        $emasAsal = HargaEmasEmasAsal::where('name', $validatedData['emas_asal'])->first();
        //jika belum ada maka buat
        if (!$emasAsal) {
            $emasAsal = HargaEmasEmasAsal::create([
                'name' => $validatedData['emas_asal']
            ]);
        }

        $kadar = HargaEmasKadar::where('name', $validatedData['kadar'])->first();
        //jika belum ada maka buat
        if (!$kadar) {
            $kadar = HargaEmasKadar::create([
                'name' => $validatedData['kadar']
            ]);
        }

        $validatedData['emas_asal_id'] = $emasAsal->id;
        $validatedData['kadar_id'] = $kadar->id;
        unset($validatedData['emas_asal']);
        unset($validatedData['kadar']);

        // toko tidak berubah, kecuali user internal (tanpa toko) mengirim toko_id
        $validatedData['toko_id'] = $request->user()?->tokos()->value('tokos.id')
            ? $hargaEmas->toko_id
            : ($request->integer('toko_id') ?: $hargaEmas->toko_id);

        HargaEmas::assertUnik($validatedData, $hargaEmas->id);

        $hargaEmas->update($validatedData);

        return $this->apiResponseOk(
            data: $hargaEmas->transformed(),
            message: 'Harga Emas updated successfully.'
        );
    }

    #[OA\Delete(
        path: '/harga-emas/{hargaEmas}',
        operationId: 'deleteHargaEmas',
        summary: 'Delete gold price',
        description: 'Deletes a gold price record. Requires the delete-harga-emas permission.',
        tags: ['Harga Emas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'hargaEmas',
                description: 'ID of the gold price',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Harga Emas deleted successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Harga Emas deleted successfully.')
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
                description: 'Forbidden - missing permission delete-harga-emas',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Harga Emas not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\HargaEmas] 1')
                    ]
                )
            )
        ]
    )]
    public function destroy(Request $request, HargaEmas $hargaEmas)
    {
        $this->pastikanAkses($request, $hargaEmas);

        $hargaEmas->delete();
        return $this->apiResponseOk(
            data: null,
            message: 'Harga Emas deleted successfully.'
        );
    }

    /**
     * Toko untuk request ini. User yang terikat toko (aplikasi android / admin toko) selalu
     * memakai tokonya sendiri; user tanpa toko (internal / super admin) boleh mengirim toko_id.
     */
    private function tokoIdRequest(Request $request): ?int
    {
        $userTokoId = $request->user()?->tokos()->value('tokos.id');

        if ($userTokoId) {
            return (int) $userTokoId;
        }

        return $request->filled('toko_id') ? $request->integer('toko_id') : null;
    }

    /**
     * User yang terikat toko hanya boleh mengakses harga emas tokonya sendiri.
     */
    private function pastikanAkses(Request $request, HargaEmas $hargaEmas): void
    {
        $userTokoId = $request->user()?->tokos()->value('tokos.id');

        abort_if($userTokoId && (int) $userTokoId !== $hargaEmas->toko_id, 404, 'Harga Emas not found.');
    }
}
