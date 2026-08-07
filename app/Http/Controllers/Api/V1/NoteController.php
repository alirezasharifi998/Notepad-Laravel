<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreNoteRequest;
use App\Http\Requests\Api\V1\UpdateNoteRequest;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;


class NoteController extends Controller
{
    use AuthorizesRequests;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // latest --> order by created_at
        $notes = $request->user()->notes()->latest()->get();

        return $notes;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreNoteRequest $request)
    {

        $validated = $request->validated();
        $note = $request->user()->notes()->create($validated);

        return response()->json([
            'message' => 'Note Successfully created',
            'data' => $note,
        ], 201); // 201 created 
    }

    /**
     * Display the specified resource.
     */
    public function show(Note $note)
    {
        $this->authorize('view', $note);
        return $note;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateNoteRequest $request, Note $note)
    {
        $this->authorize('update', $note);
        $validated = $request->validated();
        $note->update($validated);

        return response()->json([
            'message' => 'Note Updated Successfully',
            'date' => $note,
        ], 200); // 200 OK
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Note $note)
    {
        // TODO: Add existence checking 
        $this->authorize('delete', $note);
        $note->delete();

        return response()->json(['message' => 'Note deleted successfully'], 200); // 200 OK
    }
}
