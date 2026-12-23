<div class="reading-copy" data-reading-copy>
    <span class="eyebrow memory-eyebrow">MEMORY {{ str_pad($memories->search(fn ($item) => $item['id'] === $memory['id']) + 1,2,'0',STR_PAD_LEFT) }} · {{ $story['chapter_titles'][$memory['id'] <= 5 ? 1 : ($memory['id'] <= 11 ? 2 : 3)] }}</span>
    <h2 class="scene-title" tabindex="-1">{{ $memory['title'] }}</h2>
    <div class="story-prose">@foreach($memory['paragraphs'] as $paragraph)<p style="--line:{{ min($loop->index,6) }}">{{ $paragraph }}</p>@endforeach</div>
</div>
