@extends('layouts.app')

@section('title', 'Trainee: ' . $trainee->full_name)

@section('breadcrumb')
    <a href="{{ route('supervisor.dashboard') }}">Dashboard</a>
    <span class="separator">/</span>
    <a href="{{ route('supervisor.trainees.index') }}">Trainees</a>
    <span class="separator">/</span>
    <span class="current">{{ $trainee->fname }}</span>
@endsection

@section('content')
<div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start;">
    <div>
        <h1 class="page-title">{{ $trainee->full_name }}</h1>
        <p class="page-subtitle">Performance evaluations and feedback</p>
    </div>
    @if($canEvaluate)
        <a href="{{ route('supervisor.evaluations.create', $trainee->id) }}" class="btn btn-primary">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="margin-right:8px; display:inline-block;"><path d="M12 4v16m8-8H4"/></svg>
            Add Evaluation
        </a>
    @else
        <div style="padding:12px 18px; border-radius:10px; background:var(--gray-50); color:var(--gray-700); font-weight:600;">
            Evaluation available only after OJT completion.
        </div>
    @endif
</div>

{{-- Trainee Info --}}
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:22px;">
    <div class="card">
        <div class="card-body" style="padding:16px 20px;">
            <div style="font-size:0.75rem; color:var(--gray-500); font-weight:600; text-transform:uppercase; margin-bottom:6px;">Student Number</div>
            <div style="font-size:1rem; font-weight:600; color:var(--gray-800);">{{ $trainee->ojtInfo?->student_number ?? '—' }}</div>
        </div>
    </div>
    <div class="card">
        <div class="card-body" style="padding:16px 20px;">
            <div style="font-size:0.75rem; color:var(--gray-500); font-weight:600; text-transform:uppercase; margin-bottom:6px;">Course</div>
            <div style="font-size:1rem; font-weight:600; color:var(--gray-800);">{{ $trainee->ojtInfo?->course ?? '—' }}</div>
        </div>
    </div>
    <div class="card">
        <div class="card-body" style="padding:16px 20px;">
            <div style="font-size:0.75rem; color:var(--gray-500); font-weight:600; text-transform:uppercase; margin-bottom:6px;">Company</div>
            <div style="font-size:1rem; font-weight:600; color:var(--gray-800);">{{ $trainee->ojtInfo?->company_name ?? '—' }}</div>
        </div>
    </div>
    <div class="card">
        <div class="card-body" style="padding:16px 20px;">
            <div style="font-size:0.75rem; color:var(--gray-500); font-weight:600; text-transform:uppercase; margin-bottom:6px;">Email</div>
            <div style="font-size:0.9rem; color:var(--primary); word-break:break-all;">{{ $trainee->email }}</div>
        </div>
    </div>
</div>

{{-- Average Ratings --}}
<div class="card" style="margin-bottom:22px;">
    <div class="card-header">
        <h2 class="card-title">Performance Ratings (Average)</h2>
    </div>
    <div class="card-body" style="padding:24px; display:grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap:20px;">
        <div style="text-align:center;">
            <div style="font-size:2.5rem; font-weight:800; color:var(--primary); margin-bottom:8px;">
                {{ number_format($avgRatings['technical_skills'] ?? 0, 1) }}/5
            </div>
            <div style="font-size:0.9rem; color:var(--gray-600); font-weight:500;">Technical Skills</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:2.5rem; font-weight:800; color:var(--info); margin-bottom:8px;">
                {{ number_format($avgRatings['communication'] ?? 0, 1) }}/5
            </div>
            <div style="font-size:0.9rem; color:var(--gray-600); font-weight:500;">Communication</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:2.5rem; font-weight:800; color:var(--success); margin-bottom:8px;">
                {{ number_format($avgRatings['teamwork'] ?? 0, 1) }}/5
            </div>
            <div style="font-size:0.9rem; color:var(--gray-600); font-weight:500;">Teamwork</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:2.5rem; font-weight:800; color:var(--warning); margin-bottom:8px;">
                {{ number_format($avgRatings['professionalism'] ?? 0, 1) }}/5
            </div>
            <div style="font-size:0.9rem; color:var(--gray-600); font-weight:500;">Professionalism</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:2.5rem; font-weight:800; color:var(--secondary); margin-bottom:8px;">
                {{ number_format($avgRatings['initiative'] ?? 0, 1) }}/5
            </div>
            <div style="font-size:0.9rem; color:var(--gray-600); font-weight:500;">Initiative</div>
        </div>
    </div>
</div>

@endsection
