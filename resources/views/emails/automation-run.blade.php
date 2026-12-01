@extends('emails.layout')

@section('title', $pageName)
@section('preheader', $tool.' automation ran for '.($contact ?? 'a contact'))

@section('content')
    <p style="margin: 0 0 12px; font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #6366f1;">
        {{ $pageName }} · {{ $tool }}
    </p>

    <h1 style="margin: 0 0 8px; font-size: 20px; line-height: 28px; color: #18181b;">
        {{ $automation }} automation ran
    </h1>

    <p style="margin: 0 0 16px; font-size: 15px; line-height: 24px; color: #3f3f46;">
        A message was sent automatically
        @if ($contact)
            to <strong>{{ $contact }}</strong>
        @endif
        on {{ $tool }}.
    </p>

    @if (filled($detail))
        <div style="margin: 0 0 16px; padding: 12px 14px; border-left: 3px solid #6366f1; background: #f4f4f5; font-size: 14px; line-height: 22px; color: #3f3f46;">
            {{ $detail }}
        </div>
    @endif

    <p style="margin: 0; font-size: 14px; line-height: 22px;">
        <a href="{{ $dashboardUrl }}" style="color: #4f46e5; text-decoration: underline;">Open your dashboard</a>
        to review the conversation and take over.
    </p>
@endsection
