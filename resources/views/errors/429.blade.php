@extends('errors::layout')

@php
    $retryAfter = isset($exception) && method_exists($exception, 'getHeaders') ? (int) ($exception->getHeaders()['Retry-After'] ?? 0) : 0;
@endphp

@section('title', 'Too many requests')
@section('code', '429')
@section('heading', 'Too many requests - please wait a moment')
@section('message')
    You've made a lot of requests in a short time. Please wait
    {{ $retryAfter > 0 ? ($retryAfter < 60 ? $retryAfter.' seconds' : ceil($retryAfter / 60).' '.\Illuminate\Support\Str::plural('minute', (int) ceil($retryAfter / 60))) : 'a moment' }}
    and try again.
@endsection
@section('actions')
    <a href="{{ url()->current() }}" class="btn btn-primary">Try again</a>
    <a href="{{ url('/') }}" class="btn btn-outline">Back to Home</a>
@endsection
