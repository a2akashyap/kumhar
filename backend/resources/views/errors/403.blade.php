@extends('errors.layout')
@section('code', '403')
@section('title', 'Not allowed')
@section('message', $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : 'Your role does not have permission to open this page. Ask a Super Admin if you need access.')
