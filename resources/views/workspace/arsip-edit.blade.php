<x-app-layout>
    @php $isRestricted = ($attachment->visibility ?? '') === 'restricted'; @endphp
    <div class="flex flex-col gap-gutter-lg max-w-3xl">
        <header class="flex flex-col gap-gutter-xs">
            <h1 class="font-headline text-headline-lg text-light-on-surface">{{ $isRestricted ? 'Atur Izin Dokumen' : 'Ubah Dokumen' }}</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">{{ $attachment->name ?? '' }}@if($isRestricted) — tentukan grup, jabatan, atau anggota yang dapat mengakses berkas terbatas ini.@endif</p>
        </header>
        @if($errors->any())<div class="px-gutter-md py-gutter-sm rounded-sm bg-light-error-container text-light-on-error-container font-body text-body-sm"><ul class="list-disc ps-gutter-md">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('workspace.arsip.update', [$organization, $attachment]) }}" enctype="multipart/form-data" class="p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col gap-gutter-lg">
            @csrf @method('PUT')
            @include('workspace.arsip-form', ['attachment' => $attachment])
            <div class="flex items-center justify-end gap-gutter-sm pt-gutter-md border-t border-light-outline-variant">
                <a href="{{ route('workspace.arsip', $organization) }}" class="btn-secondary">Batal</a>
                <x-primary-button><span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified_user</span><span>Simpan &amp; Atur Izin</span></x-primary-button>
            </div>
        </form>
        <form method="POST" action="{{ route('workspace.arsip.destroy', [$organization, $attachment]) }}" onsubmit="return confirm('Hapus dokumen ini?')" class="flex justify-end">@csrf @method('DELETE')<x-danger-button>Hapus Dokumen</x-danger-button></form>
    </div>
</x-app-layout>
