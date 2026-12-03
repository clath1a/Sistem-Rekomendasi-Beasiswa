<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rekomendasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna (Siswa & Admin)
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role', 'siswa');
        if (!in_array($role, ['siswa', 'admin'], true)) {
            $role = 'siswa';
        }

        if ($role === 'admin') {
            $query = User::where('role', 'admin');
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            }
            $admins = $query->orderBy('idusers', 'desc')->paginate(15)->withQueryString();
            $students = collect();
        } else {
            $query = User::where('role', 'siswa');
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('asal_pendidikan', 'like', "%{$search}%");
                });
            }
            $students = $query->orderBy('idusers', 'desc')->paginate(15)->withQueryString();
            $admins = collect();
        }

        $totalSiswa = User::where('role', 'siswa')->count();
        $totalAdmin = User::where('role', 'admin')->count();

        return view('admin.users.index', compact('students', 'admins', 'role', 'search', 'totalSiswa', 'totalAdmin'));
    }

    /**
     * Formulir Tambah Akun Baru
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Simpan Akun Baru ke Database
     */
    public function store(Request $request)
    {
        $role = $request->input('role', 'siswa');

        if ($role === 'admin') {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:8',
            ]);

            User::create([
                'nama_lengkap' => $validated['nama'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'admin',
            ]);

            return redirect()->route('admin.users.index', ['role' => 'admin'])->with('success', 'Akun Administrator baru berhasil ditambahkan!');
        } else {
            $validated = $request->validate([
                'nama_lengkap' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:8',
                'asal_pendidikan' => 'nullable|string|max:255',
                'pendidikan_terakhir' => 'nullable|string|max:255',
                'kota_asal' => 'nullable|string|max:255',
                'kota_tujuan_studi' => 'nullable|string|max:255',
                'kampus_tujuan' => 'nullable|string|max:255',
                'ada_keluarga_di_tujuan' => 'nullable|in:ya,tidak',
                'kekurangan_ekonomi' => 'nullable|in:ya,tidak',
                'penyebab_ekonomi' => 'nullable|string|max:50',
                'peminatan' => 'nullable|string|max:255',
                'prestasi_diraih' => 'nullable|string',
                'pengalaman_organisasi' => 'nullable|string',
            ]);

            $combined = trim(implode(' ', array_filter([
                !empty($validated['kota_asal']) ? "Kota asal: {$validated['kota_asal']}." : '',
                !empty($validated['kota_tujuan_studi']) ? "Tujuan studi: {$validated['kota_tujuan_studi']}." : '',
                !empty($validated['kampus_tujuan']) ? "Kampus tujuan: {$validated['kampus_tujuan']}." : '',
                $validated['pendidikan_terakhir'] ?? '',
                $validated['asal_pendidikan'] ?? '',
                $validated['prestasi_diraih'] ?? '',
                $validated['pengalaman_organisasi'] ?? '',
                $validated['peminatan'] ?? '',
            ])));

            User::create([
                'nama_lengkap' => $validated['nama_lengkap'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'siswa',
                'asal_pendidikan' => $validated['asal_pendidikan'] ?? null,
                'pendidikan_terakhir' => $validated['pendidikan_terakhir'] ?? 'SMA/SMK',
                'kota_asal' => $validated['kota_asal'] ?? null,
                'kota_tujuan_studi' => $validated['kota_tujuan_studi'] ?? null,
                'kampus_tujuan' => $validated['kampus_tujuan'] ?? null,
                'ada_keluarga_di_tujuan' => $validated['ada_keluarga_di_tujuan'] ?? 'tidak',
                'kekurangan_ekonomi' => $validated['kekurangan_ekonomi'] ?? 'tidak',
                'penyebab_ekonomi' => $validated['penyebab_ekonomi'] ?? 'tidak_ada',
                'peminatan' => $validated['peminatan'] ?? null,
                'prestasi_diraih' => $validated['prestasi_diraih'] ?? null,
                'pengalaman_organisasi' => $validated['pengalaman_organisasi'] ?? null,
                'text_profile_combined' => $combined,
            ]);

            return redirect()->route('admin.users.index', ['role' => 'siswa'])->with('success', 'Akun Siswa baru berhasil ditambahkan!');
        }
    }

    /**
     * Formulir Edit Akun
     */
    public function edit(Request $request, $id)
    {
        $role = $request->input('role', 'siswa');

        if ($role === 'admin') {
            $account = User::where('role', 'admin')->findOrFail($id);
            return view('admin.users.edit-admin', compact('account'));
        } else {
            $account = User::where('role', 'siswa')->findOrFail($id);
            return view('admin.users.edit-user', compact('account'));
        }
    }

    /**
     * Update Akun Siswa
     */
    public function updateUser(Request $request, $id)
    {
        $user = User::where('role', 'siswa')->findOrFail($id);

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'email' => "required|email|max:255|unique:users,email,{$id},idusers",
            'password' => 'nullable|string|min:8',
            'asal_pendidikan' => 'nullable|string|max:255',
            'pendidikan_terakhir' => 'nullable|string|max:255',
            'kota_asal' => 'nullable|string|max:255',
            'kota_tujuan_studi' => 'nullable|string|max:255',
            'kampus_tujuan' => 'nullable|string|max:255',
            'ada_keluarga_di_tujuan' => 'nullable|in:ya,tidak',
            'kekurangan_ekonomi' => 'nullable|in:ya,tidak',
            'penyebab_ekonomi' => 'nullable|string|max:50',
            'peminatan' => 'nullable|string|max:255',
            'prestasi_diraih' => 'nullable|string',
            'pengalaman_organisasi' => 'nullable|string',
        ]);

        $updateData = [
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'asal_pendidikan' => $validated['asal_pendidikan'] ?? null,
            'pendidikan_terakhir' => $validated['pendidikan_terakhir'] ?? null,
            'kota_asal' => $validated['kota_asal'] ?? null,
            'kota_tujuan_studi' => $validated['kota_tujuan_studi'] ?? null,
            'kampus_tujuan' => $validated['kampus_tujuan'] ?? null,
            'ada_keluarga_di_tujuan' => $validated['ada_keluarga_di_tujuan'] ?? 'tidak',
            'kekurangan_ekonomi' => $validated['kekurangan_ekonomi'] ?? 'tidak',
            'penyebab_ekonomi' => $validated['penyebab_ekonomi'] ?? 'tidak_ada',
            'peminatan' => $validated['peminatan'] ?? null,
            'prestasi_diraih' => $validated['prestasi_diraih'] ?? null,
            'pengalaman_organisasi' => $validated['pengalaman_organisasi'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $combined = trim(implode(' ', array_filter([
            !empty($updateData['kota_asal']) ? "Kota asal: {$updateData['kota_asal']}." : '',
            !empty($updateData['kota_tujuan_studi']) ? "Tujuan studi: {$updateData['kota_tujuan_studi']}." : '',
            !empty($updateData['kampus_tujuan']) ? "Kampus tujuan: {$updateData['kampus_tujuan']}." : '',
            $updateData['pendidikan_terakhir'] ?? '',
            $updateData['asal_pendidikan'] ?? '',
            $updateData['prestasi_diraih'] ?? '',
            $updateData['pengalaman_organisasi'] ?? '',
            $updateData['peminatan'] ?? '',
        ])));

        $updateData['text_profile_combined'] = $combined;

        $user->update($updateData);

        return redirect()->route('admin.users.index', ['role' => 'siswa'])->with('success', 'Data akun siswa berhasil diperbarui!');
    }

    /**
     * Update Akun Admin
     */
    public function updateAdmin(Request $request, $id)
    {
        $admin = User::where('role', 'admin')->findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => "required|email|max:255|unique:users,email,{$id},idusers",
            'password' => 'nullable|string|min:8',
        ]);

        $updateData = [
            'nama_lengkap' => $validated['nama'],
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $admin->update($updateData);

        return redirect()->route('admin.users.index', ['role' => 'admin'])->with('success', 'Data akun admin berhasil diperbarui!');
    }

    /**
     * Hapus Akun
     */
    public function destroy(Request $request, $id)
    {
        $role = $request->input('role', 'siswa');
        if (!in_array($role, ['siswa', 'admin'], true)) {
            $role = 'siswa';
        }

        if ($role === 'admin') {
            // Hindari menghapus semua admin
            if (User::where('role', 'admin')->count() <= 1) {
                return back()->withErrors(['error' => 'Tidak dapat menghapus akun admin terakhir.']);
            }
            User::where('role', 'admin')->findOrFail($id)->delete();
            return redirect()->route('admin.users.index', ['role' => 'admin'])->with('success', 'Akun Administrator berhasil dihapus.');
        } else {
            Rekomendasi::where('users_id', $id)->delete();
            User::where('role', 'siswa')->findOrFail($id)->delete();
            return redirect()->route('admin.users.index', ['role' => 'siswa'])->with('success', 'Akun Siswa berhasil dihapus.');
        }
    }
}
