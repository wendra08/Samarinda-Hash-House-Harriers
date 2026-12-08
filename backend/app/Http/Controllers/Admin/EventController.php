<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Repositories\CategoryRepository;
use App\Repositories\EventRepository;
use App\Services\EventService;
use App\Services\FileService;
use App\Services\UserService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    public function __construct(
        private EventRepository $eventRepository,
        private CategoryRepository $categoryRepository,
        private EventService $eventService,
        private UserService $userService,
        private FileService $fileService,
    ) {}

    public function index()
    {
        $filters = request()->only(['search', 'category_id', 'status']);
        $events = $this->eventRepository->search($filters);
        $categories = $this->categoryRepository->findActive();

        return view('events.index', compact('events', 'categories', 'filters'));
    }

    public function create()
    {
        $categories = $this->categoryRepository->findActive();

        return view('events.create', compact('categories'));
    }

    public function store(EventRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = Auth::id();
        $data['is_free_for_members'] = false;

        /** @var Category $category */
        $category = $this->categoryRepository->findById((int) $data['category_id']);
        $isMajor = strcasecmp(trim((string) $category->name), 'Major Events') === 0;
        if (! $isMajor) {
            $data['member_price'] = null;
            $data['payment_bank_name'] = null;
            $data['payment_account_number'] = null;
            $data['payment_account_holder'] = null;
        } else {
            $bankName = trim((string) ($data['payment_bank_name'] ?? ''));
            if (str_contains(strtolower($bankName), 'mandiri')) {
                $data['payment_bank_name'] = 'Bank Mandiri';
                $data['payment_account_number'] = '14800 8784 6666';
                $data['payment_account_holder'] = 'Perkumpulan Samarinda Hidup Hutan Hijau';
            } else {
                $data['payment_bank_name'] = 'Bank BRI';
                $data['payment_account_number'] = '206901666666565';
                $data['payment_account_holder'] = 'Samarinda Hidup Hutan Hijau';
            }
        }
        unset($data['payment_bank_custom']);

        unset($data['remove_event_logo'], $data['remove_rundown_pdf']);
        foreach (['image', 'banner', 'event_logo', 'rundown_pdf'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $this->fileService->upload($request->file($field), 'events');
            }
        }

        /** @var Event $event */
        $event = $this->eventRepository->create($data);
        $this->clearEventCaches();

        /** @var User $user */
        $user = Auth::user();
        $this->userService->logActivity($user, 'create_event', ['event_id' => $event->id, 'title' => $event->title]);

        if ($request->boolean('redirect_to_preview')) {
            return redirect()
                ->route('admin.events.show', $event->id)
                ->with('success', 'Event berhasil disimpan. Silakan tinjau pratinjau tampilan di bawah sebelum dipublikasikan.');
        }

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dibuat');
    }

    public function show(int $id)
    {
        $event = $this->eventRepository->findById($id, [
            'category',
            'schedules',
            'sponsors',
            'galleries',
            'eventParticipants.participant',
            'createdBy',
        ]);

        return view('events.show', compact('event'));
    }

    public function edit(int $id)
    {
        $event = $this->eventRepository->findById($id);
        $categories = $this->categoryRepository->findActive();

        return view('events.edit', compact('event', 'categories'));
    }

    public function update(int $id, EventRequest $request)
    {
        /** @var Event $event */
        $event = $this->eventRepository->findById($id);
        $data = $request->validated();
        $data['updated_by'] = Auth::id();
        $data['is_free_for_members'] = false;

        /** @var Category $category */
        $category = $this->categoryRepository->findById((int) $data['category_id']);
        $isMajor = strcasecmp(trim((string) $category->name), 'Major Events') === 0;
        if (! $isMajor) {
            $data['member_price'] = null;
            $data['payment_bank_name'] = null;
            $data['payment_account_number'] = null;
            $data['payment_account_holder'] = null;
        } else {
            $bankName = trim((string) ($data['payment_bank_name'] ?? ''));
            if (str_contains(strtolower($bankName), 'mandiri')) {
                $data['payment_bank_name'] = 'Bank Mandiri';
                $data['payment_account_number'] = '14800 8784 6666';
                $data['payment_account_holder'] = 'Perkumpulan Samarinda Hidup Hutan Hijau';
            } else {
                $data['payment_bank_name'] = 'Bank BRI';
                $data['payment_account_number'] = '206901666666565';
                $data['payment_account_holder'] = 'Samarinda Hidup Hutan Hijau';
            }
        }
        unset($data['payment_bank_custom']);

        foreach (['event_logo', 'rundown_pdf'] as $field) {
            if ($request->boolean('remove_'.$field)) {
                $this->fileService->delete($event->{$field});
                $event->{$field} = null;
            }
            unset($data['remove_'.$field]);
        }
        foreach (['image', 'banner', 'event_logo', 'rundown_pdf'] as $field) {
            $data[$field] = $this->fileService->uploadOrReplace(
                $event->{$field},
                $request->file($field),
                'events',
            );
        }

        $this->eventRepository->update($event, $data);
        $this->clearEventCaches();

        /** @var User $user */
        $user = Auth::user();
        $this->userService->logActivity($user, 'update_event', ['event_id' => $event->id, 'title' => $event->title]);

        if ($request->boolean('redirect_to_preview')) {
            return redirect()
                ->route('admin.events.show', $event->id)
                ->with('success', 'Perubahan event berhasil disimpan. Silakan periksa pratinjau tampilan terbaru.');
        }

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil diupdate');
    }

    public function destroy(int $id)
    {
        /** @var Event $event */
        $event = $this->eventRepository->findById($id);
        if (\App\Models\SponsorApplication::where('event_id', $id)->exists()) {
            return back()->with('error', 'Event memiliki pengajuan sponsor. Simpan event sebagai arsip agar riwayat tetap tersedia.');
        }
        if (\App\Models\SponsorContribution::where('event_id', $id)->exists()) {
            return back()->with('error', 'Event memiliki riwayat kontribusi sponsor. Simpan sebagai arsip, bukan dihapus.');
        }
        foreach (['image', 'banner', 'event_logo', 'rundown_pdf'] as $field) {
            $this->fileService->delete($event->{$field});
        }
        $this->eventRepository->delete($event);
        $this->clearEventCaches();

        /** @var User $user */
        $user = Auth::user();
        $this->userService->logActivity($user, 'delete_event', ['event_id' => $id, 'title' => $event->title]);

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dihapus');
    }

    public function publish(int $id)
    {
        /** @var Event $event */
        $event = $this->eventRepository->findById($id);

        try {
            $this->eventService->publishEvent($event);
            $this->clearEventCaches();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        /** @var User $user */
        $user = Auth::user();
        $this->userService->logActivity($user, 'publish_event', ['event_id' => $event->id, 'title' => $event->title]);

        return redirect()->back()->with('success', 'Event berhasil dipublikasi');
    }

    public function cancel(int $id)
    {
        /** @var Event $event */
        $event = $this->eventRepository->findById($id);

        try {
            $this->eventService->cancelEvent($event);
            $this->clearEventCaches();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        /** @var User $user */
        $user = Auth::user();
        $this->userService->logActivity($user, 'cancel_event', ['event_id' => $event->id, 'title' => $event->title]);

        return redirect()->back()->with('success', 'Event berhasil dibatalkan');
    }

    private function clearEventCaches(): void
    {
        Cache::forget('api:events:list');
        Cache::forget('api:events:upcoming');
    }
}