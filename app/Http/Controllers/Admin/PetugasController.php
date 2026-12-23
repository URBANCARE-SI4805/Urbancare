<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PetugasController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $daftarPetugas = User::query()
            ->where('role', User::ROLE_PETUGAS)
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($sub) use ($cari) {
                    $sub->where('name', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%")
                        ->orWhere('no_hp', 'like', "%{$cari}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.petugas.index', [
            'daftarPetugas' => $daftarPetugas,
            'cari' => $cari,
        ]);
    }

    public function create(): View
    {
        return view('admin.petugas.create', [
            'petugas' => new User(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
            'password' => $data['password'],
            'role' => User::ROLE_PETUGAS,
        ]);

        return redirect()
            ->route('admin.petugas.index')
            ->with('sukses', 'Akun petugas berhasil ditambahkan.');
    }

    public function edit(User $petugas): View
    {
        abort_unless($petugas->isPetugas(), 404);

        return view('admin.petugas.edit', [
            'petugas' => $petugas,
        ]);
    }

    public function update(Request $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->isPetugas(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($petugas->id_user, 'id_user')],
            'no_hp' => ['required', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $atribut = [
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
        ];

        if (! empty($data['password'])) {
            $atribut['password'] = $data['password'];
        }

        $petugas->update($atribut);

        return redirect()
            ->route('admin.petugas.index')
            ->with('sukses', 'Data akun petugas berhasil diperbarui.');
    }

    public function destroy(User $petugas): RedirectResponse
    {
        abort_unless($petugas->isPetugas(), 404);

        if (Laporan::where('id_petugas', $petugas->id_user)->exists()) {
            return redirect()
                ->route('admin.petugas.index')
                ->with('gagal', 'Akun petugas tidak dapat dihapus karena masih terkait dengan data laporan.');
        }

        $petugas->delete();

        return redirect()
            ->route('admin.petugas.index')
            ->with('sukses', 'Akun petugas berhasil dihapus.');
    }
}
