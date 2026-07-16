@extends('frontend.layouts.app')

@section('title', 'School Helpdesk & Grievance Management')

@section('content')
<section class="hero" id="home">
    <div class="hero-glow hero-glow-one"></div><div class="hero-glow hero-glow-two"></div>
    <div class="container position-relative"><div class="row align-items-center g-5">
        <div class="col-lg-5">
            <span class="eyebrow"><i class="bi bi-stars"></i> All-in-One School Helpdesk Solution</span>
            <h1>Resolve Issues.<br>Improve Communication.<br><span>Build a Better School.</span></h1>
            <p class="hero-copy">SchoolCare helps schools manage grievances, service requests, incidents, suggestions and more — all in one smart platform.</p>
            <div class="hero-actions"><a class="btn btn-primary btn-lg" href="#contact">Book a Free Demo <i class="bi bi-arrow-right"></i></a><a class="btn btn-ghost btn-lg" href="#features"><i class="bi bi-play-circle"></i> View Features</a></div>
            <div class="hero-points"><span><i class="bi bi-check-circle-fill"></i>No credit card</span><span><i class="bi bi-check-circle-fill"></i>Quick setup</span><span><i class="bi bi-check-circle-fill"></i>Role-based access</span></div>
        </div>
        <div class="col-lg-7"><div class="dashboard-frame"><div class="browser-bar"><span></span><span></span><span></span><small>app.schoolcare.test/dashboard</small></div><img src="{{ asset('images/frontend/dashboard-preview.png') }}" alt="SchoolCare dashboard preview"></div></div>
    </div></div>
</section>

<div class="trust-strip"><div class="container"><div class="trust-grid">
    @foreach ([['bi-shield-check','Trusted by Schools','Built for growing institutions'],['bi-lock','Secure & Reliable','Tenant-aware data access'],['bi-lightning','Easy to Use','Simple for every role'],['bi-clock','Saves Time','Automate and streamline'],['bi-people','Better Collaboration','Connect every stakeholder']] as [$icon,$title,$copy])
        <div class="trust-item"><i class="bi {{ $icon }}"></i><div><strong>{{ $title }}</strong><small>{{ $copy }}</small></div></div>
    @endforeach
</div></div></div>

<section class="section" id="features"><div class="container">
    <div class="section-heading text-center"><span class="kicker">Everything you need</span><h2>Powerful Modules for Every Need</h2><p>One connected platform for the day-to-day issues that shape your school community.</p></div>
    <div class="row g-4">@foreach ($features as $feature)<div class="col-md-6 col-lg-4"><article class="feature-card"><span class="feature-icon {{ $feature['tone'] }}"><i class="bi {{ $feature['icon'] }}"></i></span><h3>{{ $feature['title'] }}</h3><p>{{ $feature['copy'] }}</p><a href="#contact">Learn more <i class="bi bi-arrow-right"></i></a></article></div>@endforeach</div>
</div></section>

<section class="section solutions" id="solutions"><div class="container"><div class="row align-items-center g-5">
    <div class="col-lg-6"><div class="solution-panel"><div class="solution-center"><i class="bi bi-buildings"></i><strong>One Connected School</strong><small>Every request, role and resolution in one place</small></div><div class="mini-card mini-one"><i class="bi bi-person-heart"></i> Parents</div><div class="mini-card mini-two"><i class="bi bi-mortarboard"></i> Students</div><div class="mini-card mini-three"><i class="bi bi-person-workspace"></i> Staff</div></div></div>
    <div class="col-lg-6" id="about"><span class="kicker">Built for the whole community</span><h2 class="display-title">Empowering Schools.<br>Engaging Communities.</h2><p class="section-copy">SchoolCare connects parents, students, teachers and staff on one unified platform while keeping responsibilities and information clear.</p><div class="role-list"><div><i class="bi bi-diagram-3"></i><span><strong>Smart routing</strong><small>Send each request to the right department automatically.</small></span></div><div><i class="bi bi-bell"></i><span><strong>Real-time updates</strong><small>Keep requesters informed from submission to resolution.</small></span></div><div><i class="bi bi-graph-up-arrow"></i><span><strong>Actionable insights</strong><small>See service trends, SLA risk and recurring concerns.</small></span></div></div></div>
</div></div></section>

<section class="section how-it-works"><div class="container"><div class="section-heading text-center"><span class="kicker">Simple from day one</span><h2>From Concern to Resolution</h2></div><div class="steps">@foreach ([['01','Submit','Choose a request type and explain the issue.'],['02','Route','SchoolCare assigns the right team and SLA.'],['03','Collaborate','Stakeholders add updates in one clear thread.'],['04','Resolve','Close the loop and measure the outcome.']] as [$number,$title,$copy])<div class="step"><span>STEP {{ $number }}</span><h3>{{ $title }}</h3><p>{{ $copy }}</p></div>@endforeach</div></div></section>

<section class="section pricing" id="pricing"><div class="container"><div class="section-heading text-center"><span class="kicker">Plans that grow with you</span><h2>Simple, Transparent Pricing</h2><p>Choose a plan based on your school size. Upgrade whenever you need.</p><div class="billing-toggle" role="group" aria-label="Billing period"><button class="active" type="button" data-billing="monthly">Monthly</button><button type="button" data-billing="yearly">Yearly <span>Save 20%</span></button></div></div>
    <div class="row g-4 justify-content-center">@foreach ($plans as $plan)<div class="col-md-6 col-lg-4"><article class="price-card {{ $plan['popular'] ? 'popular' : '' }}">@if($plan['popular'])<span class="popular-label">Most Popular</span>@endif<h3>{{ $plan['name'] }}</h3><p>{{ $plan['description'] }}</p><div class="price"><span>$</span><strong data-price data-monthly="{{ $plan['monthly'] }}" data-yearly="{{ $plan['yearly'] }}">{{ $plan['monthly'] }}</strong><small>/month</small></div><p class="billing-note" data-billing-note>Billed monthly</p><div class="student-limit">{{ $plan['limit'] }}</div><ul>@foreach($plan['features'] as $item)<li><i class="bi bi-check-circle-fill"></i>{{ $item }}</li>@endforeach</ul><a class="btn {{ $plan['popular'] ? 'btn-primary' : 'btn-outline-primary' }}" href="#contact">Start with {{ $plan['name'] }}</a></article></div>@endforeach</div>
</div></section>

<section class="section testimonials"><div class="container"><div class="section-heading text-center"><span class="kicker">Trusted partnership</span><h2>Built Around Real School Needs</h2></div><div class="row g-4">@foreach($testimonials as $testimonial)<div class="col-lg-4"><blockquote><div class="stars">★★★★★</div><p>“{{ $testimonial['quote'] }}”</p><footer><span>{{ $testimonial['name'] }}</span><small>{{ $testimonial['role'] }}</small></footer></blockquote></div>@endforeach</div></div></section>

<section class="section faq" id="faq"><div class="container faq-container"><div class="section-heading text-center"><span class="kicker">Questions answered</span><h2>Frequently Asked Questions</h2></div><div class="faq-list">@foreach($faqs as $faq)<details><summary>{{ $faq['question'] }} <i class="bi bi-plus-lg"></i></summary><p>{{ $faq['answer'] }}</p></details>@endforeach</div></div></section>

<section class="section contact" id="contact"><div class="container"><div class="cta-card"><div><span class="eyebrow">Ready when you are</span><h2>Build a More Responsive School</h2><p>See how SchoolCare can bring every concern, service request and resolution into one simple workflow.</p></div><div class="cta-actions"><a class="btn btn-light btn-lg" href="{{ route('register') }}">Start Free Trial <i class="bi bi-arrow-right"></i></a><small>14 days free. No credit card required.</small></div></div></div></section>
@endsection
