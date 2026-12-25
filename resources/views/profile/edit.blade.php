<x-app-layout>
    <div class="flex flex-col gap-gutter-lg max-w-3xl">
        <header class="flex flex-col gap-gutter-xs">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Profil Saya</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Kelola informasi akun, kata sandi, dan keamanan Anda.</p>
        </header>
        <div class="p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
            <div class="max-w-xl">@include('profile.partials.update-profile-information-form')</div>
        </div>
        <div class="p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
            <div class="max-w-xl">@include('profile.partials.update-password-form')</div>
        </div>
        <div class="p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
            <div class="max-w-xl">@include('profile.partials.delete-user-form')</div>
        </div>
    </div>
</x-app-layout>
