<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotifikasiResource;
use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Notifikasi::query()
            ->where('user_id', $request->user()->id)
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->latest('created_at');

        $perPage = min((int) $request->integer('per_page', 15), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'data' => NotifikasiResource::collection($data->items()),
            'meta' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'total' => $data->total(),
                'unread' => Notifikasi::query()
                    ->where('user_id', $request->user()->id)->whereNull('read_at')->count(),
            ],
        ]);
    }

    public function read(Request $request, Notifikasi $notifikasi): JsonResponse
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 403);
        $notifikasi->update(['read_at' => $notifikasi->read_at ?? now()]);

        return response()->json(['message' => 'Notifikasi dibaca.']);
    }

    public function readAll(Request $request): JsonResponse
    {
        Notifikasi::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }
}
