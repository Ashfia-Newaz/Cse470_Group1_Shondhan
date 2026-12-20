{{-- F5: one approved story. Needs $story. --}}
<article class="card stack">
    <a href="{{ route('stories.show', $story) }}" class="item-title">{{ $story->title }}</a>
    <span class="muted">{{ $story->missingCase->full_name }} · {{ $story->missingCase->area->area_name ?? 'Unknown area' }}</span>
    <p>{{ \Illuminate\Support\Str::limit($story->content, 140) }}</p>
</article>
