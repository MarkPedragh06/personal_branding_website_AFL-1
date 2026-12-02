@extends('components.layout')

@section('title', 'Create Portfolio Project | Mark Maramis')

@section('content')
    <section class="mx-auto flex max-w-3xl flex-col gap-8 px-6 py-12">
        <a href="{{ route('portfolio.index') }}" class="self-start font-medium text-forest underline decoration-sage-deep underline-offset-4">
            Back To Portfolio
        </a>
        <div class="flex flex-col gap-3">
            <h1 class="text-3xl font-bold tracking-tight text-forest-dark">Create Portfolio Project</h1>
            <p class="text-muted">The URL slug is generated from the project title when you save.</p>
        </div>
        @include('portfolio.form')
    </section>
@endsection
