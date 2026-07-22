@extends('layouts.marketing')

@section('title', config('app.name') . ' — Command the galaxy in seasonal strategy rounds')
@section('meta_description', 'Galactic Commander is a browser sci-fi strategy game. Lead your fleet through four-week seasonal rounds—choose factions, run missions, mine resources, and climb the command ladder.')
@section('canonical', rtrim(config('app.url'), '/') . '/')

@section('content')
    @include('marketing.partials.hero', [
        'headline' => 'Command the galaxy. One round at a time.',
        'subheadline' => 'Galactic Commander is a browser-based sci-fi strategy game built around four-week seasonal rounds. Build power, pick your allegiances, and compete before the sector resets.',
        'ctaLabel' => 'Start your command',
        'ctaSecondaryLabel' => 'How it works',
        'ctaSecondaryHref' => route('marketing.how-it-works'),
    ])

    <section class="py-12 sm:py-16 border-t border-gc-border/60" aria-labelledby="what-is-it">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <h2 id="what-is-it" class="font-tactical text-3xl font-semibold text-gc-text">What is Galactic Commander?</h2>
                <p class="mt-4 text-gc-secondary leading-relaxed">
                    You are a fleet commander in a contested star sector. Each <strong class="font-medium text-gc-text">seasonal round</strong> runs for roughly four weeks: mine asteroids, complete missions, manage diplomacy with major factions, and fight when the situation demands it. When the round ends, standings are recorded and a fresh campaign begins—so every season is a new chance to dominate.
                </p>
                <p class="mt-4 text-gc-muted leading-relaxed">
                    No downloads, no install—just log in from your browser and issue orders from your command center. Perfect for players who want depth without a second job.
                </p>
            </div>
        </div>
    </section>

    @include('marketing.partials.feature-grid', [
        'title' => 'Core systems',
        'subtitle' => 'Five pillars that define every round.',
        'features' => [
            [
                'title' => 'Seasonal rounds',
                'description' => 'Four-week campaigns with clear start and end dates. Push hard while the clock runs—then regroup when the galaxy resets for the next season.',
            ],
            [
                'title' => 'Factions & diplomacy',
                'description' => 'Align with powerful factions or play them against each other. Reputation opens missions, trade, and strategic options rivals cannot access.',
            ],
            [
                'title' => 'Missions',
                'description' => 'Deploy ships on timed operations—from recon to combat. Success brings credits, intel, and progression; failure costs hull and momentum.',
            ],
            [
                'title' => 'Mining & economy',
                'description' => 'Strip asteroids and sectors for ore and fuel. Balance extraction with fleet upkeep so you can afford the next jump and the next fight.',
            ],
            [
                'title' => 'Command progression',
                'description' => 'Earn ranks, unlock capabilities, and grow your operational reach. Veterans enter each new round with knowledge; rookies catch up through smart play.',
            ],
        ],
    ])

    <section class="py-16 sm:py-20 border-t border-gc-border/60" aria-labelledby="how-to-play">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <h2 id="how-to-play" class="font-tactical text-3xl font-semibold text-gc-text text-center">How to play in four steps</h2>
            <ol class="mt-12 grid gap-8 md:grid-cols-2 lg:grid-cols-4">
                <li class="relative rounded-lg gc-marketing-card">
                    <span class="font-tactical text-4xl font-bold text-gc-accent/40" aria-hidden="true">01</span>
                    <h3 class="mt-2 font-tactical text-lg font-semibold text-gc-text">Enlist</h3>
                    <p class="mt-2 text-sm text-gc-muted">Create your commander account and enter the active round from your dashboard.</p>
                </li>
                <li class="relative rounded-lg gc-marketing-card">
                    <span class="font-tactical text-4xl font-bold text-gc-accent/40" aria-hidden="true">02</span>
                    <h3 class="mt-2 font-tactical text-lg font-semibold text-gc-text">Establish</h3>
                    <p class="mt-2 text-sm text-gc-muted">Mine resources, repair your ships, and choose which faction relationships to pursue first.</p>
                </li>
                <li class="relative rounded-lg gc-marketing-card">
                    <span class="font-tactical text-4xl font-bold text-gc-accent/40" aria-hidden="true">03</span>
                    <h3 class="mt-2 font-tactical text-lg font-semibold text-gc-text">Operate</h3>
                    <p class="mt-2 text-sm text-gc-muted">Run missions, travel between sectors, and respond to briefings as the round narrative unfolds.</p>
                </li>
                <li class="relative rounded-lg gc-marketing-card">
                    <span class="font-tactical text-4xl font-bold text-gc-accent/40" aria-hidden="true">04</span>
                    <h3 class="mt-2 font-tactical text-lg font-semibold text-gc-text">Dominate</h3>
                    <p class="mt-2 text-sm text-gc-muted">Climb standings before the season ends—then return sharper when the next round opens.</p>
                </li>
            </ol>
            <p class="mt-10 text-center">
                <a href="{{ route('marketing.how-it-works') }}" class="text-gc-accent hover:text-gc-accent-hover font-medium">Full round guide &rarr;</a>
            </p>
        </div>
    </section>

    @include('marketing.partials.cta-section')

    <section class="py-16 sm:py-20 border-t border-gc-border/60" aria-labelledby="faq">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <h2 id="faq" class="font-tactical text-3xl font-semibold text-gc-text text-center">Common questions</h2>
            <dl class="mt-10 space-y-8">
                <div>
                    <dt class="font-tactical text-lg font-semibold text-gc-accent">How long is a round?</dt>
                    <dd class="mt-2 text-gc-muted">Seasons are designed around four-week campaigns. Dates are shown in-game so you can plan pushes and downtime.</dd>
                </div>
                <div>
                    <dt class="font-tactical text-lg font-semibold text-gc-accent">Do I need to play every day?</dt>
                    <dd class="mt-2 text-gc-muted">No—but checking in regularly helps you finish missions on time and capitalize on round events. Sessions can be short tactical check-ins or longer planning nights.</dd>
                </div>
                <div>
                    <dt class="font-tactical text-lg font-semibold text-gc-accent">Is it free to play?</dt>
                    <dd class="mt-2 text-gc-muted">Create an account and join the current round from your browser. Sign up takes minutes; your command center walks you through the basics.</dd>
                </div>
                <div>
                    <dt class="font-tactical text-lg font-semibold text-gc-accent">What happens when a round ends?</dt>
                    <dd class="mt-2 text-gc-muted">The sector resets for a new season. Your account and commander progression carry forward so experience matters across rounds.</dd>
                </div>
            </dl>
        </div>
    </section>
@endsection
