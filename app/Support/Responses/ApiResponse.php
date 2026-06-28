<?php

namespace App\Support\Responses;

use Exception;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

class ApiResponse
{
    public static function success(
        string $message,
        Arrayable|JsonResource|LengthAwarePaginator|array $data = [],
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'status' => 'success',
            'message' => $message,
            'data' => null,
            'errors' => null,
            'meta' => null,
        ];

        if ($data instanceof LengthAwarePaginator) {
            $payload['data'] = $data->items();
            $payload['meta'] = self::paginationMeta($data);
        } elseif ($data instanceof JsonResource) {
            $resolved = $data->response()->getData(true);
            $payload['data'] = $resolved['data'] ?? $resolved;
            if ($data->resource instanceof LengthAwarePaginator) {
                $payload['meta'] = self::paginationMeta($data->resource);
            }
        } elseif ($data instanceof Arrayable) {
            $payload['data'] = $data->toArray();
        } elseif (! empty($data)) {
            $payload['data'] = self::normalize($data);
        }

        if ($meta !== []) {
            $payload['meta'] = array_merge($payload['meta'] ?? [], $meta);
        }

        return response()->json($payload, $status, [], JSON_UNESCAPED_UNICODE);
    }

    public static function error(
        string|Exception $message,
        int $status = 400,
        array $errors = [],
        ?string $errorCode = null,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'status' => 'error',
            'message' => $message instanceof Exception ? $message->getMessage() : $message,
            'data' => null,
            'errors' => $errors !== [] ? $errors : [($message instanceof Exception ? $message->getMessage() : $message)],
            'meta' => $meta !== [] ? $meta : null,
            'error_code' => $errorCode,
        ];

        return response()->json($payload, $status, [], JSON_UNESCAPED_UNICODE);
    }

    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof JsonResource) {
            return $value->response()->getData(true)['data'] ?? $value->resolve();
        }

        if ($value instanceof Arrayable) {
            return self::normalize($value->toArray());
        }

        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = self::normalize($item);
            }

            return $normalized;
        }

        return $value;
    }

    private static function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total_pages' => $paginator->lastPage(),
                'total_items' => $paginator->total(),
            ],
        ];
    }
}
