@extends('layouts.app')

@section('title', 'Login')

@section('content')
    <section class="mx-auto max-w-5xl">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(18rem,0.85fr)]">
            <div class="panel px-6 py-8 sm:px-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Authentication</p>
                <h1 class="mt-3 text-4xl font-semibold text-slate-950">Sign in with a passkey.</h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600">
                    This app uses passwordless WebAuthn authentication. Use a passkey you already registered for this account, then the server creates a normal Laravel session.
                </p>

                <div id="passkey-login-feedback" class="mt-8 hidden rounded-3xl px-5 py-4 text-sm"></div>

                <div class="mt-8 flex flex-wrap gap-3">
                    <button type="button" id="passkey-login-button" class="btn-primary">
                        Continue with Passkey
                    </button>
                    <a href="{{ route('register') }}" class="btn-secondary">Create Account</a>
                </div>
            </div>

            <div class="space-y-4">
                <div class="panel px-5 py-5">
                    <p class="text-xs uppercase tracking-[0.3em] text-slate-500">How it works</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">
                        Your device handles Face ID, Touch ID, Windows Hello, or a hardware key prompt. No password field is stored or checked by the app.
                    </p>
                </div>

                <div class="panel px-5 py-5">
                    <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Need an account?</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">
                        Create an account with your username and email, then register your first passkey in the same browser session.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const homeUrl = @js(route('home'));
            const debug = @js((bool) config('app.debug'));
            const log = (...args) => {
                if (debug) {
                    console.info('[passkeys:login]', ...args);
                }
            };
            const logError = (...args) => {
                if (debug) {
                    console.error('[passkeys:login]', ...args);
                }
            };

            const initialize = () => {
                const button = document.getElementById('passkey-login-button');
                const feedback = document.getElementById('passkey-login-feedback');

                if (!button || !feedback) {
                    log('init skipped: missing DOM nodes');
                    return;
                }

                if (!window.Passkeys) {
                    log('init skipped: Passkeys library unavailable');
                    return;
                }

                if (button.dataset.passkeysBound === 'true') {
                    return;
                }

                button.dataset.passkeysBound = 'true';

                const setFeedback = (message, variant = 'error') => {
                    feedback.textContent = message;
                    feedback.classList.remove('hidden', 'border-rose-200', 'bg-rose-50', 'text-rose-900', 'border-emerald-200', 'bg-emerald-50', 'text-emerald-900');
                    feedback.classList.add(
                        variant === 'success' ? 'border-emerald-200' : 'border-rose-200',
                        variant === 'success' ? 'bg-emerald-50' : 'bg-rose-50',
                        variant === 'success' ? 'text-emerald-900' : 'text-rose-900'
                    );
                };

                const resetButton = () => {
                    button.disabled = false;
                    button.textContent = 'Continue with Passkey';
                };

                log('binding login button', {
                    supported: window.Passkeys.isSupported(),
                });

                button.addEventListener('click', async () => {
                    log('login button clicked');

                    if (!window.Passkeys.isSupported()) {
                        setFeedback('This browser does not support passkeys.');
                        log('browser does not support passkeys');

                        return;
                    }

                    button.disabled = true;
                    button.textContent = 'Waiting for Passkey...';

                    try {
                        const response = await window.Passkeys.verify();

                        log('passkey verification succeeded', response);
                        setFeedback('Passkey verified. Redirecting...', 'success');
                        window.location.assign(response.redirect || homeUrl);
                    } catch (error) {
                        logError('passkey verification failed', error);
                        setFeedback(error?.message || 'Unable to sign in with this passkey.');
                        resetButton();
                    }
                });
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initialize, { once: true });
            } else {
                initialize();
            }
        })();
    </script>
@endpush
