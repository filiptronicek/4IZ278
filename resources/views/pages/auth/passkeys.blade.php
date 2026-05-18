@extends('layouts.app')

@section('title', 'Passkeys')

@section('content')
    <section class="mx-auto max-w-3xl space-y-6">
        <div class="panel px-6 py-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-3xl font-semibold text-slate-950">Passkeys</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $passkeys->isEmpty() ? 'Add your first passkey.' : 'Add or review passkeys.' }}
                    </p>
                </div>
                <span class="chip">{{ $passkeys->count() }} saved</span>
            </div>

            <div id="passkey-registration-feedback" class="mt-6 hidden rounded-lg px-4 py-3 text-sm"></div>

            <div class="mt-6">
                <label for="passkey-name" class="mb-2 block text-sm font-semibold text-slate-950">Name</label>
                <input
                    id="passkey-name"
                    type="text"
                    class="field"
                    maxlength="255"
                    placeholder="This device"
                >
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" id="passkey-register-button" class="btn-primary">
                    {{ $passkeys->isEmpty() ? 'Create passkey' : 'Add passkey' }}
                </button>

                @if ($passkeys->isNotEmpty())
                    <a href="{{ route('home') }}" class="btn-secondary">Back</a>
                @endif
            </div>
        </div>

        <section>
            <h2 class="mb-4 text-lg font-semibold text-slate-950">Saved passkeys</h2>

            <div class="space-y-3">
                @forelse ($passkeys as $passkey)
                    <article class="panel px-5 py-4">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="font-semibold text-slate-950">{{ $passkey->name }}</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ $passkey->authenticator ?: 'Unknown device' }}
                                </p>
                            </div>

                            <div class="text-right text-sm text-slate-500">
                                <p>{{ $passkey->created_at?->format('M j, Y') }}</p>
                                <p class="mt-1">
                                    {{ $passkey->last_used_at ? 'Used '.$passkey->last_used_at->diffForHumans() : 'Not used yet' }}
                                </p>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="panel px-6 py-8 text-center text-sm text-slate-600">
                        No passkeys yet.
                    </div>
                @endforelse
            </div>
        </section>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const homeUrl = @js(route('home'));
            const hasExistingPasskeys = @js($passkeys->isNotEmpty());
            const debug = @js((bool) config('app.debug'));
            const log = (...args) => {
                if (debug) {
                    console.info('[passkeys:manage]', ...args);
                }
            };
            const logError = (...args) => {
                if (debug) {
                    console.error('[passkeys:manage]', ...args);
                }
            };

            const initialize = () => {
                const button = document.getElementById('passkey-register-button');
                const nameInput = document.getElementById('passkey-name');
                const feedback = document.getElementById('passkey-registration-feedback');

                if (!button || !nameInput || !feedback) {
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

                const defaultName = () => {
                    const platform = navigator.userAgentData?.platform || navigator.platform || 'This device';

                    return `${platform} passkey`;
                };

                if (!nameInput.value.trim()) {
                    nameInput.value = defaultName();
                }

                if (!window.Passkeys.isSupported()) {
                    setFeedback('This browser does not support passkeys.');
                    button.disabled = true;
                    log('browser does not support passkeys');

                    return;
                }

                log('binding registration button', {
                    supported: true,
                    hasExistingPasskeys,
                    defaultName: nameInput.value,
                });

                button.addEventListener('click', async () => {
                    const name = nameInput.value.trim();

                    log('registration button clicked', { name });

                    if (!name) {
                        setFeedback('Enter a name.');
                        log('registration blocked: empty name');

                        return;
                    }

                    button.disabled = true;
                    button.textContent = hasExistingPasskeys ? 'Adding...' : 'Creating...';

                    try {
                        const response = await window.Passkeys.register({ name });

                        log('passkey registration succeeded', response);
                        setFeedback(`Passkey "${response.name}" registered.`, 'success');

                        window.setTimeout(() => {
                            window.location.assign(hasExistingPasskeys ? window.location.href : homeUrl);
                        }, 700);
                    } catch (error) {
                        logError('passkey registration failed', error);
                        setFeedback(error?.message || 'Unable to register this passkey.');
                        button.disabled = false;
                        button.textContent = hasExistingPasskeys ? 'Add passkey' : 'Create passkey';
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
