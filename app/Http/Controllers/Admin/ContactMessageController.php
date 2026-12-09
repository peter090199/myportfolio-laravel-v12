<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = ContactMessage::query()->latest('id');

        if (($term = trim((string) $request->query('search'))) !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhere('subject', 'like', $like)->orWhere('message', 'like', $like));
        }
        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }
        if ($request->filled('read')) {
            $q->where('is_read', filter_var($request->query('read'), FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        return $this->ok($q->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $msg = ContactMessage::findOrFail($id);
        if (!$msg->is_read) {
            $msg->update(['is_read' => true]);
        }
        return $this->ok($msg);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $msg = ContactMessage::findOrFail($id);
        $msg->update($request->validate([
            'is_read' => 'sometimes|boolean',
            'status' => ['sometimes', Rule::in(ContactMessage::STATUSES)],
        ]));
        return $this->ok($msg, 'Message updated.');
    }

    public function destroy(int $id): JsonResponse
    {
        ContactMessage::findOrFail($id)->delete();
        return $this->ok(null, 'Message deleted.');
    }
}
