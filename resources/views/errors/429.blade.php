@php
    $errorCode = '429';
    $errorTitle = 'Demasiados intentos';
    $errorMessage = 'Has realizado varias solicitudes en poco tiempo. Espera un momento e inténtalo de nuevo.';
@endphp
@include('errors.page')
