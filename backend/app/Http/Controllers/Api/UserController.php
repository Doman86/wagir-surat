<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->with('role', 'jabatan', 'bagian')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
                });
            })
            ->when($request->filled('role'), fn ($q) => $q->whereHas('role', fn ($role) => $role->where('name', $request->string('role'))))
            ->when($request->filled('aktif'), fn ($q) => $q->where('is_active', $request->boolean('aktif')))
            ->orderBy('name');

        $data = $query->paginate(min((int) $request->integer('per_page', 15), 100));

        return response()->json([
            'data' => UserResource::collection($data->items()),
            'meta' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'total' => $data->total(),
            ],
        ]);
    }

    public function store(UserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active', true);

        $user = User::query()->create($data);
        $this->audit($request, 'create', $user);

        return (new UserResource($user->load('role', 'jabatan', 'bagian')))
            ->additional(['message' => 'Akun berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();

        if ($request->user()->id === $user->id && array_key_exists('is_active', $data) && ! $request->boolean('is_active')) {
            throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        $this->audit($request, 'update', $user);

        return (new UserResource($user->fresh()->load('role', 'jabatan', 'bagian')))
            ->additional(['message' => 'Akun diperbarui.']);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        $user->update(['is_active' => false]);
        $this->audit($request, 'deactivate', $user);

        return response()->json(['message' => 'Akun dinonaktifkan. Riwayat surat tetap tersimpan.']);
    }

    private function audit(Request $request, string $action, User $user): void
    {
        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'model_type' => User::class,
            'model_id' => $user->id,
            'new_values' => $user->only(['name', 'email', 'role_id', 'is_active']),
            'ip' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ]);
    }
}
