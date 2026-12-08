<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GalleryAlbumRequest;
use App\Models\Gallery;
use App\Repositories\EventRepository;
use App\Repositories\GalleryAlbumRepository;
use App\Services\FileService;
use App\Services\UserService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GalleryAlbumController extends Controller
{
    public function __construct(
        private GalleryAlbumRepository $galleryAlbumRepository,
        private EventRepository $eventRepository,
        private UserService $userService,
        private FileService $fileService,
    ) {}

    public function index()
    {
        $albums = $this->galleryAlbumRepository->paginateWithRelations(15);

        return view('gallery-albums.index', compact('albums'));
    }

    public function create()
    {
        $events = $this->eventRepository->all();

        return view('gallery-albums.create', compact('events'));
    }

    public function store(GalleryAlbumRequest $request)
    {
        $data = $request->validated();
        unset($data['photos'], $data['replace_photos']);

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $this->fileService->upload($request->file('cover_image'), 'albums');
        }

        $album = DB::transaction(function () use ($request, $data) {
            $album = $this->galleryAlbumRepository->create($data);

            $uploadedPhotos = $request->file('photos', []);
            ksort($uploadedPhotos);

            $order = 1;
            foreach ($uploadedPhotos as $file) {
                if (! $file) {
                    continue;
                }
                $path = $this->fileService->upload($file, 'galleries');
                Gallery::create([
                    'event_id' => $album->event_id,
                    'gallery_album_id' => $album->id,
                    'title' => $album->title.' #'.$order,
                    'source' => 'local',
                    'type' => 'image',
                    'file_path' => $path,
                    'sort_order' => $order,
                    'is_featured' => false,
                    'created_by' => Auth::id(),
                ]);
                $order++;
            }

            return $album;
        });

        $this->userService->logActivity(Auth::user(), 'create_album', ['album_id' => $album->id, 'title' => $album->title]);

        return redirect()->route('admin.gallery-albums.index')->with('success', 'Album beserta 5 foto dokumentasi berhasil dibuat');
    }

    public function edit(int $id)
    {
        $album = $this->galleryAlbumRepository->findById($id, [
            'event',
            'galleries' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
        ]);
        $events = $this->eventRepository->all();

        return view('gallery-albums.edit', compact('album', 'events'));
    }

    public function update(int $id, GalleryAlbumRequest $request)
    {
        $album = $this->galleryAlbumRepository->findById($id, ['galleries']);
        $data = $request->validated();
        unset($data['photos'], $data['replace_photos']);

        $existingCount = $album->galleries->count();
        $newPhotos = array_filter($request->file('photos', []));
        if (($existingCount + count($newPhotos)) < 5) {
            $needed = 5 - $existingCount;

            return back()
                ->withErrors(['photos' => "Album minimal harus memiliki 5 foto dokumentasi. Saat ini baru {$existingCount} foto; silakan unggah minimal {$needed} foto lagi."])
                ->withInput();
        }

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $this->fileService->uploadOrReplace(
                $album->cover_image,
                $request->file('cover_image'),
                'albums',
            );
        }

        DB::transaction(function () use ($request, $album, $data, $newPhotos) {
            $this->galleryAlbumRepository->update($album, $data);

            // Replace existing photos if provided
            foreach ($request->file('replace_photos', []) as $galleryId => $file) {
                if (! $file) {
                    continue;
                }
                $gallery = $album->galleries()->whereKey((int) $galleryId)->first();
                if (! $gallery) {
                    continue;
                }
                $newPath = $this->fileService->uploadOrReplace($gallery->file_path, $file, 'galleries');
                $gallery->update([
                    'event_id' => $album->event_id,
                    'source' => 'local',
                    'type' => 'image',
                    'file_path' => $newPath,
                ]);
            }

            // Append newly uploaded photos (for older albums with < 5 photos)
            if ($newPhotos !== []) {
                ksort($newPhotos);
                $nextOrder = ((int) $album->galleries()->max('sort_order')) + 1;
                foreach ($newPhotos as $file) {
                    $path = $this->fileService->upload($file, 'galleries');
                    Gallery::create([
                        'event_id' => $album->event_id,
                        'gallery_album_id' => $album->id,
                        'title' => $album->title.' #'.$nextOrder,
                        'source' => 'local',
                        'type' => 'image',
                        'file_path' => $path,
                        'sort_order' => $nextOrder,
                        'is_featured' => false,
                        'created_by' => Auth::id(),
                    ]);
                    $nextOrder++;
                }
            }
        });

        $this->userService->logActivity(Auth::user(), 'update_album', ['album_id' => $album->id, 'title' => $album->title]);

        return redirect()->route('admin.gallery-albums.index')->with('success', 'Album berhasil diperbarui');
    }

    public function destroy(int $id)
    {
        $album = $this->galleryAlbumRepository->findById($id, ['galleries']);

        $this->fileService->delete($album->cover_image);
        foreach ($album->galleries as $gallery) {
            if ($gallery->source === 'local' && $gallery->file_path) {
                $this->fileService->delete($gallery->file_path);
            }
        }

        $this->galleryAlbumRepository->delete($album);

        $this->userService->logActivity(Auth::user(), 'delete_album', ['album_id' => $id, 'title' => $album->title]);

        return redirect()->route('admin.gallery-albums.index')->with('success', 'Album berhasil dihapus');
    }
}
