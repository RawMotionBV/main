@extends('layouts.marketing')

@section('title', 'How it works — ' . config('app.name'))
@section('meta_description', 'Learn how Galactic Commander seasonal rounds work: four-week campaigns, faction diplomacy, missions, mining, combat, and command progression.')
@section('canonical', rtrim(config('app.url'), '/') . '/how-it-works')

@section('content')
    @include('marketing.partials.hero', [
        'headline' => 'How Galactic Commander works',
        'subheadline' => 'A deeper look at seasonal rounds, factions, missions, and the economy that fuels your fleet.',
        'ctaLabel' => 'Join the current round',
        'compact' => true,
    ])

    <article class="mx-auto max-w-3xl px-4 pb-20 sm:px-6 lg:px-8">
        <div class="space-y-12 text-gc-secondary leading-relaxed">
            <section aria-labelledby="rounds">
                <h2 id="rounds" class="font-tactical text-2xl font-semibold text-gc-text">Seasonal round system</h2>
                <p class="mt-4">
                    The galaxy runs in <strong class="text-gc-text font-medium">seasonal rounds</strong>—typically four weeks of real time. Each round has a defined start, mid-season pressure, and a finale where standings matter. When the timer expires, the campaign concludes and a new round begins with a refreshed sector state.
                </p>
                <p class="mt-4 text-gc-muted">
                    That rhythm keeps the game fair for newcomers while rewarding veterans who understand faction timing and resource curves. You are always playing the same ruleset as everyone else in the active season.
                </p>
            </section>

            <section aria-labelledby="factions">
                <h2 id="factions" class="font-tactical text-2xl font-semibold text-gc-text">Factions and diplomacy</h2>
                <p class="mt-4">
                    Major factions control trade routes, intel, and military leverage. Through the diplomacy screen you improve or damage standing with each power. Higher reputation unlocks mission types, favors, and story beats; hostile relations can close doors—or paint a target on your hull.
                </p>
                <p class="mt-4 text-gc-muted">
                    There is rarely one “correct” ally for an entire round. Shifting politics and round events may encourage you to hedge bets or commit hard to a single bloc for end-season rewards.
                </p>
            </section>

            <section aria-labelledby="missions">
                <h2 id="missions" class="font-tactical text-2xl font-semibold text-gc-text">Missions</h2>
                <p class="mt-4">
                    Missions are timed operations you assign to ships. You choose a contract, commit a hull, and wait for resolution—or intervene when combat encounters appear. Payouts include credits, materials, and progression hooks that feed the rest of your campaign.
                </p>
                <p class="mt-4 text-gc-muted">
                    Fleet composition matters: damaged ships need repair before they are mission-ready. Balancing risk (harder missions, better loot) against downtime is a core commander skill.
                </p>
            </section>

            <section aria-labelledby="mining">
                <h2 id="mining" class="font-tactical text-2xl font-semibold text-gc-text">Mining and resources</h2>
                <p class="mt-4">
                    Asteroids and sector nodes provide ore and fuel for upgrades, travel, and upkeep. Mining actions consume time and sometimes ship capacity, so efficient commanders schedule extraction between missions rather than letting assets sit idle.
                </p>
                <p class="mt-4 text-gc-muted">
                    Running out of resources mid-round slows every other system. Treat mining as logistics, not a side quest—it funds your diplomacy gambits and military pushes.
                </p>
            </section>

            <section aria-labelledby="sectors">
                <h2 id="sectors" class="font-tactical text-2xl font-semibold text-gc-text">Sectors, combat, and travel</h2>
                <p class="mt-4">
                    The map is divided into sectors. Traveling opens new mining and mission opportunities but spreads your attention. Combat encounters—whether from missions or sector events—resolve through the battle system with outcomes that affect ship integrity and round standing.
                </p>
            </section>

            <section aria-labelledby="progression">
                <h2 id="progression" class="font-tactical text-2xl font-semibold text-gc-text">Command progression</h2>
                <p class="mt-4">
                    Your commander profile advances as you complete objectives, claim rewards, and survive the round. Daily rewards, briefings, and inbox messages keep you informed of world events that may require immediate decisions.
                </p>
                <p class="mt-4 text-gc-muted">
                    Progress persists across rounds even when the sector resets, so long-term planning—learning mission chains, faction quirks, and optimal mining loops—pays off season after season.
                </p>
            </section>
        </div>
    </article>

    @include('marketing.partials.cta-section', [
        'title' => 'Enlist for the active season',
        'body' => 'Create your account, open the command center, and follow the in-game guide for your first orders.',
    ])
@endsection
