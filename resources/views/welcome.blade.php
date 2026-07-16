<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SchoolCare school helpdesk and grievance management platform">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main>
        <section class="schoolcare-hero min-vh-100 d-flex align-items-center py-5 text-white">
            <div class="container">
                <nav class="d-flex align-items-center justify-content-between mb-5" aria-label="Primary navigation">
                    <a class="d-inline-flex align-items-center gap-3 text-white text-decoration-none" href="{{ url('/') }}">
                        <span class="schoolcare-mark" aria-hidden="true">SC</span>
                        <span>
                            <strong class="d-block fs-4 lh-1">SchoolCare</strong>
                            <small class="text-white-50">Care. Connect. Resolve.</small>
                        </span>
                    </a>
                    <span class="badge rounded-pill border border-light-subtle bg-white bg-opacity-10 px-3 py-2">
                        Laravel {{ app()->version() }}
                    </span>
                </nav>

                <div class="row align-items-center gy-5">
                    <div class="col-lg-7">
                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis mb-3 px-3 py-2">
                            Multi-tenant school support platform
                        </span>
                        <h1 class="display-3 fw-bold mb-4">A safer, accountable way to support every school community.</h1>
                        <p class="lead text-white-50 mb-4 mw-75">
                            Manage grievances, helpdesk requests, incidents and communication with secure tenant isolation and a complete ticket history.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a class="btn btn-primary btn-lg px-4" href="#foundation">View foundation</a>
                            <a class="btn btn-outline-light btn-lg px-4" href="{{ url('/up') }}">System status</a>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card feature-card bg-white text-dark" id="foundation">
                            <div class="card-body p-4 p-xl-5">
                                <p class="text-uppercase small fw-semibold text-primary mb-2">Foundation ready</p>
                                <h2 class="h3 mb-4">SchoolCare MVP</h2>
                                <div class="vstack gap-4">
                                    <div class="d-flex gap-3">
                                        <span class="feature-icon" aria-hidden="true">01</span>
                                        <div><strong>Shared database tenancy</strong><p class="text-secondary small mb-0">Automatic, fail-closed school isolation.</p></div>
                                    </div>
                                    <div class="d-flex gap-3">
                                        <span class="feature-icon" aria-hidden="true">02</span>
                                        <div><strong>Controlled ticket lifecycle</strong><p class="text-secondary small mb-0">Audited transitions from intake to closure.</p></div>
                                    </div>
                                    <div class="d-flex gap-3">
                                        <span class="feature-icon" aria-hidden="true">03</span>
                                        <div><strong>Bootstrap interface</strong><p class="text-secondary small mb-0">Responsive components powered by Bootstrap 5.</p></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
