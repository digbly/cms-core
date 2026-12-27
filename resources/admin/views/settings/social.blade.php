@extends('admin::layouts.app')

@section('content')
    @php
        $socialProviders = $socialProviders ?? [];
    @endphp

    <div class="mb-6">
        <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('admin.nav.settings') }}</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            {{ trans_or('admin.settings.social.subtitle', 'Allow visitors to sign in with an external provider. Credentials left blank fall back to the environment configuration.') }}
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('admin.settings.update') }}"
        class="max-w-3xl space-y-6"
    >
        @csrf
        @method('PUT')

        {{-- Social login --}}
        <x-ui.card class="p-6">
            <h2 class="mb-1 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                <i data-lucide="share-2" class="h-4 w-4"></i>
                {{ trans_or('admin.settings.social.title', 'Social login') }}
            </h2>

            <div class="mt-5 space-y-6">
                @foreach ($socialProviders as $provider)
                    @php
                        $providerValue = $provider['value'];
                        $enabledKey = 'social_login_'.$providerValue.'_enabled';
                        $clientIdKey = 'social_login_'.$providerValue.'_client_id';
                        $clientSecretKey = 'social_login_'.$providerValue.'_client_secret';
                    @endphp

                    <div class="rounded-xl border border-slate-200 p-4 dark:border-white/[0.08]">
                        <div>
                            <input type="hidden" name="{{ $enabledKey }}" value="0" />
                            <x-ui.checkbox
                                :name="$enabledKey"
                                value="1"
                                :checked="(bool) ($settings[$enabledKey] ?? false)"
                                :label="$provider['label']"
                            />
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <x-ui.input
                                :name="$clientIdKey"
                                :value="(string) ($settings[$clientIdKey] ?? '')"
                                :label="trans_or('admin.settings.social.clientId', 'Client ID')"
                                maxlength="255"
                            />

                            <x-ui.input
                                :name="$clientSecretKey"
                                type="password"
                                autocomplete="off"
                                :value="(string) ($settings[$clientSecretKey] ?? '')"
                                :label="trans_or('admin.settings.social.clientSecret', 'Client secret')"
                                maxlength="255"
                            />
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        @do_action('admin.settings.social.form', $settings)

        <div>
            <x-ui.button type="submit" icon="save">
                {{ trans_or('admin.settings.save', 'Save settings') }}
            </x-ui.button>
        </div>
    </form>
@endsection
