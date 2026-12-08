@extends('layouts.app')

@section('title', 'Tambah Album')
@section('subtitle', 'Create a new gallery album')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-header-title">Tambah Album</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.gallery-albums.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2 form-group">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" value="{{ old('title') }}" required class="form-input @error('title') error @enderror">
                    @error('title') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Event</label>
                    <select name="event_id" class="form-select @error('event_id') error @enderror">
                        <option value="">- Pilih Event -</option>
                        @foreach($events as $event)
                            <option value="{{ $event->id }}" {{ old('event_id') == $event->id ? 'selected' : '' }}>{{ $event->title }}</option>
                        @endforeach
                    </select>
                    @error('event_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Cover Image</label>
                    <input type="file" name="cover_image" class="form-input @error('cover_image') error @enderror">
                    @error('cover_image') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Google Drive Folder URL</label>
                    <input type="url" name="gdrive_folder_url" value="{{ old('gdrive_folder_url') }}" class="form-input @error('gdrive_folder_url') error @enderror" placeholder="https://drive.google.com/drive/folders/FOLDER_ID">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Opsional. Folder harus disetel 'Anyone with the link can view'.</p>
                    @error('gdrive_folder_url') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2 form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="3" class="form-textarea @error('description') error @enderror">{{ old('description') }}</textarea>
                    @error('description') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                {{-- Wajib 5 Foto Dokumentasi --}}
                <div class="md:col-span-2 rounded-xl border border-amber-200/80 bg-amber-50/35 p-5">
                    <div class="mb-3">
                        <h4 class="text-sm font-bold text-slate-900">5 Foto Dokumentasi Event <span class="text-rose-600">*</span></h4>
                        <p class="mt-0.5 text-xs text-slate-600">Wajib mengunggah <strong>5 foto dokumentasi</strong> agar halaman galeri user tampil penuh sebelum tombol link Google Drive di bagian bawah. (JPG/PNG/WebP, maks 5 MB per foto)</p>
                        @error('photos') <p class="form-error mt-2">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        @for($i = 0; $i < 5; $i++)
                            <div x-data="{ preview: null }" class="flex flex-col rounded-xl border border-slate-200/80 bg-white/80 p-3">
                                <label for="photo_{{ $i }}" class="text-xs font-bold text-slate-700 mb-2">
                                    Foto {{ $i + 1 }} <span class="text-rose-500">*</span>
                                </label>
                                <div class="mb-2 flex h-28 items-center justify-center overflow-hidden rounded-lg border border-dashed border-slate-300 bg-slate-50">
                                    <template x-if="preview">
                                        <img :src="preview" alt="Preview Foto {{ $i + 1 }}" class="h-full w-full object-cover">
                                    </template>
                                    <template x-if="!preview">
                                        <span class="text-[11px] text-slate-400">Belum dipilih</span>
                                    </template>
                                </div>
                                <input
                                    id="photo_{{ $i }}"
                                    type="file"
                                    name="photos[{{ $i }}]"
                                    accept="image/*"
                                    required
                                    @change="const f = $event.target.files?.[0]; preview = f ? URL.createObjectURL(f) : null;"
                                    class="block w-full text-[11px] text-slate-500 file:mr-2 file:rounded-md file:border-0 file:bg-amber-50 file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-amber-800 hover:file:bg-amber-100"
                                >
                                @error("photos.$i") <p class="form-error mt-1 text-[11px]">{{ $message }}</p> @enderror
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-3 mt-8 pt-6 divider">
                <button type="submit" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan
                </button>
                <a href="{{ route('admin.gallery-albums.index') }}" class="btn btn-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>
@endsection