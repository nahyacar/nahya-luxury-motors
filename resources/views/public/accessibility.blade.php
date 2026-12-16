@extends('layouts.public')

@section('title', __('ui.a11y.statement_meta', ['name' => showroom_name()]))

@section('content')
    <section class="finance-hero">
        <div class="container">
            <h1>{{ __('ui.a11y.statement_title') }}</h1>
        </div>
    </section>

    <section class="section legal-section">
        <div class="container">
            <div class="legal-card">
                <p>{{ __('ui.a11y.statement_intro', ['name' => showroom_name()]) }}</p>

                <h2>{{ __('ui.a11y.statement_features_title') }}</h2>
                <p>{{ __('ui.a11y.statement_features') }}</p>

                <h2>{{ __('ui.a11y.statement_contact_title') }}</h2>
                <p>{{ __('ui.a11y.statement_contact', [
                    'name' => showroom_name(),
                    'phone' => showroom_contact('phone'),
                    'email' => showroom_contact('email'),
                ]) }}</p>

                <p class="muted">{{ __('ui.a11y.statement_note', ['year' => date('Y')]) }}</p>
            </div>
        </div>
    </section>
@endsection
