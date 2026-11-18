<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Community;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// F14: Area Communities and Discussions — community part
class CommunityController extends Controller
{
    // Main page: "your communities" on the left, all area communities on the right
    public function index(Request $request)
    {
        $user = $request->user();

        $myCommunities = $user
            ? Community::whereHas('members', fn ($q) => $q->where('user_id', $user->id))
                ->with('area')->withCount('members')->orderBy('name')->get()
            : collect();

        return view('communities.index', $this->sidebarData($request) + [
            'myCommunities' => $myCommunities,
        ]);
    }

    public function create()
    {
        return view('communities.create', ['areas' => Area::all()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:communities,name',
            'area_id' => 'required|exists:areas,id',
            'description' => 'nullable|string|max:1000',
        ]);

        $community = Community::create($data + ['created_by' => $request->user()->id]);
        $community->members()->attach($request->user()->id); // creator joins automatically

        return redirect()->route('communities.show', $community)
            ->with('success', 'Community created.');
    }

    // One community's discussion feed, with the area list beside it
    public function show(Request $request, Community $community)
    {
        $community->load('creator', 'area')->loadCount('members');

        return view('communities.show', $this->sidebarData($request) + [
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

    // Data for the "Area communities" sidebar, searchable by name or area (?q=Mirpur)
    private function sidebarData(Request $request): array
    {
        $user = $request->user();

        return [
            'allCommunities' => Community::query()
                ->filter($request->query('area'), $request->query('q'))
                ->with('area')
                ->withCount('members')
                ->orderBy('name')
                ->get(),
            'joinedIds' => $user ? DB::table('community_members')->where('user_id', $user->id)->pluck('community_id')->all() : [],
        ];
    }
}
