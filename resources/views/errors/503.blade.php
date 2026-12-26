@extends('errors::layout')

@section('title', "We'll be back soon")
@section('code', '503')
@section('badge', 'Scheduled maintenance')
@section('heading', "We'll be back soon")
@section('message', "We're making a few improvements to the website. Please check back in a little while - your bookings and payments are safe.")
@section('hide_links', true)
@section('actions')
    <a href="{{ url()->current() }}" class="btn btn-primary">Try again</a>
@endsection
