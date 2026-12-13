<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bagian;
use App\Models\Jabatan;
use App\Models\Role;
use App\Models\User;
use App\Support\SuratStatus;
use App\Support\TugasStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('surat_masuk.view') || $request->user()->hasPermission('users.manage'), 403);

        return response()->json([
            'roles' => Role::query()->with('permissions')->orderBy('id')->get()->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => $role->label,
                'permissions' => $role->permissions->pluck('name'),
            ]),
            'jabatan' => Jabatan::query()->orderBy('name')->get(['id', 'name']),
            'bagian' => Bagian::query()->orderBy('name')->get(['id', 'name']),
            'kasi' => User::query()->active()
                ->whereHas('role', fn ($q) => $q->where('name', 'kasi'))
                ->orderBy('name')
                ->get(['id', 'name', 'jabatan_id'])
                ->map(fn ($user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'jabatan' => $user->jabatan?->name,
                ]),
            'status_surat' => collect(SuratStatus::labels())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'status_tugas' => collect(TugasStatus::labels())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
        ]);
    }

    public function storeJabatan(Request $request): JsonResponse
    {
        $this->authorizeMaster($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('jabatan', 'name')],
        ]);

        return response()->json(['data' => Jabatan::query()->create($data), 'message' => 'Jabatan ditambahkan.'], 201);
    }

    public function updateJabatan(Request $request, Jabatan $jabatan): JsonResponse
    {
        $this->authorizeMaster($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('jabatan', 'name')->ignore($jabatan->id)],
        ]);
        $jabatan->update($data);

        return response()->json(['data' => $jabatan, 'message' => 'Jabatan diperbarui.']);
    }

    public function destroyJabatan(Request $request, Jabatan $jabatan): JsonResponse
    {
        $this->authorizeMaster($request);
        $jabatan->delete();

        return response()->json(['message' => 'Jabatan dihapus.']);
    }

    public function storeBagian(Request $request): JsonResponse
    {
        $this->authorizeMaster($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('bagian', 'name')],
        ]);

        return response()->json(['data' => Bagian::query()->create($data), 'message' => 'Bagian ditambahkan.'], 201);
    }

    public function updateBagian(Request $request, Bagian $bagian): JsonResponse
    {
        $this->authorizeMaster($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('bagian', 'name')->ignore($bagian->id)],
        ]);
        $bagian->update($data);

        return response()->json(['data' => $bagian, 'message' => 'Bagian diperbarui.']);
    }

    public function destroyBagian(Request $request, Bagian $bagian): JsonResponse
    {
        $this->authorizeMaster($request);
        $bagian->delete();

        return response()->json(['message' => 'Bagian dihapus.']);
    }

    private function authorizeMaster(Request $request): void
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);
    }
}
