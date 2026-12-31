@extends('installer::layouts.install', ['subtitle' => __('installer::installer.subtitle')])

@section('content')
    <form
        method="POST"
        action="{{ route('install.store') }}"
        class="space-y-7"
        x-data="{ submitting: false }"
        @submit="submitting = true"
        novalidate
    >
        @csrf

        @if ($errors->any())
            <x-ui.alert variant="error">
                <ul class="list-disc space-y-0.5 pl-4">
                    @foreach (array_unique($errors->all()) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @if ($databaseConfigured)
            <x-ui.alert variant="info">
                {{ __('installer::installer.database.configured') }}
            </x-ui.alert>
        @else
            <section class="space-y-4">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('installer::installer.database.heading') }}
                </h2>

                <x-ui.select name="db_connection" :label="__('installer::installer.database.connection')">
                    @foreach ($drivers as $value => $label)
                        <option value="{{ $value }}" @selected(old('db_connection', $defaults['db_connection']) === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input
                        name="db_host"
                        :label="__('installer::installer.database.host')"
                        :value="$defaults['db_host']"
                        autocomplete="off"
                    />

                    <x-ui.input
                        name="db_port"
                        :label="__('installer::installer.database.port')"
                        :value="$defaults['db_port']"
                        inputmode="numeric"
                        autocomplete="off"
                    />
                </div>

                <x-ui.input
                    name="db_database"
                    :label="__('installer::installer.database.database')"
                    :value="$defaults['db_database']"
                    :hint="__('installer::installer.database.databaseHint')"
                    autocomplete="off"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input
                        name="db_username"
                        :label="__('installer::installer.database.username')"
                        :value="$defaults['db_username']"
                        autocomplete="off"
                    />

                    <div class="w-full">
                        <label for="field-db-password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                            {{ __('installer::installer.database.password') }}
                        </label>
                        <input
                            id="field-db-password"
                            name="db_password"
                            type="password"
                            value=""
                            autocomplete="new-password"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                        />
                        @if ($errors->first('db_password'))
                            <p class="mt-1 text-xs text-rose-500">{{ $errors->first('db_password') }}</p>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <section class="space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                {{ __('installer::installer.admin.heading') }}
            </h2>

            <x-ui.input
                name="name"
                :label="__('installer::installer.admin.name')"
                icon="user"
                autocomplete="name"
                required
            />

            <x-ui.input
                name="email"
                :label="__('installer::installer.admin.email')"
                type="email"
                icon="mail"
                autocomplete="email"
                required
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input
                    name="password"
                    :label="__('installer::installer.admin.password')"
                    type="password"
                    icon="lock"
                    autocomplete="new-password"
                    required
                />

                <x-ui.input
                    name="password_confirmation"
                    :label="__('installer::installer.admin.passwordConfirmation')"
                    type="password"
                    icon="lock"
                    autocomplete="new-password"
                    required
                />
            </div>
        </section>

        @do_action('installer.form')

        <x-ui.button type="submit" class="w-full" x-bind:disabled="submitting">
            <span x-show="!submitting">{{ __('installer::installer.submit') }}</span>
            <span x-show="submitting" x-cloak>{{ __('installer::installer.submitting') }}</span>
        </x-ui.button>
    </form>
@endsection
