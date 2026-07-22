<footer class="mt-16 border-t border-gc-border bg-gc-s1/80">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-1">
                <p class="font-tactical text-lg font-semibold text-gc-text">{{ config('app.name') }}</p>
                <p class="mt-2 text-sm text-gc-muted max-w-xs">
                    Browser-based sci-fi strategy. Command your fleet through seasonal four-week galactic rounds.
                </p>
            </div>
            <div>
                <h2 class="gc-label-tactical text-gc-muted">Game</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ route('marketing.home') }}" class="text-gc-secondary hover:text-gc-accent">Home</a></li>
                    <li><a href="{{ route('marketing.how-it-works') }}" class="text-gc-secondary hover:text-gc-accent">How it works</a></li>
                    <li><a href="{{ route('news.index') }}" class="text-gc-secondary hover:text-gc-accent">News</a></li>
                    @auth
                        <li><a href="{{ route('dashboard') }}" class="text-gc-secondary hover:text-gc-accent">Command center</a></li>
                    @endauth
                </ul>
            </div>
            <div>
                <h2 class="gc-label-tactical text-gc-muted">Account</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @guest
                        <li><a href="{{ route('register') }}" class="text-gc-secondary hover:text-gc-accent">Create account</a></li>
                        <li><a href="{{ route('login') }}" class="text-gc-secondary hover:text-gc-accent">Log in</a></li>
                    @else
                        <li><a href="{{ route('dashboard') }}" class="text-gc-secondary hover:text-gc-accent">Play Now</a></li>
                    @endguest
                </ul>
            </div>
            <div>
                <h2 class="gc-label-tactical text-gc-muted">Support</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @auth
                        @if (Route::has('onboarding.guide'))
                            <li><a href="{{ route('onboarding.guide') }}" class="text-gc-secondary hover:text-gc-accent">Help &amp; guide</a></li>
                        @endif
                        @if (Route::has('changelog'))
                            <li><a href="{{ route('changelog') }}" class="text-gc-secondary hover:text-gc-accent">Changelog</a></li>
                        @endif
                        @if (Route::has('support.create'))
                            <li><a href="{{ route('support.create') }}" class="text-gc-secondary hover:text-gc-accent">Submit a ticket</a></li>
                        @endif
                    @else
                        <li><a href="{{ route('marketing.how-it-works') }}" class="text-gc-secondary hover:text-gc-accent">Getting started</a></li>
                        <li><a href="{{ route('login') }}" class="text-gc-secondary hover:text-gc-accent">Log in for help</a></li>
                    @endauth
                </ul>
            </div>
        </div>
        <p class="mt-10 border-t border-gc-border pt-6 text-center text-xs text-gc-muted">
            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>
</footer>
