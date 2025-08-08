<?php
// app/Http/Controllers/Admin/AdminController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminController extends Controller
{
    /**
     * Show admin login form
     */
    public function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->is_admin) {
                return redirect()->route('admin.dashboard');
            } else {
                Auth::logout(); // Hapus session user biasa
                return redirect()->route('admin.login')->with('error', 'Akses ditolak. Anda bukan admin.');
            }
        }

        return view('admin.auth.login');
    }

    /**
     * Handle admin login
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        // Rate limiting bisa ditambahkan di sini
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (Auth::user()->is_admin) {
                $request->session()->regenerate();

                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', 'Selamat datang, ' . Auth::user()->name . '!');
            } else {
                Auth::logout();
                return back()->with('error', 'Akses ditolak. Anda bukan admin.');
            }
        }

        return back()->with('error', 'Email atau password salah.')
                   ->withInput($request->only('email'));
    }

    /**
     * Handle admin logout
     */
    public function logout(Request $request)
    {
        $userName = Auth::user() ? Auth::user()->name : 'User';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'Sampai jumpa, ' . $userName . '!');
    }

    /**
     * Show admin profile page
     */
    public function profile()
    {
        $user = Auth::user();
        return view('admin.profile.index', compact('user'));
    }

    /**
     * Update admin profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile berhasil diperbarui.');
    }

    /**
     * Show change password form
     */
    public function showChangePassword()
    {
        return view('admin.profile.change-password');
    }

    /**
     * Change admin password
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->with('error', 'Password saat ini tidak sesuai.');
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return back()->with('success', 'Password berhasil diubah.');
    }

    /**
     * Show admin settings
     */
    public function settings()
    {
        return view('admin.settings.index');
    }

    /**
     * Get admin info for API/AJAX
     */
    public function getAdminInfo()
    {
        $user = Auth::user();

        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_admin' => $user->is_admin,
            'created_at' => $user->created_at->format('d M Y'),
        ]);
    }

    /**
 * Display a listing of users
 */
public function manageUsers(Request $request)
{
    $query = User::query();

    // Search functionality
    if ($request->has('search') && !empty($request->search)) {
        $search = $request->search;
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");

            // Add phone search if column exists
            if (Schema::hasColumn('users', 'phone')) {
                $q->orWhere('phone', 'like', "%{$search}%");
            }
        });
    }

    // Filter by role using is_admin column
    if ($request->has('role') && !empty($request->role)) {
        if ($request->role === 'admin') {
            $query->where('is_admin', 1);
        } elseif ($request->role === 'customer') {
            $query->where('is_admin', 0);
        }
    }

    // Sort functionality
    $sortBy = $request->get('sort_by', 'created_at');
    $sortOrder = $request->get('sort_order', 'desc');

    // Map role sorting to is_admin
    if ($sortBy === 'role') {
        $sortBy = 'is_admin';
    }

    $query->orderBy($sortBy, $sortOrder);

    $users = $query->paginate(15)->withQueryString();

    return view('admin.users.index', compact('users'));
}

/**
 * Display the specified user
 */
public function showUser(User $user)
{
    return view('admin.users.show', compact('user'));
}

/**
 * Toggle user status (active/inactive)
 */
public function toggleUserStatus(User $user)
{
    // Prevent admin from deactivating themselves
    if ($user->id === auth()->id()) {
        return redirect()->back()
            ->with('error', 'Anda tidak dapat mengubah status akun Anda sendiri.');
    }

    // Toggle status logic - using email_verified_at
    $currentStatus = $user->email_verified_at ? true : false;
    $user->update([
        'email_verified_at' => $currentStatus ? null : now()
    ]);

    $statusText = $currentStatus ? 'dinonaktifkan' : 'diaktifkan';

    return redirect()->back()
        ->with('success', "Status user {$user->name} berhasil {$statusText}.");
}

/**
 * Remove the specified user
 */
public function deleteUser(User $user)
{
    // Prevent admin from deleting themselves
    if ($user->id === auth()->id()) {
        return redirect()->back()
            ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
    }

    // Prevent deleting admin users using is_admin column
    if ($user->is_admin) {
        return redirect()->back()
            ->with('error', 'Admin tidak dapat menghapus akun admin lain.');
    }

    $userName = $user->name;
    $user->delete();

    return redirect()->route('admin.users.index')
        ->with('success', "User {$userName} berhasil dihapus.");
}

}
