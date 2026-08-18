<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const ROLES = [User::ROLE_USER, User::ROLE_PROJECT_MANAGER, User::ROLE_ADMIN];

    public function showLoginChoice(): View
    {
        return view('auth.choose-login');
    }

    public function showLogin(string $role = User::ROLE_USER): View
    {
        $this->ensureValidRole($role);

        return view('auth.login', [
            'role' => $role,
            'roleLabel' => User::ROLE_LABELS[$role],
            'showRegister' => $role === User::ROLE_USER,
        ]);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function login(Request $request, string $role = User::ROLE_USER): RedirectResponse
    {
        $this->ensureValidRole($role);
        $credentials = $this->validatedLoginData($request);
        $credentials['role'] = $role;

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))->with('status', 'Selamat datang kembali.');
        }

        return back()
            ->withErrors(['email' => 'Email atau password belum sesuai.'])
            ->onlyInput('login_email');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $this->validatedRegisterData($request);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_USER,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Akun berhasil dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda sudah keluar.');
    }

    private function validatedLoginData(Request $request): array
    {
        $data = $request->validate([
            'login_email' => ['required', 'email'],
            'login_password' => ['required', 'string'],
        ]);

        return [
            'email' => $data['login_email'],
            'password' => $data['login_password'],
        ];
    }

    private function validatedRegisterData(Request $request): array
    {
        $data = $request->validate([
            'register_name' => ['required', 'string', 'max:120'],
            'register_email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'register_password' => ['required', 'confirmed', Password::min(8)],
        ]);

        return [
            'name' => $data['register_name'],
            'email' => $data['register_email'],
            'password' => $data['register_password'],
        ];
    }

    private function ensureValidRole(string $role): void
    {
        abort_unless(in_array($role, self::ROLES, true), 404);
    }
}
