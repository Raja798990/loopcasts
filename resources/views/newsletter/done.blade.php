@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1>{{ $title }}</h1>
    <p class="lead">{{ $message }}</p>
    <p><a class="button secondary" href="{{ route('courses.index') }}">Browse the courses</a></p>
@endsection
