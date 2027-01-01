<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query()->with('uploader:id,name')->latest('id');

        if ($request->filled('search')) {
            $query->whereAny(['title', 'file_name', 'alt_text', 'caption', 'description'], 'like', '%'.$request->string('search').'%');
        }

        if ($request->input('type') === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        } elseif ($request->input('type') === 'pdf') {
            $query->where('mime_type', 'application/pdf');
        }

        $perPage = max(1, min(100, $request->integer('per_page', 20)));

        return MediaResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function store(StoreMediaRequest $request): MediaResource
    {
        $file = $request->file('file');
        $name = $file->getClientOriginalName();
        $mime = $file->getMimeType();
        $dimensions = str_starts_with($mime, 'image/') ? @getimagesize($file->getRealPath()) : null;
        if ($dimensions === false) {
            throw ValidationException::withMessages(['file' => 'Invalid image.']);
        }
        $path = $file->store('media/'.now()->format('Y/m'), 'public');
        abort_unless($path, 500, 'Unable to store the file.');

        try {
            $media = Media::query()->create([
                'uploaded_by' => $request->user()->id,
                'title' => mb_substr(pathinfo($name, PATHINFO_FILENAME) ?: $name, 0, 255),
                'file_name' => mb_substr($name, 0, 255),
                'path' => $path,
                'mime_type' => $mime,
                'size' => $file->getSize(),
                'width' => $dimensions[0] ?? null,
                'height' => $dimensions[1] ?? null,
            ]);
        } catch (Throwable $error) {
            Storage::disk('public')->delete($path);
            throw $error;
        }

        return new MediaResource($media->load('uploader:id,name'));
    }

    public function show(Media $media): MediaResource
    {
        return new MediaResource($media->load('uploader:id,name'));
    }

    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return $this->show($media);
    }

    public function destroy(Media $media): Response
    {
        abort_if($media->isInUse(), 409, 'This file is in use. Remove its references before deleting it.');
        abort_unless(Storage::disk('public')->delete($media->path), 500, 'Unable to delete the file.');
        $media->delete();

        return response()->noContent();
    }
}
