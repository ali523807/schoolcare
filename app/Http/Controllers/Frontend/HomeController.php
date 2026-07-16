<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('frontend.home', [
            'features' => $this->features(),
            'plans' => $this->plans(),
            'testimonials' => $this->testimonials(),
            'faqs' => $this->faqs(),
        ]);
    }

    private function features(): array
    {
        return [
            ['icon' => 'bi-shield-check', 'tone' => 'tone-1', 'title' => 'Grievance Management', 'copy' => 'Raise, route and track grievances with complete transparency and accountability.'],
            ['icon' => 'bi-tools', 'tone' => 'tone-2', 'title' => 'Helpdesk & Service Requests', 'copy' => 'Report facility and IT issues and get them resolved quickly with clear ownership.'],
            ['icon' => 'bi-exclamation-triangle', 'tone' => 'tone-3', 'title' => 'Incident Reporting', 'copy' => 'Report incidents securely and ensure student safety with proper follow-up.'],
            ['icon' => 'bi-stars', 'tone' => 'tone-4', 'title' => 'Suggestions & Appreciations', 'copy' => 'Share ideas and recognize staff efforts to build a positive school community.'],
            ['icon' => 'bi-bag-check', 'tone' => 'tone-1', 'title' => 'Lost & Found', 'copy' => 'Report lost items and reunite them with students through one searchable workflow.'],
            ['icon' => 'bi-bar-chart', 'tone' => 'tone-2', 'title' => 'Reports & Analytics', 'copy' => 'Track service quality, response time and recurring issues with useful dashboards.'],
        ];
    }

    private function plans(): array
    {
        return [
            ['name' => 'Starter', 'description' => 'For small schools starting their service journey.', 'monthly' => 49, 'yearly' => 39, 'limit' => 'Up to 500 students', 'popular' => false, 'features' => ['Core ticket modules', 'Email notifications', 'Standard reports', 'Knowledge base']],
            ['name' => 'Growth', 'description' => 'For growing schools that need stronger workflows.', 'monthly' => 99, 'yearly' => 79, 'limit' => 'Up to 1,500 students', 'popular' => true, 'features' => ['Everything in Starter', 'SLA automation', 'Advanced analytics', 'Priority support']],
            ['name' => 'Enterprise', 'description' => 'For school groups with advanced requirements.', 'monthly' => 199, 'yearly' => 159, 'limit' => 'Unlimited students', 'popular' => false, 'features' => ['Everything in Growth', 'Multiple campuses', 'Custom roles and branding', 'Dedicated success manager']],
        ];
    }

    private function testimonials(): array
    {
        return [
            ['quote' => 'SchoolCare gave our parents a clear, trusted way to raise concerns and helped our team respond much faster.', 'name' => 'Rohit Sharma', 'role' => 'Principal, Greenfield International School'],
            ['quote' => 'We finally have one place for IT requests, incidents and student welfare cases. Nothing gets lost in chats anymore.', 'name' => 'Neha Verma', 'role' => 'Academic Coordinator'],
            ['quote' => 'The reports make recurring issues visible, so leadership can fix root causes instead of chasing individual messages.', 'name' => 'Amit Kumar', 'role' => 'School Administrator'],
        ];
    }

    private function faqs(): array
    {
        return [
            ['question' => 'Is each school\'s data kept separate?', 'answer' => 'Yes. SchoolCare uses tenant-aware access controls so every query and user session is scoped to the correct school.'],
            ['question' => 'Can parents and students submit tickets?', 'answer' => 'Yes. Schools can enable portals for parents, students, teachers and staff with role-specific access.'],
            ['question' => 'Can we start with one campus and grow later?', 'answer' => 'Yes. Plans can be upgraded as enrolment, teams and campuses grow without moving your data.'],
            ['question' => 'Does SchoolCare work on mobile?', 'answer' => 'The web interface is responsive and works on modern phones, tablets and desktop browsers.'],
        ];
    }
}
