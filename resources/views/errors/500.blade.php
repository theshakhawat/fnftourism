@extends('errors::layout')

{{-- No exception details here: with APP_DEBUG=false this is what visitors see. --}}
@section('title', 'Something went wrong')
@section('code', '500')
@section('heading', 'Something went wrong on our side')
@section('message', "Sorry, we hit an unexpected problem. Our team has been notified. Please try again in a few minutes, or contact us if you need help with a booking.")
