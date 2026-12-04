<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: '/login',
        operationId: 'login',
        summary: 'User login',
        description: 'Authenticates a user using email and password, and returns a Sanctum personal access token to be used as a Bearer token on protected endpoints.',
        tags: ['Authentication'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Login successful',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'token', type: 'string', example: '1|aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789'),
                        new OA\Property(
                            property: 'user',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-07-01T00:00:00.000000Z')
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error or invalid credentials',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The provided credentials are incorrect.'),
                        new OA\Property(
                            property: 'errors',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'email',
                                    type: 'array',
                                    items: new OA\Items(type: 'string', example: 'The provided credentials are incorrect.')
                                )
                            ]
                        )
                    ]
                )
            )
        ]
    )]
    public function loginPembelian(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        //hanya user dengan role admin-toko
        if (! $user->hasRole('admin-toko')) {
            return $this->apiResponseUnauthorized(
                message: 'Kamu tidak memiliki izin untuk masuk ke Pembelian.',
                status: 403
            );
        }
        if (! $user->tokos->isNotEmpty()) {
            return $this->apiResponseUnauthorized(
                message: 'Kamu tidak memiliki toko yang terkait dengan akunmu.',
                status: 400
            );
        }

        $token = $user->createToken('api-token')->plainTextToken;

        //buat aktivitas login pembelian
        \App\Models\Aktivitas\Aktivitas::create([
            'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Authentication')->first()->id,
            'tipe' => 'login',
            'user_id' => $user->id,
            'toko_id' => $user->tokos->first()->id,
            'judul' => $user->name . ' Masuk ke aplikasi Pembelian',
            'keterangan' => $user->tokos->first()->name,

        ]);

        return $this->apiResponseOk(
            data: [
                'token' => $token,
                'user' => $user->transformed(),
            ],
            message: 'Login successful.'
        );
    }
    public function loginInternal(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        //login internal hanya user dengan role super-admin atau owner
        if (! $user->hasRole('super-admin') && ! $user->hasRole('owner')) {
            return $this->apiResponseUnauthorized(
                message: 'Kamu tidak memiliki izin untuk masuk ke Aplikasi Internal.',
                status: 403
            );
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return $this->apiResponseOk(
            data: [
                'token' => $token,
                'user' => $user->transformed(),
            ],
            message: 'Login successful.'
        );
    }

    #[OA\Post(
        path: '/logout',
        operationId: 'logout',
        summary: 'User logout',
        description: 'Revokes the current access token of the authenticated user.',
        tags: ['Authentication'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Logged out successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Logged out successfully')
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
            )
        ]
    )]
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->apiResponseOk(
            data: null,
            message: 'Logged out successfully.'
        );
    }
}
