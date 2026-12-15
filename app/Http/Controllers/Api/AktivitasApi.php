<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Aktivitas\Aktivitas;

use OpenApi\Attributes as OA;


class AktivitasApi extends Controller
{
    protected Aktivitas $model;


    public function __construct()
    {
        $this->model = new Aktivitas();
    }


    #[OA\Get(
        path: '/aktivitas',
        operationId: 'getAktivitasList',
        summary: 'Get list of Aktivitas',
        description: 'Retrieves all Aktivitas. The response is a plain array without a message or data wrapper. Requires the view-aktivitas permission.',
        tags: ['Aktivitas'],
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
                name: 'user_id',
                description: 'Filter by user_id',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'aktivitas_table_id',
                description: 'Filter by aktivitas table ID',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Aktivitas retrieved successfully',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'name', type: 'string', example: 'Toko Emas Sejahtera'),
                            new OA\Property(property: 'code', type: 'string', nullable: true, example: 'TK-001'),
                            new OA\Property(property: 'address', type: 'string', nullable: true, example: 'Jl. Pemuda No. 10, Semarang'),
                            new OA\Property(property: 'phone', type: 'string', nullable: true, example: '081234567890')
                        ]
                    )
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
                description: 'Forbidden - missing permission view-aktivitas',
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

        //yang dari api hanya ambil aktivitas yang terkait dengan pembelian dan transaksi

        $query = Aktivitas::query()
            ->whereHas('aktivitasTable', function ($q) {
                $q->where('name', '=', 'Pembelian')
                    ->orWhere('name', '=', 'Transaksi');
            })
            ->orderBy('id', 'desc');

        if ($request->has('user_id') && $request->integer('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->has('aktivitas_table_id') && $request->integer('aktivitas_table_id')) {
            $query->where('aktivitas_table_id', $request->integer('aktivitas_table_id'));
        }

        $aktivitas = $query->paginate($per_page, ['*'], 'page', $page);

        $data = $aktivitas->getCollection()
            ->map(
                fn(Aktivitas $a) =>
                $a->transformed()
            );

        $output = $aktivitas->toArray();
        $output['data'] = $data;

        return $this->apiResponseOk(
            data: $output,
            message: 'Aktivitas retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/aktivitas/{aktivitas}',
        operationId: 'getAktivitasDetail',
        summary: 'Get aktivitas detail',
        description: 'Retrieves a single aktivitas by its ID. Requires the show-aktivitas permission.',
        tags: ['Aktivitas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'aktivitas',
                description: 'ID of the aktivitas',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Aktivitas retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'user_id', type: 'integer', example: 1),
                                new OA\Property(property: 'tipe', type: 'string', example: 'Login'),
                                new OA\Property(property: 'database', type: 'string', example: 'transaksi'),
                                new OA\Property(property: 'waktu', type: 'string', format: 'date-time', example: '2024-06-01T12:00:00Z'),
                                new OA\Property(property: 'keterangan', type: 'string', example: 'User logged in')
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
                description: 'Forbidden - missing permission show-aktivitas',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Aktivitas not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Aktivitas] 1')
                    ]
                )
            )
        ]
    )]
    public function show(Aktivitas $aktivitas)
    {
        return $this->apiResponseOk(
            data: $aktivitas->transformed(),
            message: 'Aktivitas retrieved successfully.'
        );
    }

    #[OA\Post(
        path: '/aktivitas',
        operationId: 'createAktivitas',
        summary: 'Create aktivitas',
        description: 'Creates a new aktivitas. Requires the create-aktivitas permission.',
        tags: ['Aktivitas'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['user_id', 'tipe', 'database', 'waktu', 'keterangan'],
                properties: [
                    new OA\Property(property: 'user_id', type: 'integer', example: 1),
                    new OA\Property(property: 'tipe', type: 'string', example: 'Login'),
                    new OA\Property(property: 'database', type: 'string', example: 'transaksi'),
                    new OA\Property(property: 'waktu', type: 'string', format: 'date-time', example: '2024-06-01T12:00:00Z'),
                    new OA\Property(property: 'keterangan', type: 'string', example: 'User logged in')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Aktivitas created successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Aktivitas created successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'user_id', type: 'integer', example: 1),
                                new OA\Property(property: 'tipe', type: 'string', example: 'Login'),
                                new OA\Property(property: 'database', type: 'string', example: 'transaksi'),
                                new OA\Property(property: 'waktu', type: 'string', format: 'date-time', example: '2024-06-01T12:00:00Z'),
                                new OA\Property(property: 'keterangan', type: 'string', example: 'User logged in')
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
                description: 'Forbidden - missing permission create-aktivitas',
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
                        new OA\Property(property: 'message', type: 'string', example: 'The user_id field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'user_id',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The user_id field is required.')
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
            ...$this->model->getValidationRules()
        ]);

        $aktivitas = Aktivitas::create($validatedData);

        return $this->apiResponseOk(
            data: $aktivitas->transformed(),
            message: 'Aktivitas created successfully.'
        );
    }

    

    #[OA\Put(
        path: '/aktivitas/{aktivitas}',
        operationId: 'updateAktivitas',
        summary: 'Update aktivitas',
        description: 'Updates an existing aktivitas. Requires the edit-aktivitas permission.',
        tags: ['Aktivitas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'aktivitas',
                description: 'ID of the aktivitas',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Toko Emas Sejahtera Baru'),
                    new OA\Property(property: 'code', type: 'string', maxLength: 255, nullable: true, example: 'TK-001'),
                    new OA\Property(property: 'address', type: 'string', maxLength: 255, nullable: true, example: 'Jl. Pandanaran No. 5, Semarang'),
                    new OA\Property(property: 'phone', type: 'string', maxLength: 255, nullable: true, example: '081298765432')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Aktivitas updated successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Aktivitas updated successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'name', type: 'string', example: 'Toko Emas Sejahtera Baru'),
                                new OA\Property(property: 'code', type: 'string', nullable: true, example: 'TK-001'),
                                new OA\Property(property: 'address', type: 'string', nullable: true, example: 'Jl. Pandanaran No. 5, Semarang'),
                                new OA\Property(property: 'phone', type: 'string', nullable: true, example: '081298765432')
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
                description: 'Forbidden - missing permission edit-aktivitas',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Aktivitas not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Aktivitas] 1')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The name field is required.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'name',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The name field is required.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function update(Request $request, Aktivitas $aktivitas)
    {
        $validatedData = $request->validate([
            ...$this->model->getValidationRules()
        ]);

        $aktivitas->update($validatedData);

        return $this->apiResponseOk(
            data: $aktivitas->transformed(),
            message: 'Aktivitas updated successfully.'
        );
    }

    #[OA\Delete(
        path: '/aktivitas/{aktivitas}',
        operationId: 'deleteAktivitas',
        summary: 'Delete aktivitas',
        description: 'Soft deletes an aktivitas (the record is kept with a deleted_at timestamp). Requires the delete-aktivitas permission.',
        tags: ['Aktivitas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'aktivitas',
                description: 'ID of the aktivitas',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Aktivitas deleted successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Aktivitas deleted successfully.')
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
                description: 'Forbidden - missing permission delete-aktivitas',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Aktivitas not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Aktivitas] 1')
                    ]
                )
            )
        ]
    )]
    public function destroy(Aktivitas $aktivitas)
    {
        $aktivitas->delete();
        return $this->apiResponseOk(
            data: null,
            message: 'Aktivitas deleted successfully.'
        );
    }
}
