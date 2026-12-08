@extends('layouts.app')

@section('title', 'Edit Album')
@section('subtitle', 'Update album details')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-header-title">Edit Album</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.gallery-albums.update', $album->id) }}" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2 form-group">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" value="{{ old('title', $album->title) }}" required class="form-input @error('title') error @enderror">
                    @error('title') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Event</label>
                    <select name="event_id" class="form-select @error('event_id') error @enderror">
                        <option value="">- Pilih Event -</option>
                        @foreach($events as $event)
                            <option value="{{ $event->id }}" {{ old('event_id', $album->event_id) == $event->id ? 'selected' : '' }}>{{ $event->title }}</option>
                        @endforeach
                    </select>
                    @error('event_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Cover Image</label>
                    <input type="file" name="cover_image" class="form-input @error('cover_image') error @enderror">
                    @error('cover_image') <p class="form-error">{{ $message }}</p> @enderror
                    @if($album->cover_image)
                        <img src="{{ \App\Helpers\ImageHelper::getUrl($album->cover_image) }}" alt="{{ $album->title }}" class="mt-2 h-20 rounded-md border border-slate-200 object-cover">
                    @endif
                </div>
                <div class="form-group">
                    <label class="form-label">Google Drive Folder URL</label>
                    <input type="url" name="gdrive_folder_url" value="{{ old('gdrive_folder_url', $album->gdrive_folder_url) }}" class="form-input @error('gdrive_folder_url') error @enderror" placeholder="https://drive.google.com/drive/folders/FOLDER_ID">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Opsional. Folder harus disetel 'Anyone with the link can view'.</p>
                    @error('gdrive_folder_url') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2 form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="3" class="form-textarea @error('description') error @enderror">{{ old('description', $album->description) }}</textarea>
                    @error('description') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                {{-- Kelola 5 Foto Dokumentasi --}}
                @php
                    $existingPhotos = $album->galleries ?? collect();
                    $missingSlots = max(0, 5 - $existingPhotos->count());
                @endphp
                <div class="md:col-span-2 rounded-xl border border-amber-200/80 bg-amber-50/35 p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Foto Dokumentasi Album (Minimal 5 Foto)</h4>
                            <p class="mt-0.5 text-xs text-slate-600">
                                Saat ini tersimpan <strong>{{ $existingPhotos->count() }} foto</strong>. Anda dapat mengganti foto yang ada{{ $missingSlots > 0 ? " dan wajib melengkapi {$missingSlots} foto lagi" : '' }}.
                            </p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $existingPhotos->count() >= 5 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $existingPhotos->count() }} / 5 Foto
                        </span>
                    </div>
                    @error('photos') <p class="form-error mb-3">{{ $message }}</p> @enderror

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        @foreach($existingPhotos as $idx => $photo)
                            @php
                                $photoUrl = $photo->source === 'gdrive'
                                    ? \App\Helpers\ImageHelper::gdriveThumbUrl($photo->google_drive_url, $photo->google_drive_file_id)
                                    : \App\Helpers\ImageHelper::getUrl($photo->file_path);
                            @endphp
                            <div x-data="{ preview: {{ \Illuminate\Support\Js::from($photoUrl) }} }" class="flex flex-col rounded-xl border border-slate-200/80 bg-white/85 p-3">
                                <span class="text-xs font-bold text-slate-700 mb-2">Foto {{ $idx + 1 }}</span>
                                <div class="mb-2 flex h-28 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                    <img :src="preview" alt="Foto {{ $idx + 1 }}" class="h-full w-full object-cover">
                                </div>
                                <label class="text-[11px] font-medium text-slate-500 mb-1">Ganti foto (opsional):</label>
                                <input
                                    type="file"
                                    name="replace_photos[{{ $photo->id }}]"
                                    accept="image/*"
                                    @change="const f = $event.target.files?.[0]; if (f) preview = URL.createObjectURL(f);"
                                    class="block w-full text-[11px] text-slate-500 file:mr-2 file:rounded-md file:border-0 file:bg-amber-50 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-amber-800 hover:file:bg-amber-100"
                                >
                                @error("replace_photos.{$photo->id}") <p class="form-error mt-1 text-[11px]">{{ $message }}</p> @enderror
                            </div>
                        @endforeach

                        @for($m = 0; $m < $missingSlots; $m++)
                            <div x-data="{ preview: null }" class="flex flex-col rounded-xl border border-rose-200 bg-white/85 p-3">
                                <label for="add_photo_{{ $m }}" class="text-xs font-bold text-rose-700 mb-2">
                                    Foto {{ $existingPhotos->count() + $m + 1 }} <span class="text-rose-500">*</span>
                                </label>
                                <div class="mb-2 flex h-28 items-center justify-center overflow-hidden rounded-lg border border-dashed border-rose-300 bg-rose-50/40">
                                    <template x-if="preview">
                                        <img :src="preview" alt="Foto baru {{ $m + 1 }}" class="h-full w-full object-cover">
                                    </template>
                                    <template x-if="!preview">
                                        <span class="text-[11px] text-rose-400">Wajib diisi</span>
                                    </template>
                                </div>
                                <input
                                    id="add_photo_{{ $m }}"
                                    type="file"
                                    name="photos[{{ $m }}]"
                                    accept="image/*"
                                    required
                                    @change="const f = $event.target.files?.[0]; preview = f ? URL.createObjectURL(f) : null;"
                                    class="block w-full text-[11px] text-slate-500 file:mr-2 file:rounded-md file:border-0 file:bg-rose-50 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-rose-800 hover:file:bg-rose-100"
                                >
                                @error("photos.$m") <p class="form-error mt-1 text-[11px]">{{ $message }}</p> @enderror
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-3 mt-8 pt-6 divider">
                <button type="submit" class="btn btn-warning">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Update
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