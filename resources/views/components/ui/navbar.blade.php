@props(['navigation' => null])
@include('layouts.sections.navbar.landing-navbar', ['navigation' => $navigation ?? collect()])
