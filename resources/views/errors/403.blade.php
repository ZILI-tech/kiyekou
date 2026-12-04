@extends('errors.layout')
@section('titre', 'Accès réservé')
@section('message', $exception->getMessage() ?: "Cette page n'est pas accessible avec votre compte.")
