@extends('layouts.public')

@section('title', __('ui.legal.'.$page.'.meta', ['name' => showroom_name()]))

@section('content')
    <section class="finance-hero">
        <div class="container">
            <h1>{{ __('ui.legal.'.$page.'.title') }}</h1>
        </div>
    </section>

    <section class="section legal-section">
        <div class="container">
            <div class="legal-card">
                <p>{{ __('ui.legal.'.$page.'.intro', ['name' => showroom_name()]) }}</p>

                @foreach (['s1', 's2', 's3', 's4'] as $section)
                    <h2>{{ __('ui.legal.'.$page.'.'.$section.'_title') }}</h2>
                    <p>{{ __('ui.legal.'.$page.'.'.$section.'_body', [
                        'name' => showroom_name(),
                        'phone' => showroom_contact('phone'),
                        'email' => showroom_contact('email'),
                    ]) }}</p>
                @endforeach

                <p class="muted">{{ __('ui.legal.'.$page.'.note', ['year' => date('Y')]) }}</p>
            </div>
        </div>
    </section>
@endsection
