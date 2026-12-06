@props(['slides', 'accreditation' => null])
<x-landing.hero-slider :slides="$slides" :accreditation="$accreditation ?? null" />
