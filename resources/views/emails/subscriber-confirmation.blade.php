@extends('emails.layout')

@section('title', $pageName)
@section('preheader', 'Confirm your subscription to '.$pageName)

@section('content')
    <p style="margin: 0 0 12px; font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #6366f1;">
        {{ $pageName }}
    </p>

    <h1 style="margin: 0 0 10px; font-size: 20px; line-height: 28px; color: #18181b;">
        One click to join
    </h1>

    <p style="margin: 0 0 20px; font-size: 15px; line-height: 24px; color: #3f3f46;">
        Please confirm that you want to receive news, offers and updates from
        {{ $pageName }}.
    </p>

    <p style="margin: 0 0 22px;">
        <a
            href="{{ $confirmationUrl }}"
            style="display: inline-block; padding: 11px 20px; border-radius: 8px; background: #4f46e5; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none;"
        >
            Confirm subscription
        </a>
    </p>

    <p style="margin: 0; font-size: 12px; line-height: 20px; color: #a1a1aa;">
        If you did not request this, you can ignore this email and you will not
        be subscribed.
    </p>
@endsection
