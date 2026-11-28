{{-- Super Admin: live map of all companies' vehicles, filterable by company. --}}
@extends('layouts.app')

@section('title', 'Live map')

@section('content')
    @include('tracking._live', ['isAdmin' => true])
@endsection
