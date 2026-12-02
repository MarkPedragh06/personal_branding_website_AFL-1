@extends('components.layout')

@section('title', 'Edit Portfolio Project | Mark Maramis')

@section('content')
    <section class="mx-auto flex max-w-3xl flex-col gap-8 px-6 py-12">
        <a href="{{ route('portfolio.show', $portfolio) }}" class="self-start font-medium text-forest underline decoration-sage-deep underline-offset-4">
            Back To Project
        </a>
        <div class="flex flex-col gap-3">
            <h1 class="text-3xl font-bold tracking-tight text-forest-dark">Edit Portfolio Project</h1>
            <p class="text-muted">The URL slug will be updated from the project title when you save.</p>
        </div>
        @include('portfolio.form')
    </section>
@endsection
