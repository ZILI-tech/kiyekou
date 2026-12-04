@extends('errors.layout')
@section('titre', __('Accès réservé'))
@section('message', $exception->getMessage() ?: __("Cette page n'est pas accessible avec votre compte."))
