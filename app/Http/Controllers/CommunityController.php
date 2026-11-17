<?php

namespace App\Http\Controllers;

use App\Models\Community;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// F14: Area Communities and Discussions — community part
class CommunityController extends Controller
{
    // List communities, filtered by area and search text
    public function index(Request $request)
    {
        $communities = Community::query()
            ->filter($request->query('area'), $request->query('q'))
            ->withCount(['members', 'discussions'])
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('communities.index', [
            'communities' => $communities,
            'areas' => config('areas'),
        ]);
    }

    public function create()
    {
        return view('communities.create', ['areas' => config('areas')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:communities,name',
            'area' => ['required', Rule::in(config('areas'))],
            'description' => 'nullable|string|max:1000',
        ]);

        $community = Community::create($data + ['created_by' => $request->user()->id]);
        $community->members()->attach($request->user()->id); // creator joins automatically

        return redirect()->route('communities.show', $community)
            ->with('success', 'Community created.');
    }

    public function show(Request $request, Community $community)
    {
        $community->load('creator')->loadCount('members');

        return view('communities.show', [
            'community' => $community,
            'discussions' => $community->discussions()->with('author')->withCount('replies')->get(),
            'isMember' => $community->hasMember($request->user()),
        ]);
    }

    public function join(Request $request, Community $community)
    {
        // syncWithoutDetaching = add only if not already a member
        $community->members()->syncWithoutDetaching([$request->user()->id]);

        return back()->with('success', 'You joined '.$community->name.'.');
    }

    public function leave(Request $request, Community $community)
    {
        if ($community->isCreator($request->user())) {
            return back()->with('error', 'The creator cannot leave their own community.');
        }

        $community->members()->detach($request->user()->id);

        return back()->with('success', 'You left '.$community->name.'.');
    }

    public function destroy(Request $request, Community $community)
    {
        abort_unless($community->isCreator($request->user()), 403);

        $community->delete(); // discussions and replies are removed by cascade

        return redirect()->route('communities.index')->with('success', 'Community deleted.');
    }
}
