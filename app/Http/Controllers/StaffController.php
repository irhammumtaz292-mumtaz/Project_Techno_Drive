<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffController extends Controller
{
    public function index()
    {
        $staffs = User::latest()->paginate(10);
        return view('staffs.index', compact('staffs'));
    }

    public function create()
    {
        return view('staffs.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'role'     => 'required|in:Supervisor,Director,Staff',
        ]);

        User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'role'     => $request->role,
        ]);

        return redirect()->route('staffs.index')->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(User $staff)
    {
        return view('staffs.edit', compact('staff'));
    }

    public function update(Request $request, User $staff)
    {
        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $staff->id,
            'role'  => 'required|in:Supervisor,Director,Staff',
        ]);

        $staff->update([
            'name'  => $request->name,
            'email' => $request->email,
            'role'  => $request->role,
        ]);

        return redirect()->route('staffs.index')->with('success', 'Data akun berhasil diperbarui.');
    }

    public function destroy(User $staff)
{
    // Mencegah Supervisor menghapus akunnya sendiri
    if ($staff->id === Auth::id()) {
        return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
    }

    $staff->delete();
    return redirect()->route('staffs.index')->with('success', 'Akun berhasil dihapus.');
}
}