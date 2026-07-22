<header class="sticky top-0 z-40 border-b border-gc-border/80 bg-gc-bg/90 backdrop-blur-sm">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
        <a href="{{ route('marketing.home') }}" class="flex items-center gap-2 font-tactical text-lg font-semibold tracking-wide text-gc-text hover:text-gc-accent transition-colors">
            <x-application-logo class="h-8 w-8 shrink-0 text-gc-accent" />
            <span>{{ config('app.name') }}</span>
        </a>

        <nav class="flex items-center gap-2 sm:gap-4 text-sm" aria-label="Primary">
            <a href="{{ route('marketing.how-it-works') }}" class="hidden sm:inline text-gc-secondary hover:text-gc-text transition-colors px-2 py-1">
                How it works
            </a>
            <a href="{{ route('news.index') }}" class="hidden sm:inline text-gc-secondary hover:text-gc-text transition-colors px-2 py-1">
                News
            </a>
            @guest
                <a href="{{ route('login') }}" class="text-gc-secondary hover:text-gc-text transition-colors px-2 py-1">
                    Log in
                </a>
                <a href="{{ route('register') }}" class="gc-btn-nav hidden sm:inline-flex">
                    Sign up
                </a>
                <a href="{{ route('register') }}" class="gc-btn-nav-primary">
                    Play Now
                </a>
            @else
                <a href="{{ route('dashboard') }}" class="gc-btn-nav-primary">
                    Play Now
                </a>
            @endguest
        </nav>
    </div>
</header>
