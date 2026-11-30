<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Red Goose HRIS') }} | Create Account</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --primary: #09090b;
            --primary-light: #27272a;
            --primary-dark: #000000;
            --secondary: #18181b;
            --accent: #52525b;
            --bg: #fafafa;
            --card-bg: #ffffff;
            --text: #09090b;
            --text-muted: #52525b;
            --border: #e4e4e7;
            --error: #18181b;
            --success: #18181b;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .register-container {
            width: 100%;
            max-width: 480px;
        }
        
        .register-card {
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -2px rgba(0, 0, 0, 0.06);
            border: 1px solid var(--border);
            padding: 2.5rem;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .logo {
            width: 72px;
            height: 72px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
        }
        
        .logo img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }
        
        .logo svg {
            width: 40px;
            height: 40px;
            color: white;
        }
        
        .register-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 0.5rem;
        }
        
        .register-header p {
            color: var(--text-muted);
            font-size: 1rem;
        }
        
        .entity-badge {
            display: inline-block;
            background: #f4f4f5;
            color: var(--primary);
            padding: 0.375rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 1rem;
        }

        .forgot-link {
            font-size: 0.875rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: var(--text-muted);
            text-decoration: underline;
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text);
            margin-bottom: 0.5rem;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-wrapper svg {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            color: var(--text-muted);
            pointer-events: none;
        }
        
        .form-input {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 3rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            color: var(--text);
            background: var(--card-bg);
            transition: all 0.2s ease;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.1);
        }
        
        .form-input::placeholder {
            color: #a1a1aa;
        }
        
        .form-input.error {
            border-color: var(--error);
        }
        
        .form-input.error:focus {
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.15);
        }
        
        .error-message {
            color: var(--error);
            font-size: 0.75rem;
            font-weight: 500;
            margin-top: 0.375rem;
            display: none;
        }
        
        .error-message.visible {
            display: block;
        }
        
        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }
        
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }
        
        .checkbox-wrapper input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
            border: 1px solid var(--border);
            border-radius: 4px;
        }
        
        .checkbox-wrapper label {
            font-size: 0.875rem;
            color: var(--text);
        }
        
        .btn-primary {
            width: 100%;
            padding: 1rem;
            background: var(--primary);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-primary:hover {
            background: var(--primary-light);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-primary .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            display: none;
        }
        
        .btn-primary.loading .spinner {
            display: block;
        }
        
        .btn-primary.loading .btn-text {
            display: none;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 1.5rem 0;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }
        
        .register-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border);
        }
        
        .register-footer p {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        .register-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .register-footer a:hover {
            text-decoration: underline;
        }
        
        .alert {
            padding: 0.875rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .alert-error {
            background: #f4f4f5;
            color: var(--text);
            border: 1px solid #d4d4d8;
        }
        
        .alert-success {
            background: #f4f4f5;
            color: var(--text);
            border: 1px solid #d4d4d8;
        }
        
        .info-box {
            background: #fafafa;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .info-box h4 {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .info-box ul {
            font-size: 0.8rem;
            color: var(--text-muted);
            padding-left: 1.25rem;
        }
        
        .info-box li {
            margin-bottom: 0.25rem;
        }
        
        @media (max-width: 480px) {
            .register-card {
                padding: 1.5rem;
            }
            
            body {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <!-- Logo & Header -->
            <div class="register-header">
                <div class="logo" aria-hidden="true">
                    <img src="{{ asset('images/entities/red-goose.png') }}" alt="Red Goose" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m-1.5 0h1.5m-16.5 0a2.25 2.25 0 0 0-2.25 2.25v11.25A2.25 2.25 0 0 0 6 16.5h2.25m0 0H18a2.25 2.25 0 0 0 2.25-2.25V5.25A2.25 2.25 0 0 0 18 3H6m0 0h18M12 18.75h.008v.008H12V18.75ZM12 15h.008v.008H12V15ZM12 11.25h.008v.008H12V11.25ZM9.75 15h.008v.008H9.75V15ZM9.75 11.25h.008v.008H9.75V11.25ZM14.25 15h.008v.008H14.25V15ZM14.25 11.25h.008v.008H14.25V11.25Z" />
                    </svg>
                </div>
                <h1>Red Goose HRIS</h1>
                <p>Create your company account</p>
                <span class="entity-badge">{{ config('app.name', 'Red Goose Group') }}</span>
                <div style="margin-top: 1rem;">
                    <a href="{{ route('filament.admin.auth.login') }}" class="forgot-link" style="font-weight: 600;">Already have an account? Sign in</a>
                </div>
            </div>

            <!-- Info Box -->
            <div class="info-box">
                <h4>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M12 16v-4"></path>
                        <path d="M12 8h.01"></path>
                    </svg>
                    New Company Registration
                </h4>
                <ul>
                    <li>Creates a new company entity in the system</li>
                    <li>Sets up your HR admin account</li>
                    <li>Super Admin will review and activate</li>
                </ul>
            </div>

            <!-- Alerts -->
            @if(session('error'))
                <div class="alert alert-error" role="alert">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success" role="alert">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-error" role="alert">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    <ul class="mb-0" style="padding-left: 1.25rem;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Registration Form -->
            <form method="POST" action="{{ route('filament.admin.auth.register') }}" id="register-form">
                @csrf

                <div class="form-group">
                    <label for="company_name" class="form-label">Company Name</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            <path d="M22 6L12 13L2 6"></path>
                        </svg>
                        <input type="text" 
                               id="company_name" 
                               name="company_name" 
                               class="form-input" 
                               placeholder="Acme Corporation"
                               value="{{ old('company_name') }}"
                               required 
                               autocomplete="organization">
                    </div>
                    <div class="error-message" id="company_name-error"></div>
                </div>

                <div class="form-group">
                    <label for="company_code" class="form-label">Company Code (Short)</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                        <input type="text" 
                               id="company_code" 
                               name="company_code" 
                               class="form-input" 
                               placeholder="ACME"
                               value="{{ old('company_code') }}"
                               required 
                               maxlength="10"
                               autocomplete="organization"
                               style="text-transform: uppercase;">
                    </div>
                    <div class="error-message" id="company_code-error"></div>
                </div>

                <hr style="border-color: var(--border); margin: 1.5rem 0;">

                <div class="form-group">
                    <label for="name" class="form-label">Your Name (HR Admin)</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <input type="text" 
                               id="name" 
                               name="name" 
                               class="form-input" 
                               placeholder="Juan Dela Cruz"
                               value="{{ old('name') }}"
                               required 
                               autocomplete="name">
                    </div>
                    <div class="error-message" id="name-error"></div>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            <path d="M22 6L12 13L2 6"></path>
                        </svg>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-input" 
                               placeholder="hr@yourcompany.com"
                               value="{{ old('email') }}"
                               required 
                               autocomplete="email">
                    </div>
                    <div class="error-message" id="email-error"></div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-input" 
                               placeholder="••••••••"
                               required 
                               autocomplete="new-password">
                    </div>
                    <div class="error-message" id="password-error"></div>
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Confirm Password</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input type="password" 
                               id="password_confirmation" 
                               name="password_confirmation" 
                               class="form-input" 
                               placeholder="••••••••"
                               required 
                               autocomplete="new-password">
                    </div>
                    <div class="error-message" id="password_confirmation-error"></div>
                </div>

                <div class="form-options">
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">I agree to the <a href="#" class="forgot-link">Terms of Service</a> and <a href="#" class="forgot-link">Privacy Policy</a></label>
                    </div>
                </div>

                <button type="submit" class="btn-primary" id="register-btn">
                    <span class="btn-text">Create Account</span>
                    <span class="spinner" aria-hidden="true"></span>
                </button>
            </form>

            <!-- Footer -->
            <div class="register-footer">
                <p>
                    Already have an account? 
                    <a href="{{ route('filament.admin.auth.login') }}">Sign in</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('register-form');
            const btn = document.getElementById('register-btn');
            
            // Input fields
            const fields = {
                company_name: document.getElementById('company_name'),
                company_code: document.getElementById('company_code'),
                name: document.getElementById('name'),
                email: document.getElementById('email'),
                password: document.getElementById('password'),
                password_confirmation: document.getElementById('password_confirmation'),
            };
            
            // Error elements
            const errors = {
                company_name: document.getElementById('company_name-error'),
                company_code: document.getElementById('company_code-error'),
                name: document.getElementById('name-error'),
                email: document.getElementById('email-error'),
                password: document.getElementById('password-error'),
                password_confirmation: document.getElementById('password_confirmation-error'),
            };

            // Clear errors on input
            Object.keys(fields).forEach(key => {
                fields[key].addEventListener('input', function() {
                    this.classList.remove('error');
                    errors[key].classList.remove('visible');
                });
            });

            // Auto-uppercase company code
            fields.company_code.addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });

            // Form submission
            form.addEventListener('submit', function(e) {
                let hasError = false;

                // Validate company name
                if (!fields.company_name.value.trim()) {
                    fields.company_name.classList.add('error');
                    errors.company_name.textContent = 'Company name is required';
                    errors.company_name.classList.add('visible');
                    hasError = true;
                }

                // Validate company code
                if (!fields.company_code.value.trim()) {
                    fields.company_code.classList.add('error');
                    errors.company_code.textContent = 'Company code is required';
                    errors.company_code.classList.add('visible');
                    hasError = true;
                } else if (fields.company_code.value.length < 2) {
                    fields.company_code.classList.add('error');
                    errors.company_code.textContent = 'Company code must be at least 2 characters';
                    errors.company_code.classList.add('visible');
                    hasError = true;
                }

                // Validate name
                if (!fields.name.value.trim()) {
                    fields.name.classList.add('error');
                    errors.name.textContent = 'Your name is required';
                    errors.name.classList.add('visible');
                    hasError = true;
                }

                // Validate email
                if (!fields.email.value.trim()) {
                    fields.email.classList.add('error');
                    errors.email.textContent = 'Email is required';
                    errors.email.classList.add('visible');
                    hasError = true;
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(fields.email.value)) {
                    fields.email.classList.add('error');
                    errors.email.textContent = 'Please enter a valid email address';
                    errors.email.classList.add('visible');
                    hasError = true;
                }

                // Validate password
                if (!fields.password.value) {
                    fields.password.classList.add('error');
                    errors.password.textContent = 'Password is required';
                    errors.password.classList.add('visible');
                    hasError = true;
                } else if (fields.password.value.length < 8) {
                    fields.password.classList.add('error');
                    errors.password.textContent = 'Password must be at least 8 characters';
                    errors.password.classList.add('visible');
                    hasError = true;
                }

                // Validate password confirmation
                if (fields.password.value !== fields.password_confirmation.value) {
                    fields.password_confirmation.classList.add('error');
                    errors.password_confirmation.textContent = 'Passwords do not match';
                    errors.password_confirmation.classList.add('visible');
                    hasError = true;
                }

                // Validate terms checkbox
                const termsCheckbox = document.getElementById('terms');
                if (!termsCheckbox.checked) {
                    hasError = true;
                    alert('Please accept the Terms of Service and Privacy Policy');
                }

                if (hasError) {
                    e.preventDefault();
                    return;
                }

                // Show loading state
                btn.classList.add('loading');
                btn.disabled = true;
            });
        });
    </script>
</body>
</html>