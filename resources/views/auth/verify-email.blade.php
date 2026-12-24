<x-guest-layout>
    <header class="flex flex-col gap-gutter-xs">
        <h2 class="font-headline text-headline-lg text-light-on-surface">Verifikasi Email Anda</h2>
        <p class="font-body text-body-md text-light-on-surface-variant">Terima kasih telah mendaftar! Sebelum memulai, verifikasi alamat email Anda dengan mengklik tautan yang baru saja kami kirim. Jika Anda tidak menerima email tersebut, kami dengan senang hati mengirimkannya lagi.</p>
    </header>
    @if (session('status') == 'verification-link-sent')
        <div class="font-label text-label-md text-success bg-success-container px-gutter-md py-gutter-sm rounded-sm">Tautan verifikasi baru telah dikirim ke alamat email yang Anda daftarkan.</div>
    @endif
    <div class="flex flex-col gap-gutter-md">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="w-full">Kirim Ulang Email Verifikasi</x-primary-button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="font-label text-label-md text-light-on-surface-variant hover:text-light-on-surface underline">Keluar</button>
        </form>
    </div>
</x-guest-layout>
