<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="hms-page-title">Account Settings</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Manage your profile information, password, and account preferences</p>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="hms-card p-6 sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="hms-card p-6 sm:p-8">
            @include('profile.partials.update-password-form')
        </div>

        <div class="hms-card p-6 sm:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
