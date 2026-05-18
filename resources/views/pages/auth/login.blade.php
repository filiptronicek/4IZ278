@extends('layouts.app')

@section('title', 'Login')

@section('content')
    <section class="mx-auto max-w-md">
        <div class="panel px-6 py-6">
            <h1 class="text-3xl font-semibold text-slate-950">Sign in</h1>
            <p class="mt-2 text-sm text-slate-600">Use your passkey to continue.</p>

            <div id="passkey-login-feedback" class="mt-6 hidden rounded-lg px-4 py-3 text-sm"></div>

            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" id="passkey-login-button" class="btn-primary">
                    Continue
                </button>
                <a href="{{ route('register') }}" class="btn-secondary">Create account</a>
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
                    button.textContent = 'Continue';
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
                    button.textContent = 'Waiting...';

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
