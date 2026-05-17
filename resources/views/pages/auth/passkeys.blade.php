@extends('layouts.app')

@section('title', 'Passkeys')

@section('content')
    <section class="mx-auto max-w-6xl">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(18rem,0.85fr)]">
            <div class="panel px-6 py-8 sm:px-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Passkey Setup</p>
                <h1 class="mt-3 text-4xl font-semibold text-slate-950">
                    {{ $passkeys->isEmpty() ? 'Register your first passkey.' : 'Manage your passkeys.' }}
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600">
                    {{ $passkeys->isEmpty()
                        ? 'You are signed in already, but this account still needs at least one passkey before it is safe to close the session.'
                        : 'Add another passkey if you want a backup device, or keep this page as the place to review what is registered.' }}
                </p>

                <div id="passkey-registration-feedback" class="mt-8 hidden rounded-3xl px-5 py-4 text-sm"></div>

                <div class="mt-8">
                    <label for="passkey-name" class="mb-2 block text-sm font-semibold text-slate-950">Device label</label>
                    <input
                        id="passkey-name"
                        type="text"
                        class="field"
                        maxlength="255"
                        placeholder="Work MacBook"
                    >
                </div>

                <div class="mt-6 flex flex-wrap gap-3">
                    <button type="button" id="passkey-register-button" class="btn-primary">
                        {{ $passkeys->isEmpty() ? 'Create First Passkey' : 'Add Another Passkey' }}
                    </button>

                    @if ($passkeys->isNotEmpty())
                        <a href="{{ route('home') }}" class="btn-secondary">Back Home</a>
                    @endif
                </div>
            </div>

            <div class="space-y-4">
                <div class="panel px-5 py-5">
                    <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Registered</p>
                    <p class="mt-3 text-4xl font-semibold text-slate-950">{{ $passkeys->count() }}</p>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ $passkeys->count() === 1 ? '1 passkey on this account' : $passkeys->count().' passkeys on this account' }}
                    </p>
                </div>

                <div class="panel px-5 py-5">
                    <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Recommended</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">
                        Add a second passkey later from another device so one lost laptop or phone does not block your access.
                    </p>
                </div>
            </div>
        </div>

        <section class="mt-10">
            <div class="mb-5">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Saved Devices</p>
                <h2 class="mt-2 text-3xl font-semibold text-slate-950">Current passkeys</h2>
            </div>

            <div class="space-y-4">
                @forelse ($passkeys as $passkey)
                    <article class="panel px-5 py-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-lg font-semibold text-slate-950">{{ $passkey->name }}</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ $passkey->authenticator ?: 'Authenticator model not reported by this device.' }}
                                </p>
                            </div>

                            <div class="text-right text-sm text-slate-500">
                                <p>Added {{ $passkey->created_at?->format('M j, Y') }}</p>
                                <p class="mt-1">
                                    {{ $passkey->last_used_at ? 'Last used '.$passkey->last_used_at->diffForHumans() : 'Not used for sign-in yet' }}
                                </p>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="panel px-6 py-10 text-center text-slate-600">
                        No passkeys registered yet.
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
                        setFeedback('Give this passkey a label so you can recognize it later.');
                        log('registration blocked: empty name');

                        return;
                    }

                    button.disabled = true;
                    button.textContent = hasExistingPasskeys ? 'Adding Passkey...' : 'Creating Passkey...';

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
                        button.textContent = hasExistingPasskeys ? 'Add Another Passkey' : 'Create First Passkey';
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
