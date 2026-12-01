<section class="auto-hero">
    <div>
        <p class="auto-kicker">Auto replies</p>
        <h2>Respond faster without an agent</h2>
        <p>Keywords fire first. If nothing matches, the start flow greets the customer.</p>
    </div>
    <div class="auto-stats">
        <article><span>Keywords</span><strong>{{ $keywordCount }}</strong></article>
        <article><span>Active flows</span><strong>{{ $flowCount }}</strong></article>
        <article><span>Start flow</span><strong>{{ $startName }}</strong></article>
    </div>
</section>
<p class="card auto-note">Keywords and flows apply to <strong>{{ $currentMerchant->name }}</strong>.</p>
<nav class="auto-tabs" aria-label="Auto replies">
    <a class="{{ $tab === 'keywords' ? 'active' : '' }}" href="{{ route('bot.index') }}">Keywords <span>{{ $keywordCount }}</span></a>
    <a class="{{ $tab === 'flows' ? 'active' : '' }}" href="{{ route('flows.index') }}">Chat flows <span>{{ $flowCount }}</span></a>
</nav>
