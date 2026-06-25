@extends('layouts.app')

@section('content')
<!-- Hapus bg-[#09090b] agar background mengikuti tema terang/gelap bawaan -->
<div class="w-screen relative left-[50%] right-[50%] -ml-[50vw] -mr-[50vw] -mt-32 pt-32 min-h-screen overflow-hidden transition-colors duration-300">
    @viteReactRefresh
    @vite('resources/js/app.jsx')
    <div id="react-root" class="w-full h-full"></div>
</div>
@endsection