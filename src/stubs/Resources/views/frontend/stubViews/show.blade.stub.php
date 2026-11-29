@extends('frontend.layouts.app')

@section('title') {{ $$module_name_singular->name }} - {{ __($module_title) }} @endsection

@section('content')

<x-cube::header-block :title="$$module_name_singular->name">
    <x-cube::button-link
        href="{{ route('frontend.'.$module_name.'.index') }}"
        variant="secondary"
    >
        &larr; {{ __($module_title) }}
    </x-cube::button-link>
</x-cube::header-block>

<section class="bg-white py-10 text-gray-600 dark:bg-gray-700 sm:py-16">
    <div class="mx-auto max-w-6xl px-6 sm:px-10">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div>
                {!! $$module_name_singular->description !!}
            </div>
        </div>
    </div>
</section>

@endsection
