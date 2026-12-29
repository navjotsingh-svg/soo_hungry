@extends('legal.page')
@section('heading', 'Terms & Conditions')
@section('lede', 'How a WhatsApp message becomes a pickup order or a tiffin change, and what the location and its staff agree to.')
@section('legal')
    <p>These terms cover use of Soo Hungry by a location and by a customer who writes that location on WhatsApp. The public address of these terms is <a href="{{ \App\Support\PublicUrl::to('terms') }}">{{ \App\Support\PublicUrl::to('terms') }}</a>.</p>
    <h2>The service</h2>
    <p>Soo Hungry turns a WhatsApp message into a café pickup or a tiffin schedule change. The location cooks the food and takes payment. Soo Hungry is the inbox, the menu, and the packing list.</p>
    <h2>Customers</h2>
    <p>A customer writes the location’s WhatsApp number. One YES confirms one café order or one tiffin change. An order is a request to that location, not a promise that every item is still available. The price shown includes the tax the location has set. Pay the location, at pickup or on the bill they send.</p>
    <h2>Tiffin changes</h2>
    <p>A change after the location’s cutoff waits for the owner to approve it. Until then, the packing list stays as it was.</p>
    <h2>Staff</h2>
    <p>Staff sign in with their own account and use only the locations they belong to. Keep the password private. The owner decides who can see customers, money, and the WhatsApp connection.</p>
    <h2>WhatsApp</h2>
    <p>The WhatsApp number belongs to the location. Connecting it requires that location’s Meta business. Customer messages are subject to WhatsApp’s own terms as well as these.</p>
    <h2>Availability</h2>
    <p>The service can be interrupted for a fix or a host problem. A missed message should be sent again, or the location can take the order at the counter.</p>
@endsection
