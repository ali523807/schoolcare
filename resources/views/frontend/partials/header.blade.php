<header class="site-header sticky-top">
    <div class="container navbar-wrap">
        <a class="brand" href="{{ route('frontend.home') }}" aria-label="SchoolCare home">
            <span class="brand-mark"><i class="bi bi-shield-check"></i></span>
            <span><strong>SchoolCare</strong><small>Care. Connect. Resolve.</small></span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" data-menu-toggle>
            <i class="bi bi-list"></i>
        </button>
        <nav class="nav-content" data-menu>
            <div class="nav-links">
                <a href="#home">Home</a><a href="#features">Features</a><a href="#solutions">Solutions</a>
                <a href="#pricing">Pricing</a><a href="#about">About Us</a><a href="#contact">Contact</a>
            </div>
            <div class="nav-actions">
                <a class="btn btn-outline-primary" href="{{ route('login') }}">Login</a>
                <a class="btn btn-primary" href="#contact">Book a Demo</a>
            </div>
        </nav>
    </div>
</header>
