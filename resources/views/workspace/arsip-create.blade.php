<x-app-layout>
    <div class="flex flex-col gap-gutter-lg max-w-3xl">
        <header class="flex flex-col gap-gutter-xs">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Unggah Dokumen</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Simpan berkas ke arsip periode aktif dengan visibilitas Umum, Khusus Grup, atau Terbatas.</p>
        </header>
        @if($errors->any())<div class="px-gutter-md py-gutter-sm rounded-sm bg-light-error-container text-light-on-error-container font-body text-body-sm"><ul class="list-disc ps-gutter-md">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('workspace.arsip.store', $organization) }}" enctype="multipart/form-data" class="p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col gap-gutter-lg">
            @csrf
            @include('workspace.arsip-form', ['attachment' => $attachment ?? null])
            <div class="flex items-center justify-end gap-gutter-sm pt-gutter-md border-t border-light-outline-variant">
                <a href="{{ route('workspace.arsip', $organization) }}" class="btn-secondary">Batal</a>
                <x-primary-button><span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span><span>Unggah Dokumen</span></x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
