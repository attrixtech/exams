<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('branding.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
    </head>
    <body class="antialiased bg-slate-50 text-slate-900">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4 bg-gradient-to-br from-slate-50 via-indigo-50/40 to-violet-50/60">
            <div class="mb-6 text-center">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    @if(filled(config('branding.logo')))
                        <img src="{{ asset(config('branding.logo')) }}" alt="{{ config('branding.name') }}" class="h-11 w-auto">
                    @else
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white text-xl font-extrabold shadow-lg shadow-indigo-500/30">{{ strtoupper(substr(config('branding.name'), 0, 1)) }}</span>
                    @endif
                    @if(filled(config('branding.prefix')) || filled(config('branding.suffix')))
                        <span class="text-2xl font-extrabold tracking-tight text-slate-900">{{ config('branding.prefix') }}<span class="text-indigo-600">{{ config('branding.suffix') }}</span></span>
                    @else
                        <span class="text-2xl font-extrabold tracking-tight text-slate-900">{{ config('branding.name') }}</span>
                    @endif
                </a>
                <p class="mt-1.5 text-xs font-medium text-slate-500">{{ config('branding.tagline') }}</p>
            </div>

            <div class="w-full sm:max-w-md px-7 py-7 bg-white shadow-xl shadow-slate-200/70 border border-slate-200/80 overflow-hidden rounded-2xl">
                {{ $slot }}
            </div>

            <div class="mt-6 w-full sm:max-w-md rounded-xl bg-white/80 border border-slate-200 px-4 py-3 text-xs text-slate-600">
                <div class="font-semibold text-slate-800 mb-1.5">
                    Demo Accounts (Password: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-indigo-700 font-mono">password</code>)
                    @if (request()->routeIs('login'))
                        <span class="font-normal text-slate-400">&mdash; click to auto-login</span>
                    @endif
                </div>
                @php
                    $demoAdminEmail = \App\Support\CountryProfile::demoEmail('admin');
                    $demoExaminerEmail = \App\Support\CountryProfile::demoEmail('examiner');
                    $demoStudentEmail = \App\Support\CountryProfile::demoEmail('student');
                @endphp
                @if (request()->routeIs('login'))
                    <div class="flex flex-wrap gap-2">
                        <button type="button"
                                onclick="demoLogin('{{ $demoAdminEmail }}', 'password')"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200 hover:border-indigo-300 transition cursor-pointer">
                            <span class="font-semibold">Admin:</span>
                            <code class="text-slate-800">{{ $demoAdminEmail }}</code>
                        </button>
                        <button type="button"
                                onclick="demoLogin('{{ $demoExaminerEmail }}', 'password')"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200 hover:border-indigo-300 transition cursor-pointer">
                            <span class="font-semibold">Examiner:</span>
                            <code class="text-slate-800">{{ $demoExaminerEmail }}</code>
                        </button>
                        <button type="button"
                                onclick="demoLogin('{{ $demoStudentEmail }}', 'password')"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200 hover:border-indigo-300 transition cursor-pointer">
                            <span class="font-semibold">Student:</span>
                            <code class="text-slate-800">{{ $demoStudentEmail }}</code>
                        </button>
                    </div>
                    <script>
                        function demoLogin(email, password) {
                            const form = document.getElementById('login-form');
                            const emailInput = document.getElementById('email');
                            const passwordInput = document.getElementById('password');
                            if (!form || !emailInput || !passwordInput) return;
                            emailInput.value = email;
                            passwordInput.value = password;
                            form.requestSubmit ? form.requestSubmit() : form.submit();
                        }
                    </script>
                @else
                    <div class="flex flex-wrap gap-x-4 gap-y-1">
                        <span>Admin: <code class="text-slate-800">{{ $demoAdminEmail }}</code></span>
                        <span>Examiner: <code class="text-slate-800">{{ $demoExaminerEmail }}</code></span>
                        <span>Student: <code class="text-slate-800">{{ $demoStudentEmail }}</code></span>
                    </div>
                @endif
            </div>

            <footer class="mt-6 text-center text-xs text-slate-500">
                <div>{{ config('branding.footer.copyright') ?: ('© ' . date('Y') . ' ' . config('branding.name')) }}</div>
                @if(config('branding.footer.show_credits') && (filled(config('branding.footer.credit_text')) || filled(config('branding.footer.secondary_credit_text'))))
                    <div class="mt-1">
                        @if(filled(config('branding.footer.credit_text')))
                            @if(filled(config('branding.footer.credit_url')))
                                <a href="{{ config('branding.footer.credit_url') }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">{{ config('branding.footer.credit_text') }}</a>
                            @else
                                <span>{{ config('branding.footer.credit_text') }}</span>
                            @endif
                        @endif
                        @if(filled(config('branding.footer.credit_text')) && filled(config('branding.footer.secondary_credit_text')))
                            &bull;
                        @endif
                        @if(filled(config('branding.footer.secondary_credit_text')))
                            @if(filled(config('branding.footer.secondary_credit_url')))
                                <a href="{{ config('branding.footer.secondary_credit_url') }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">{{ config('branding.footer.secondary_credit_text') }}</a>
                            @else
                                <span>{{ config('branding.footer.secondary_credit_text') }}</span>
                            @endif
                        @endif
                    </div>
                @endif
            </footer>
        </div>
    </body>
</html>
