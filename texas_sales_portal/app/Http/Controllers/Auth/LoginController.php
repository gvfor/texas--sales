<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use App\Models\User;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */


    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Handle post-login logic (Check Active status & Log IP)
     * This runs AFTER the user has successfully logged in locally.
     */
    protected function authenticated(Request $request, $user)
    {
        // 1. Check if user is active (Security Gate)
        if (!$user->is_active) {
            $this->guard()->logout();
            $request->session()->invalidate();
            return redirect()->route('login')->withErrors([
                'email' => 'Your account has been deactivated. Please contact administrator.',
            ]);
        }

        // 2. Verify user has appropriate role for Sales Portal
        // Allow both 'Sales' and 'Salesman'
        if (!in_array($user->user_type, ['Sales', 'Salesman'])) {
            $this->guard()->logout();
            $request->session()->invalidate();
            return redirect()->route('login')->withErrors([
                'email' => 'Access denied. This portal is for Salesmen only.',
            ]);
        }

        // 3. Update stats
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();
        
        return redirect()->intended($this->redirectPath());
    }

    /**
     * Override the default login attempt to add Remote Check for SALESMAN
     */
    protected function attemptLogin(Request $request)
    {
        // 1. Try Local Login First (Fastest)
        if ($this->guard()->attempt($this->credentials($request), $request->filled('remember'))) {
            return true;
        }

        try {
            // 2. Prepare Remote Login URL
            $baseUrl = config('services.texas.base_url'); 
            
            if (!$baseUrl) {
                 $baseUrl = env('TEXAS_API_BASE', 'http://127.0.0.1:8000/api');
            }

            $apiUrl = rtrim($baseUrl, '/') . '/remote-login-check';
            
            // Get SSL setting
            $verifySsl = filter_var(env('TEXAS_API_SSL_VERIFY', true), FILTER_VALIDATE_BOOLEAN);

            // 3. Try Remote Authentication with 'Sales' role (or 'Salesman')
            $response = Http::withOptions(['verify' => $verifySsl])->post($apiUrl, [
                'email' => $request->email,
                'password' => $request->password,
                'role' => 'Sales' 
            ]);

            // Backup: Try 'Salesman' if 'Sales' fails, just in case
            if (!$response->successful()) {
                $response = Http::withOptions(['verify' => $verifySsl])->post($apiUrl, [
                    'email' => $request->email,
                    'password' => $request->password,
                    'role' => 'Salesman'
                ]);
            }

            $data = $response->json();

            // 4. Check if Main Server said "Success"
            if ($response->successful() && isset($data['status']) && $data['status'] === 'success') {
                
                $remoteUser = $data['user'];

                // 5. Verify user has appropriate access
                if (!in_array($remoteUser['user_type'], ['Sales', 'Salesman'])) {
                    return false;
                }

                // 6. Create or Update the User Locally
                $user = User::updateOrCreate(
                    ['email' => $remoteUser['email']], 
                    [
                        'name' => $remoteUser['name'],
                        'password' => Hash::make($request->password), 
                        'user_type' => $remoteUser['user_type'],
                        'is_active' => true, 
                        'email_verified_at' => now()
                    ]
                );

                // 7. Manually log the user in
                $this->guard()->login($user, $request->filled('remember'));
                return true; 
            }

        } catch (\Exception $e) {
            // Log errors silently so the user just sees "Invalid Credentials"
            Log::error('Remote Login Error: ' . $e->getMessage());
        }

        // If we reached here, both local and remote login failed.
        return false;
    }
}
