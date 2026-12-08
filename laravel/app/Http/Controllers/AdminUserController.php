<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AdminNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private function pastikanAdmin(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'admin',
            403,
            'Anda tidak memiliki akses ke halaman ini.'
        );
    }

    public function index(Request $request)
    {
        $this->pastikanAdmin();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'instansi' => ['nullable', 'string', 'max:255'],
            'bidang' => ['nullable', 'string', 'max:255'],
            'periode' => ['nullable', 'date_format:Y-m'],
        ]);

        $users = User::query()
            ->where('role', 'user')
            ->when(trim($filters['search'] ?? ''), function ($query, $keyword) {
                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('nama', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                        ->orWhere('no_wa', 'like', "%{$keyword}%")
                        ->orWhere('asal_instansi', 'like', "%{$keyword}%")
                        ->orWhere('bidang_magang', 'like', "%{$keyword}%");
                });
            })
            ->when($filters['instansi'] ?? null, function ($query, $instansi) {
                $query->where('asal_instansi', $instansi);
            })
            ->when($filters['bidang'] ?? null, function ($query, $bidang) {
                $query->where('bidang_magang', $bidang);
            })
            ->when($filters['periode'] ?? null, function ($query, $periode) {
                $bulanMulai = Carbon::createFromFormat('!Y-m', $periode);
                $bulanSelesai = $bulanMulai->copy()->endOfMonth();

                $query->whereDate('tanggal_mulai', '<=', $bulanSelesai)
                    ->whereDate('tanggal_selesai', '>=', $bulanMulai);
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $keyword = trim($filters['search'] ?? '');

        return view('admin.data-user', compact('users', 'keyword'));
    }

    public function create()
    {
        $this->pastikanAdmin();

        return view('admin.tambah-user');
    }

    public function store(Request $request, AdminNotificationService $adminNotifications)
    {
        $this->pastikanAdmin();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'asal_instansi' => ['required', 'string', 'max:255'],
            'bidang_magang_select' => [
                'required',
                'string',
                Rule::in([...config('internship.positions'), 'lainnya']),
            ],
            'bidang_magang_custom' => [
                'nullable',
                'required_if:bidang_magang_select,lainnya',
                'string',
                'max:255',
            ],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => [
                'required',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
            'no_wa' => ['required', 'string', 'max:25'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $validated['bidang_magang'] = $validated['bidang_magang_select'] === 'lainnya'
            ? trim($validated['bidang_magang_custom'])
            : $validated['bidang_magang_select'];
        unset($validated['bidang_magang_select'], $validated['bidang_magang_custom']);

        $validated['role'] = 'user';
        $validated['status_akun'] = 'aktif';
        $validated['status_pendaftaran'] = 'Disetujui';

        $user = User::create($validated);
        $adminNotifications->notifyNewAccount($user, 'berhasil ditambahkan');

        return redirect()
            ->route('admin.data-user')
            ->with('success', 'Akun peserta berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $this->pastikanAdmin();

        $user = User::where('role', 'user')->findOrFail($id);

        return view('admin.edit-user', compact('user'));
    }

    public function update(Request $request, $id)
    {
        $this->pastikanAdmin();

        $user = User::where('role', 'user')->findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'asal_instansi' => ['required', 'string', 'max:255'],
            'bidang_magang_select' => [
                'required',
                'string',
                Rule::in([...config('internship.positions'), 'lainnya']),
            ],
            'bidang_magang_custom' => [
                'nullable',
                'required_if:bidang_magang_select,lainnya',
                'string',
                'max:255',
            ],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => [
                'required',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
            'no_wa' => ['required', 'string', 'max:25'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $validated['bidang_magang'] = $validated['bidang_magang_select'] === 'lainnya'
            ? trim($validated['bidang_magang_custom'])
            : $validated['bidang_magang_select'];
        unset($validated['bidang_magang_select'], $validated['bidang_magang_custom']);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()
            ->route('admin.data-user')
            ->with('success', 'Data peserta berhasil diperbarui.');
    }

    public function toggleStatus($id)
    {
        $this->pastikanAdmin();

        $user = User::where('role', 'user')->findOrFail($id);

        if ($user->status_pendaftaran === 'Diajukan') {
            return redirect()
                ->route('admin.data-user')
                ->with('error', 'Akun yang menunggu persetujuan harus diproses melalui notifikasi admin.');
        }

        $user->status_akun = $user->status_akun === 'aktif'
            ? 'nonaktif'
            : 'aktif';

        $user->save();

        return redirect()
            ->route('admin.data-user')
            ->with(
                'success',
                'Status akun berhasil diubah menjadi '.$user->status_akun.'.'
            );
    }
}
