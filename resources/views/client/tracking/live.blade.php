{{-- Company users: live tracking of the company's own vehicles. --}}
@extends('layouts.app')

@section('title', 'Live tracking')

@section('content')
    @include('tracking._live', ['isAdmin' => false, 'companies' => []])
@endsection
