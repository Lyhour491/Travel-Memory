<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemoryPhotoResource;
use App\Models\Memory;
use App\Models\MemoryPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MemoryPhotoController extends Controller
{
    public function upload(Request $request, $memoryId)
{
    $memoryId = (int) $memoryId;

    $memory = Memory::findOrFail($memoryId);

    $request->validate([
        'photos.*' => 'required|image|max:5120'
    ]);

    $uploadedPhotos = [];

    if ($request->hasFile('photos')) {
        foreach ($request->file('photos') as $index => $file) {
            $path = $file->store('memory_photos', 'public');

            $photo = MemoryPhoto::create([
                'memory_id' => $memory->id,
                'photo_url' => $path,
                'photo_order' => $index,
            ]);

            $uploadedPhotos[] = $photo;
        }
    }

    return response()->json([
        'success' => true,
        'data' => $uploadedPhotos
    ]);
}

    public function destroy(Request $request, int $photoId): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $photo = MemoryPhoto::query()
            ->whereHas('memory', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->findOrFail($photoId);

        Storage::disk('public')->delete($photo->photo_path);

        $photo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Photo deleted successfully.',
            'data' => null,
        ]);
    }
}