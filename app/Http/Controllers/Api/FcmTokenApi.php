<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\FcmToken;

use OpenApi\Attributes as OA;


class FcmTokenApi extends Controller
{
    protected FcmToken $model;


    public function __construct()
    {
        $this->model = new FcmToken();
    }


    #[OA\Get(
        path: '/fcm-tokens',
        operationId: 'getFcmTokenList',
        summary: 'Get list of FCM tokens',
        description: 'Retrieves all FCM tokens. The response is a plain array without a message or data wrapper. Requires the view-fcm-tokens permission.',
        tags: ['FCM Token'],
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
                description: 'Filter by search term',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', example: 'Toko Emas')
            ),

        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Stores retrieved successfully',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'name', type: 'string', example: 'Toko Emas Sejahtera'),
                            new OA\Property(property: 'type', type: 'string', example: 'IN'),
                            new OA\Property(property: 'keterangan', type: 'string', nullable: true, example: 'Keterangan tambahan')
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
                description: 'Forbidden - missing permission view-tokos',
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

        $query = FcmToken::query();

        if ($search = $request->string('search')) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('type', 'like', "%{$search}%")
                ->orWhere('keterangan', 'like', "%{$search}%");
        }

        $transaksiKategoris = $query->paginate($per_page, ['*'], 'page', $page);

        $data = $transaksiKategoris->getCollection()
            ->map(
                fn(FcmToken $a) =>
                $a->transformed()
            );

        return $this->apiResponseOk(
            data: $data,
            message: 'FCM Tokens retrieved successfully.'
        );
    }

    #[OA\Get(
        path: '/fcm-tokens/{user_id}',
        operationId: 'getFcmTokenDetail',
        summary: 'Get FCM token detail',
        description: 'Retrieves a single FCM token by its ID. Requires the show-fcm-tokens permission.',
        tags: ['FCM Token'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'user_id',
                description: 'ID of the user',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'FCM token retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'user_id', type: 'integer', example: 1),
                                new OA\Property(property: 'fcm_token', type: 'string', example: 'example_fcm_token'),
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
                description: 'Forbidden - missing permission show-fcm-tokens',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'FCM token not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\FcmToken] 1')
                    ]
                )
            )
        ]
    )]
    public function show(string $user_id)
    {
        $fcmToken = FcmToken::where('user_id', $user_id)->firstOrFail();

        return $this->apiResponseOk(
            data: $fcmToken->transformed(),
            message: 'FCM Token retrieved successfully.'
        );
    }

    #[OA\Post(
        path: '/fcm-tokens',
        operationId: 'createFcmToken',
        summary: 'Create FCM token',
        description: 'Creates a new FCM token. Requires the create-fcm-tokens permission.',
        tags: ['FCM Token'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['user_id', 'fcm_token'],
                properties: [
                    new OA\Property(property: 'user_id', type: 'integer', example: 1),
                    new OA\Property(property: 'fcm_token', type: 'string', maxLength: 255, example: 'example_fcm_token')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Transaction category created successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Transaction category created successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'name', type: 'string', example: 'Toko Emas Sejahtera'),
                                new OA\Property(property: 'type', type: 'string', nullable: true, example: 'IN'),
                                new OA\Property(property: 'keterangan', type: 'string', nullable: true, example: 'Deskripsi kategori transaksi 1')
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
                description: 'Forbidden - missing permission create-transaksi-kategoris',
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
    public function store(Request $request)
    {


        $fcmToken = FcmToken::updateOrCreate(
            ['user_id' => $request->user_id],
            [
                'fcm_token' => $request->fcm_token
            ]
        );

        return $this->apiResponseOk(
            data: $fcmToken->transformed(),
            message: 'FCM Token created successfully.'
        );
    }





    #[OA\Delete(
        path: '/fcm-tokens/{user_id}',
        operationId: 'deleteFcmToken',
        summary: 'Delete FCM token',
        description: 'Soft deletes an FCM token (the record is kept with a deleted_at timestamp). Requires the delete-fcm-tokens permission.',
        tags: ['FCM Token'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'user_id',
                description: 'ID of the user',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'FCM token deleted successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'FCM token deleted successfully.')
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
                description: 'Forbidden - missing permission delete-fcm-tokens',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Forbidden')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'FCM token not found',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\FcmToken] 1')
                    ]
                )
            )
        ]
    )]
    public function destroy(string $user_id)
    {
        $fcmToken = FcmToken::where('user_id', $user_id)->first();
        if ($fcmToken) {
            $fcmToken->delete();
            return $this->apiResponseOk(
                data: null,
                message: 'FCM token deleted successfully.'
            );
        }
        return $this->apiResponseNotFound(
            message: 'FCM token not found.'
        );
    }
}
