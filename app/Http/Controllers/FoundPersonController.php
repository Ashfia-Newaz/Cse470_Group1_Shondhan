<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\FoundPerson;
use App\Models\MatchSuggestion;
use App\Services\ImageUploader;
use Illuminate\Http\Request;

// F7: Found Person Posts
// For people who were found but cannot identify themselves (lost child, elderly, injured).
class FoundPersonController extends Controller
{
    public const STATUSES = ['open', 'matched', 'closed'];
    public const GENDERS  = ['male', 'female', 'other', 'unknown'];

    public function index(Request $request)
    {
        $status = in_array($request->status, self::STATUSES, true) ? $request->status : 'open';

        $posts = FoundPerson::with('area')
            ->where('status', $status)
            ->when($request->filled('area'), fn ($q) => $q->where('area_id', $request->area))
            ->when($request->filled('gender'), fn ($q) => $q->where('gender', $request->gender))
            ->latest('found_at')
            ->paginate(10)
            ->withQueryString();

        return view('found-persons.index', [
            'posts'    => $posts,
            'areas'    => Area::orderBy('area_name')->get(),
            'status'   => $status,
            'statuses' => self::STATUSES,
            'genders'  => self::GENDERS,
        ]);
    }

    public function create()
    {
        return view('found-persons.form', [
            'post'    => null,
            'areas'   => Area::orderBy('area_name')->get(),
            'genders' => self::GENDERS,
        ]);
    }

    // Uses FoundPerson::createPost() from the class diagram
    public function store(Request $request)
    {
        $data = $this->validateForm($request, photoRequired: true);

        $data['photo'] = ImageUploader::store($request->file('photo'), 'found-persons');
        $post = FoundPerson::createPost($data, $request->user()->id);
        MatchSuggestion::matchFoundPerson($post); // F8: look for matching missing cases

        return redirect()->route('found-persons.show', $post)->with('success', 'Found person post published.');
    }

    public function show(FoundPerson $foundPerson)
    {
        $foundPerson->load(['area', 'reporter']);

        return view('found-persons.show', ['post' => $foundPerson]);
    }

    public function edit(Request $request, FoundPerson $foundPerson)
    {
        $this->onlyOwner($request, $foundPerson);

        return view('found-persons.form', [
            'post'     => $foundPerson,
            'areas'    => Area::orderBy('area_name')->get(),
            'genders'  => self::GENDERS,
            'statuses' => self::STATUSES,
        ]);
    }

    // Uses $post->updatePost() from the class diagram
    public function update(Request $request, FoundPerson $foundPerson)
    {
        $this->onlyOwner($request, $foundPerson);

        $data = $this->validateForm($request, photoRequired: false);
        $data += $request->validate(['status' => 'required|in:' . implode(',', self::STATUSES)]);

        if ($request->hasFile('photo')) {
            ImageUploader::delete($foundPerson->photo);
            $data['photo'] = ImageUploader::store($request->file('photo'), 'found-persons');
        } else {
            unset($data['photo']);
        }

        $foundPerson->updatePost($data);
        MatchSuggestion::matchFoundPerson($foundPerson); // F8: update the scores

        return redirect()->route('found-persons.show', $foundPerson)->with('success', 'Post updated.');
    }

    public function destroy(Request $request, FoundPerson $foundPerson)
    {
        $this->onlyOwner($request, $foundPerson);

        ImageUploader::delete($foundPerson->photo);
        $foundPerson->delete();

        return redirect()->route('found-persons.index')->with('success', 'Post deleted.');
    }

    private function validateForm(Request $request, bool $photoRequired): array
    {
        return $request->validate([
            'photo'             => ($photoRequired ? 'required|' : 'nullable|') . ImageUploader::RULE,
            'gender'            => 'required|in:' . implode(',', self::GENDERS),
            'estimated_age'     => 'nullable|integer|min:0|max:120',
            'identifying_marks' => 'nullable|string|max:255',
            'description'       => 'required|string|min:10|max:2000',
            'area_id'           => 'nullable|exists:areas,id',
            'found_location'    => 'required|string|max:255',
            'found_at'          => 'required|date|before_or_equal:now',
            'current_location'  => 'nullable|string|max:255',
        ], [
            'photo.required'           => 'A clear photo is required so families can recognise the person.',
            'found_at.before_or_equal' => 'The found time cannot be in the future.',
        ]);
    }

    // Admins can be added here once Member 4 adds roles (S2)
    private function onlyOwner(Request $request, FoundPerson $post): void
    {
        abort_unless($post->isReporter($request->user()), 403);
    }
}
