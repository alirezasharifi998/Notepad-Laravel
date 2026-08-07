<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class NoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->when(
                $request->routeIs('*.notes.index'),
                fn() => $this->description ? Str::limit($this->description, 50) : null,
                fn() => $this->description,
            ),
            'status' => $this->status,
            'created_at' => $this->created_at->format('M d, Y - H:i'),
            'updated_at' => $this->when(!$request->routeIs('*.notes.store'), $this->updated_at->diffForHumans()),
            'user' => $this->when(
                !$request->routeIs('*.notes.index'),
                fn() => [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                ],
            )
        ];
    }
}
