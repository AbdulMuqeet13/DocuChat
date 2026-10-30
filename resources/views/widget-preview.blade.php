<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $workspace->name }} · Sample website</title>
    {{-- Deliberately independent of the app's CSS, like a real customer website. --}}
    <style>
        :root { --brand: {{ $workspace->brand_color }}; --on-brand: {{ $foreground }}; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Georgia, 'Times New Roman', serif; color: #1f2937; background: #fbfaf7; }
        a { color: inherit; }
        .preview-bar { background: #111827; color: #e5e7eb; font: 13px/1.4 system-ui, sans-serif; padding: 10px 20px; display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
        .preview-bar a { color: #fff; font-weight: 600; }
        .container { max-width: 1080px; margin: 0 auto; padding: 0 24px; }
        header.site { display: flex; align-items: center; justify-content: space-between; padding: 22px 0; }
        .logo { display: flex; align-items: center; gap: 10px; font-size: 22px; font-weight: 700; letter-spacing: -0.02em; }
        .logo-mark { width: 36px; height: 36px; border-radius: 8px; background: var(--brand); color: var(--on-brand); display: grid; place-items: center; font-family: system-ui, sans-serif; overflow: hidden; }
        .logo-mark img { width: 100%; height: 100%; object-fit: contain; background: #fff; }
        nav.site a { margin-left: 24px; text-decoration: none; font-family: system-ui, sans-serif; font-size: 15px; color: #4b5563; }
        .hero { padding: 72px 0 88px; display: grid; grid-template-columns: 1.2fr 1fr; gap: 48px; align-items: center; }
        .hero h1 { font-size: clamp(36px, 5vw, 56px); line-height: 1.05; margin: 0 0 20px; letter-spacing: -0.03em; }
        .hero p { font-size: 19px; line-height: 1.6; color: #4b5563; margin: 0 0 28px; }
        .button { display: inline-block; background: var(--brand); color: var(--on-brand); padding: 14px 24px; border-radius: 999px; text-decoration: none; font-family: system-ui, sans-serif; font-weight: 600; }
        .hero-card { background: #fff; border-radius: 20px; padding: 28px; box-shadow: 0 20px 50px -20px rgba(0,0,0,.25); border-top: 6px solid var(--brand); font-family: system-ui, sans-serif; }
        .hero-card h3 { margin: 0 0 12px; font-size: 16px; }
        .hero-card li { margin: 8px 0; color: #4b5563; font-size: 15px; }
        section.features { background: #fff; padding: 72px 0; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
        .feature { padding: 28px; border-radius: 16px; background: #fbfaf7; }
        .feature h3 { margin: 0 0 8px; font-size: 20px; }
        .feature p { margin: 0; color: #4b5563; line-height: 1.6; font-family: system-ui, sans-serif; font-size: 15px; }
        .dot { width: 10px; height: 10px; border-radius: 50%; background: var(--brand); margin-bottom: 16px; }
        footer.site { padding: 48px 0; color: #6b7280; font-family: system-ui, sans-serif; font-size: 14px; }
        @media (max-width: 760px) { .hero, .grid { grid-template-columns: 1fr; } nav.site { display: none; } }
    </style>
</head>
<body>
    <div class="preview-bar">
        <span>Sample website: this is how the {{ $workspace->assistant_name }} widget appears on a client's site. Click the chat bubble.</span>
        <a href="{{ route('workspaces.widget.edit', $workspace) }}">← Back to widget settings</a>
    </div>

    <div class="container">
        <header class="site">
            <div class="logo">
                <span class="logo-mark">
                    @if ($workspace->logo_url)
                        <img src="{{ $workspace->logo_url }}" alt="">
                    @else
                        {{ mb_substr($workspace->name, 0, 1) }}
                    @endif
                </span>
                {{ $workspace->name }}
            </div>
            <nav class="site">
                <a href="#">Services</a>
                <a href="#">Pricing</a>
                <a href="#">About us</a>
                <a href="#">Contact</a>
            </nav>
        </header>

        <section class="hero">
            <div>
                <h1>Answers when you need them, from people who care.</h1>
                <p>{{ $workspace->name }} has helped our community for years. Have a question about our services, prices or policies? Ask our assistant any time, day or night.</p>
                <a class="button" href="#">Book an appointment</a>
            </div>
            <div class="hero-card">
                <h3>Popular questions</h3>
                <ul>
                    @forelse ($starterQuestions as $question)
                        <li>{{ $question }}</li>
                    @empty
                        <li>What services do you offer?</li>
                        <li>How much does it cost?</li>
                        <li>How do I get in touch?</li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>

    <section class="features">
        <div class="container grid">
            <div class="feature"><div class="dot"></div><h3>Experienced team</h3><p>Qualified professionals who explain things clearly and take the time to listen.</p></div>
            <div class="feature"><div class="dot"></div><h3>Transparent pricing</h3><p>No surprises. You will always know what to expect before we begin.</p></div>
            <div class="feature"><div class="dot"></div><h3>Always available</h3><p>Our online assistant answers common questions instantly, 24 hours a day.</p></div>
        </div>
    </section>

    <div class="container">
        <footer class="site">© {{ now()->year }} {{ $workspace->name }}. A fictional website for demonstration purposes.</footer>
    </div>

    <script src="{{ route('widget.script') }}" data-key="{{ $workspace->public_key }}" async></script>
</body>
</html>
