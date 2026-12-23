<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePetugasRequest;
use App\Http\Requests\UpdatePetugasRequest;
use App\Models\InspeksiFasilitas;
use App\Models\JadwalPenanganan;
use App\Models\Laporan;
use App\Models\ProgresPenanganan;
use App\Models\RiwayatLaporan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function store(StorePetugasRequest $request): RedirectResponse
    {
        $data = $request->validated();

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

    public function update(UpdatePetugasRequest $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->isPetugas(), 404);

        $data = $request->validated();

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

        if ($this->masihDipakai($petugas)) {
            return redirect()
                ->route('admin.petugas.index')
                ->with('gagal', 'Akun petugas tidak dapat dihapus karena masih terkait dengan data laporan, jadwal, inspeksi, atau riwayat penanganan.');
        }

        $petugas->delete();

        return redirect()
            ->route('admin.petugas.index')
            ->with('sukses', 'Akun petugas berhasil dihapus.');
    }

    /**
     * Data penanganan harus tetap tercatat, sehingga petugas yang pernah bekerja tidak boleh dihapus.
     */
    private function masihDipakai(User $petugas): bool
    {
        $id = $petugas->id_user;

        return Laporan::where('id_petugas', $id)->exists()
            || JadwalPenanganan::where('id_petugas', $id)->exists()
            || InspeksiFasilitas::where('id_petugas', $id)->exists()
            || ProgresPenanganan::where('id_petugas', $id)->exists()
            || RiwayatLaporan::where('id_user', $id)->exists();
    }
}
